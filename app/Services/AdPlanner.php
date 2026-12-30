<?php

namespace App\Services;

use App\Models\AdClient;
use App\Models\Card;
use App\Models\ChecklistItem;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AdPlanner
{
    public const CHANNELS = ['Instagram', 'Facebook', 'WhatsApp', 'X'];

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Kolkata');
    }

    public function rows(Workspace $workspace)
    {
        $now = $this->today();
        $date = $now->toDateString();
        $days = $workspace->ad_settings['days'];
        $rows = collect();
        $clients = AdClient::whereWorkspaceId($workspace->id)->where('active', true)->where('starts', '<=', $date)->where(fn ($query) => $query->whereNull('ends')->orWhere('ends', '>=', $date))->with(['posts' => fn ($q) => $q->whereBetween('published_at', [$now->startOfMonth(), $now->endOfDay()])])->orderBy('id')->get();
        foreach ($clients as $client) {
            $workingDates = [];
            for ($d = $now->startOfMonth(); $d->month === $now->month && ($client->ends === null || $d->toDateString() <= $client->ends); $d = $d->addDay()) {
                if ($d->toDateString() >= max($client->starts, $client->resumed_on) && in_array($d->dayOfWeekIso, $days)) {
                    $workingDates[] = $d->toDateString();
                }
            }
            $today = $client->posts->filter(fn ($post) => str_starts_with($post->published_at, $date));
            foreach ($client->targets as $channel => $goal) {
                $count = $client->credits($client->posts, $channel);
                $done = $client->credits($today, $channel);
                $target = $this->dailyTarget($client, $channel, $goal, $workingDates, $date);
                $pending = max(0, $target - $done);
                $rows->push(compact('client', 'channel', 'goal', 'count', 'done', 'target', 'pending'));
            }
        }

        return $rows->sortByDesc('pending');
    }

    private function dailyTarget(AdClient $client, string $channel, int $goal, array $dates, string $today): int
    {
        if (! in_array($today, $dates, true)) {
            return 0;
        }

        // Stagger extra placements in tenths of an ad using only this client's
        // permanent ID. A new client cannot shift anyone else's rounding.
        $phase = (($client->id - 1) * 3) % 10;
        $published = $client->posts->filter(fn ($post) => $channel === 'Combined' || array_key_exists($channel, $post->links))
            ->countBy(fn ($post) => substr($post->published_at, 0, 10))->sortKeys()->all();
        $remaining = $goal;
        $start = 0;
        $delivered = 0;
        $due = 0;
        foreach ($dates as $index => $day) {
            // Include work on days off. Today's posts affect progress only.
            while (key($published) !== null && key($published) < $day) {
                $delivered += current($published);
                next($published);
            }
            if ($delivered !== $due) {
                $remaining = max(0, $remaining - $delivered);
                $delivered = 0;
                $start = $index;
            }
            $length = count($dates) - $start;
            $elapsed = $index - $start + 1;
            $due = (int) ceil(($remaining * $elapsed * 10 - $phase * $length) / (10 * $length));
            if ($day === $today) {
                return max(0, $due - $delivered);
            }

        }

        return 0;
    }

    public function setActive(AdClient $client, bool $active): void
    {
        if ($client->exists && $client->active === $active) {
            return;
        }
        $client->active = $active;
        $date = $this->today()->toDateString();
        if (! $active) {
            $client->paused_on = $date;
            if ($client->exists) {
                ChecklistItem::where('ad_client_id', $client->id)
                    ->where('is_completed', false)->whereNull('ad_paused_on')
                    ->update(['ad_paused_on' => $date]);
            }
        } elseif ($client->exists) {
            $client->resumed_on = $date;
        }
    }

    public function ensureDailyCard(Workspace $workspace): void
    {
        $settings = $workspace->ad_settings;
        $now = $this->today();
        if (! empty($settings['enabled']) && $now->format('H:i') >= $settings['time']
            && in_array($now->dayOfWeekIso, $settings['days'])
            && ! $workspace->cards()->where('ad_day', $now->toDateString())->exists()) {
            $this->sync($workspace);
        }
    }

    public function sync(Workspace $workspace, ?AdClient $newClient = null): void
    {
        DB::transaction(function () use ($workspace, $newClient) {
            $workspace = Workspace::lockForUpdate()->findOrFail($workspace->id);
            $s = $workspace->ad_settings;
            $now = $this->today();
            if (empty($s['enabled']) || $now->format('H:i') < $s['time']) {
                return;
            }
            $rows = $this->rows($workspace);
            $day = $now->toDateString();
            $card = $workspace->cards()->where('ad_day', $day)->first();
            $appendOnly = $card && $newClient;
            if ($appendOnly) {
                $rows = $rows->where('client.id', $newClient->id);
            }
            if (! $card) {
                if (! $rows->sum('target')) {
                    return;
                }
                $list = $workspace->lists()->find($s['list']) ?? $workspace->lists()->first() ?? $workspace->lists()->create(['name' => 'Ad Manager', 'position' => 1]);
                $card = new Card(['title' => 'Daily Ad Posting · '.$day, 'board_list_id' => $list->id, 'priority' => 'medium', 'due_date' => $day, 'labels' => ['Ad Manager'], 'description' => 'Record published news through Ad Manager.']);
                $card->ad_day = $day;
                $card->position = 1 + $list->cards()->max('position');
                $workspace->cards()->save($card);
            }
            if ($s['staff'] && $workspace->members()->whereKey($s['staff'])->exists()) {
                $card->assignees()->syncWithoutDetaching([$s['staff']]);
            }
            $position = (int) $card->checklistItems()->max('position');
            $existing = $card->checklistItems()->whereNotNull('ad_client_id')->get()->groupBy(fn ($i) => $i->ad_client_id.'-'.$i->ad_channel);
            $keep = [];
            foreach ($rows as $row) {
                $client = $row['client'];
                $channel = $row['channel'];
                $items = $existing->get($client->id.'-'.$channel, collect());
                for ($i = 0; $i < $row['target']; $i++) {
                    $item = $items->get($i) ?? $card->checklistItems()->make();
                    $item->ad_client_id = $client->id;
                    $item->ad_channel = $channel;
                    $item->ad_paused_on = null;
                    $item->title = $client->name.' · '.$channel.' #'.($i + 1);
                    if (! $item->exists) {
                        $item->position = ++$position;
                    }
                    $item->is_completed = $i < $row['done'];
                    if ($item->isDirty()) {
                        $item->save();
                    }
                    $keep[] = $item->id;
                }
            }
            if (! $appendOnly) {
                $card->checklistItems()->whereNotNull('ad_client_id')->whereNull('ad_paused_on')
                    ->where('is_completed', false)->whereNotIn('id', $keep)->delete();
            }
        });
    }
}
