<?php

namespace App\Http\Controllers;

use App\Models\AdClient;
use App\Models\AdPost;
use App\Models\Workspace;
use App\Services\AdPlanner;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class AdController extends Controller
{
    public function __construct(private AdPlanner $planner, private RbacService $roles) {}

    private function access(Workspace $workspace, bool $manage = false, bool $settings = false): void
    {
        $user = auth()->user();
        abort_unless($this->roles->canAccessWorkspace($user, $workspace) && (! $manage || $this->roles->canEditWorkspace($user)), 403);
        abort_unless($settings || ! empty($workspace->ad_settings['enabled']), 404);
    }

    public function index(Workspace $workspace, Request $request)
    {
        $page = substr($request->route()->getName(), 4);
        $this->access($workspace, $page === 'preferences', in_array($page, ['index', 'preferences', 'plugins'], true));
        $manage = $this->roles->canEditWorkspace($request->user());
        $write = $this->roles->canManageChecklist($request->user());
        $s = $workspace->ad_settings;
        $enabled = ! empty($s['enabled']);
        $today = $this->planner->today();
        $channels = AdPlanner::CHANNELS;
        $data = compact('page', 'workspace', 's', 'manage', 'write', 'enabled', 'today', 'channels');
        if ($enabled && in_array($page, ['index', 'clients', 'posts', 'reports'], true)) {
            $clients = AdClient::whereWorkspaceId($workspace->id)->orderBy('name');
            if ($page === 'index') {
                $this->planner->ensureDailyCard($workspace);
                $data['rows'] = $this->planner->rows($workspace);
            }
            if ($page === 'reports') {
                $clients->with(['posts' => fn ($query) => $query->whereBetween('published_at', [$today->startOfMonth(), $today->endOfDay()])]);
            }
            if ($page === 'posts') {
                $data['posts'] = AdPost::with('client')->whereIn('ad_client_id', AdClient::whereWorkspaceId($workspace->id)->select('id'))
                    ->latest('published_at')->latest('id')->paginate(20);
            }
            $data['clients'] = $clients->get();
        }

        return view('ads.'.$page, $data);
    }

    public function activation(Workspace $workspace, Request $request)
    {
        $this->access($workspace, true, true);
        $request->validate(['enabled' => 'required|boolean']);

        return $this->saveSettings($workspace, $request->boolean('enabled'));
    }

    public function settings(Workspace $workspace, Request $request)
    {
        $this->access($workspace, true, true);
        $s = $request->validate(['days' => 'required|array|min:1', 'days.*' => 'integer|between:1,7', 'time' => 'required|date_format:H:i', 'list' => 'present|nullable|integer', 'staff' => 'present|nullable|integer']);
        if ($s['list']) {
            $workspace->lists()->findOrFail($s['list']);
        }
        if ($s['staff']) {
            $workspace->members()->whereKey($s['staff'])->firstOrFail();
        }
        return $this->saveSettings($workspace, $request->boolean('enabled'), $s);
    }

    private function saveSettings(Workspace $workspace, bool $enabled, ?array $schedule = null)
    {
        return DB::transaction(function () use ($workspace, $enabled, $schedule) {
            $workspace = Workspace::lockForUpdate()->findOrFail($workspace->id);
            $previous = $workspace->ad_settings ?? [];
            $defaults = ['days' => range(1, 7), 'time' => '00:00', 'list' => null, 'staff' => null];
            $workspace->ad_settings = ['enabled' => $enabled] + ($schedule ?? $previous) + $defaults;
            $workspace->save();

            if (! $enabled && ! empty($previous['enabled'])) {
                AdClient::whereWorkspaceId($workspace->id)->increment('revision');
            }

            if ($enabled && $schedule !== null) {
                return $this->refreshBoard($workspace);
            }

            if ($enabled) {
                $this->planner->ensureDailyCard($workspace);
            }

            return redirect()->route('ads.plugins', $workspace)
                ->with('saved', $enabled ? 'Ad Manager enabled.' : 'Ad Manager disabled.');
        });
    }

    private function refreshBoard(Workspace $workspace, ?AdClient $newClient = null)
    {
        $this->planner->sync($workspace, $newClient);

        $page = match (request()->route()->getName()) {
            'ads.status', 'ads.client' => 'ads.clients',
            'ads.post' => request('origin') === 'posts' ? 'ads.posts' : 'ads.index',
            default => 'ads.index',
        };

        return redirect()->route($page, $workspace)->with('saved', 'Changes saved.');
    }

    public function save(Workspace $workspace, Request $request, ?AdClient $client = null)
    {
        $this->access($workspace, true);
        if ($client) {
            abort_unless($client->workspace_id == $workspace->id, 404);
        }
        $data = $request->validate(['name' => 'required|string|max:100', 'contact' => 'nullable|string|max:150', 'plan' => 'required|string|max:100', 'starts' => 'required|date_format:Y-m-d', 'ends' => 'nullable|date_format:Y-m-d|after_or_equal:starts', 'mode' => 'required|in:Combined,Separate', 'targets' => 'required|array:Combined,Instagram,Facebook,WhatsApp,X', 'targets.*' => 'nullable|integer|min:0|max:1000', 'images' => 'nullable|array|max:8', 'images.*' => 'image|mimes:jpeg,png,webp|max:4096']);
        $targets = collect($data['targets'])->filter(fn ($n, $key) => $n > 0 && (($key === 'Combined') === ($data['mode'] === 'Combined')))->map(fn ($n) => (int) $n)->all();
        if (! $targets) {
            throw ValidationException::withMessages(['targets' => 'Enter a positive monthly target for the selected mode.']);
        }
        $images = $client?->creatives ?? [];
        foreach ($request->file('images', []) as $file) {
            $images[] = $file->store('ads', 'local');
        }
        unset($data['mode'],$data['images']);
        $data['targets'] = $targets;
        $data['workspace_id'] = $workspace->id;
        $data['creatives'] = $images;

        return $this->persistClient($workspace, $client, $data, $client ? null : $request->boolean('active', true));
    }

    public function status(Workspace $workspace, AdClient $client, Request $request)
    {
        $this->access($workspace, true);
        abort_unless($client->workspace_id == $workspace->id, 404);
        $request->validate(['active' => 'required|boolean']);

        return $this->persistClient($workspace, $client, [], $request->boolean('active'));
    }

    private function persistClient(Workspace $workspace, ?AdClient $client, array $data, ?bool $active)
    {
        return DB::transaction(function () use ($workspace, $client, $data, $active) {
            Workspace::lockForUpdate()->findOrFail($workspace->id);
            $record = $client ? AdClient::lockForUpdate()->findOrFail($client->id) : new AdClient;
            $record->fill($data);
            if ($active !== null) {
                $this->planner->setActive($record, $active);
            }
            $record->save();

            return $this->refreshBoard($workspace, $record->wasRecentlyCreated ? $record : null);
        });
    }

    public function post(Workspace $workspace, Request $request)
    {
        $this->access($workspace);
        abort_unless($this->roles->canManageChecklist($request->user()), 403);
        $data = $request->validate(['client' => 'required|integer', 'title' => 'nullable|string|max:180', 'published_at' => 'required|date_format:Y-m-d\\TH:i', 'links' => 'required|array:Instagram,Facebook,WhatsApp,X', 'links.*' => 'nullable|url:http,https|max:1500|distinct', 'poster' => 'nullable|image|mimes:jpeg,png,webp|max:4096', 'creative' => 'nullable|integer|min:0', 'whatsapp' => 'sometimes|accepted']);
        DB::transaction(function () use ($workspace, $request, $data) {
            Workspace::lockForUpdate()->findOrFail($workspace->id);
            $c = AdClient::whereWorkspaceId($workspace->id)->where('active', true)->findOrFail($data['client']);
            $at = str_replace('T', ' ', $data['published_at']);
            if ($at < $c->starts || ($c->ends !== null && substr($at, 0, 10) > $c->ends) || $at > $this->planner->today()->format('Y-m-d H:i')) {
                throw ValidationException::withMessages(['published_at' => 'Choose a publication time within the plan and no later than now.']);
            }
            $links = array_filter($data['links']);
            if ($request->boolean('whatsapp') && $request->hasFile('poster')) {
                $links['WhatsApp'] ??= null;
            }
            if (! $links) {
                throw ValidationException::withMessages(['links' => 'Provide a publication URL or attach a WhatsApp screenshot and select WhatsApp.']);
            }
            $urls = array_filter($links);
            if ($urls && AdPost::whereIn('ad_client_id', AdClient::whereWorkspaceId($workspace->id)->select('id'))->where(function ($q) use ($urls) {
                foreach (AdPlanner::CHANNELS as $channel) {
                    $q->orWhereIn('links->'.$channel, $urls);
                }
            })->exists()) {
                throw ValidationException::withMessages(['links' => 'A publication URL is already recorded in this workspace.']);
            }
            $c->posts()->create(['title' => $data['title'] ?? null, 'published_at' => $at, 'links' => $links, 'poster' => $request->file('poster')?->store('ads', 'local'), 'creative' => isset($data['creative']) ? ($c->creatives[$data['creative']] ?? null) : null, 'user_id' => $request->user()->id]);
        });

        return $this->refreshBoard($workspace);
    }

    public function revoke(Workspace $workspace, AdClient $client)
    {
        $this->access($workspace, true);
        abort_unless($client->workspace_id == $workspace->id, 404);
        $client->increment('revision');

        return back();
    }

    public function internalReport(Request $request, Workspace $workspace, AdClient $client)
    {
        return $this->renderReport($request, $client, $workspace);
    }

    public function report(Request $request, AdClient $client)
    {
        return $this->renderReport($request, $client, null);
    }

    private function renderReport(Request $request, AdClient $client, ?Workspace $workspace)
    {
        $public = $workspace === null;
        if ($public) {
            $this->checkShare($client);
        } else {
            $this->access($workspace);
            abort_unless($client->workspace_id == $workspace->id, 404);
        }
        $today = $this->planner->today();
        $request->validate(['from' => 'sometimes|date_format:Y-m-d', 'to' => 'sometimes|date_format:Y-m-d|after_or_equal:from']);
        $from = $request->query('from', $today->startOfMonth()->toDateString());
        $to = $request->query('to', $today->toDateString());
        $posts = $client->posts()->whereBetween('published_at', [$from, $to.' 23:59:59'])->latest('published_at')->get();
        $month = substr($to, 0, 7);
        $monthly = $client->posts()->whereBetween('published_at', [$month.'-01', $today->parse($to)->endOfMonth()])->get();
        $share = null;
        if (! $public && $this->roles->canEditWorkspace($request->user())) {
            $share = URL::temporarySignedRoute('ads.share', now()->addDays(7), ['client' => $client, 'revision' => $client->revision, 'from' => $from, 'to' => $to]);
        }

        return response()->view('ads.report', compact('public', 'workspace', 'client', 'posts', 'monthly', 'month', 'from', 'to', 'today', 'share'))->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
    }

    private function checkShare(AdClient $client): void
    {
        abort_unless((string) $client->revision === request()->query('revision') && ! empty(Workspace::findOrFail($client->workspace_id)->ad_settings['enabled']), 403);
    }

    public function image(AdClient $client, string $file)
    {
        $this->checkShare($client);
        $path = 'ads/'.$file;
        abort_unless(in_array($path, $client->creatives, true) || $client->posts()->where('poster', $path)->exists(), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }
}
