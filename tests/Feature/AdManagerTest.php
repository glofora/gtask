<?php

namespace Tests\Feature;

use App\Models\AdClient;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AdPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_plugin_switch_preserves_schedule_and_only_changes_the_selected_workspace(): void
    {
        $this->actingAs(User::factory()->create(['handle' => 'admin', 'initials' => 'AD', 'role' => 'admin', 'is_active' => true, 'is_approved' => true]));
        $workspace = Workspace::create(['name' => 'News', 'code' => 'NW']);
        $other = Workspace::create(['name' => 'Studio', 'code' => 'ST']);
        $plugins = route('ads.plugins', $workspace);
        $switch = route('ads.activation', $workspace);
        $this->get($plugins)->assertSee('aria-checked="false"', false);
        $this->patch($switch, [])->assertSessionHasErrors('enabled');
        $this->patch($switch, ['enabled' => '1'])->assertRedirect($plugins);
        $this->get($plugins)->assertSee('aria-checked="true"', false);
        $this->assertSame(range(1, 7), $workspace->refresh()->ad_settings['days']);
        $this->assertSame('00:00', $workspace->ad_settings['time']);
        $schedule = ['days' => [1, 3, 5], 'time' => '09:15', 'list' => null, 'staff' => null];
        $this->post(route('ads.settings', $workspace), $schedule + ['enabled' => 1])->assertSessionHasNoErrors();
        foreach ([false, true] as $enabled) {
            $this->patch($switch, ['enabled' => (int) $enabled])->assertRedirect($plugins);
            $this->assertEquals($schedule + ['enabled' => $enabled], $workspace->refresh()->ad_settings);
            $this->assertEmpty($other->refresh()->ad_settings);
        }
    }

    public function test_workspace_plugins_and_documentation_follow_activation_and_membership(): void
    {
        $admin = User::factory()->create(['handle' => 'admin', 'initials' => 'AD', 'role' => 'admin', 'is_active' => true, 'is_approved' => true]);
        $member = User::factory()->create(['handle' => 'member', 'initials' => 'ME', 'role' => 'member', 'is_active' => true, 'is_approved' => true]);
        $workspace = Workspace::create(['name' => 'News', 'code' => 'NW']);
        $other = Workspace::create(['name' => 'Studio', 'code' => 'ST']);
        $workspace->members()->attach($member);
        $plugins = route('ads.plugins', $workspace);
        $docs = route('ads.documentation', $workspace);
        $settings = route('ads.settings', $workspace);
        $schedule = ['days' => range(1, 7), 'time' => '00:00', 'list' => null, 'staff' => null];

        $this->actingAs($member)->get($plugins)->assertOk()->assertSee('Ask a workspace manager')->assertDontSee('Set up Ad Manager');
        $this->get($plugins)->assertDontSee('role="switch"', false);
        $this->patch(route('ads.activation', $workspace), ['enabled' => 1])->assertForbidden();
        $this->get(route('ads.plugins', $other))->assertForbidden();
        $this->post($settings, $schedule + ['enabled' => 1])->assertForbidden();
        $this->get($docs)->assertNotFound();
        $this->actingAs($admin)->get($plugins)->assertOk()->assertSee('Set up Ad Manager')->assertDontSee('Open Ad Manager');
        $this->post($settings, $schedule + ['enabled' => 1])->assertRedirect(route('ads.index', $workspace));
        $this->getJson(route('api.bootstrap'))->assertJsonPath('workspaces.0.ads_enabled', true)->assertJsonPath('workspaces.1.ads_enabled', false);
        $this->get($plugins)->assertOk()->assertSee('Open Ad Manager')->assertSee($docs);
        $this->actingAs($member)->get($docs)->assertOk()->assertSee('Daily targets')->assertDontSee(route('ads.preferences', $workspace));
        $this->assertSame(0, $workspace->cards()->count());
        $this->actingAs($admin)->post($settings, $schedule + ['enabled' => 0])->assertRedirect($plugins);
        $this->getJson(route('api.bootstrap'))->assertJsonPath('workspaces.0.ads_enabled', false);
        $this->get($docs)->assertNotFound();
    }

    public function test_ongoing_plan_renews_until_paused_and_accepts_posts_without_headlines(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 12, 31)->setTime(12, 0));
        $this->actingAs(User::factory()->create(['handle' => 'admin', 'initials' => 'AD', 'role' => 'admin', 'is_active' => true]));
        $workspace = Workspace::create(['name' => 'Monthly', 'code' => 'MON']);
        $workspace->ad_settings = ['enabled' => true, 'time' => '00:00', 'days' => range(1, 7), 'list' => null, 'staff' => null];
        $workspace->save();
        $plan = [
            'name' => 'Ongoing', 'plan' => 'Monthly', 'starts' => '2026-12-01', 'ends' => '',
            'mode' => 'Combined', 'targets' => ['Combined' => 40],
        ];
        $this->post(route('ads.client', $workspace), $plan)->assertSessionHasNoErrors();
        $client = AdClient::sole();
        $this->assertNull($client->ends);
        $this->post(route('ads.client', $workspace), ['name' => 'Fixed', 'ends' => '2026-12-31'] + $plan)->assertSessionHasNoErrors();
        $this->get(route('ads.clients', $workspace))->assertSee('No end date');
        $post = ['client' => $client->id, 'published_at' => '2026-12-31T10:00', 'links' => ['Instagram' => 'https://example.test/dec']];
        $this->post(route('ads.post', $workspace), $post)->assertSessionHasNoErrors();
        $this->assertNull($client->posts()->sole()->title);
        $planner = app(AdPlanner::class);
        $this->travel(1)->day();
        $planner->ensureDailyCard($workspace);
        $row = $planner->rows($workspace)->sole();
        $this->assertTrue($row['client']->is($client));
        $this->assertSame(40, $row['goal']);
        $this->assertSame(0, $row['count']);
        $this->assertTrue($workspace->cards()->where('ad_day', '2027-01-01')->exists());
        $post = ['title' => '', 'published_at' => '2027-01-01T10:00', 'links' => ['Instagram' => 'https://example.test/jan']] + $post;
        $this->post(route('ads.post', $workspace), ['client' => AdClient::whereName('Fixed')->sole()->id] + $post)->assertSessionHasErrors('published_at');
        $this->post(route('ads.post', $workspace), $post)->assertRedirect();
        $this->assertSame(1, $planner->rows($workspace)->sole()['count']);
        $this->get(route('ads.posts', $workspace))->assertOk()->assertSee('—');
        $this->get(route('ads.report', [$workspace, $client]))->assertOk()->assertSee('—');
        $status = route('ads.status', [$workspace, $client]);
        $this->post($status, ['active' => 0])->assertRedirect();
        $this->travel(31)->days();
        $planner->ensureDailyCard($workspace);
        $this->assertFalse($workspace->cards()->where('ad_day', '2027-02-01')->exists());
        $this->post($status, ['active' => 1])->assertRedirect();
        $this->assertSame(40, $planner->rows($workspace)->sole()['goal']);
        $this->assertNull($client->refresh()->ends);
    }

    public function test_ad_pages_are_workspace_scoped_and_settings_require_management_access(): void
    {
        $viewer = User::factory()->create(['handle' => 'reader', 'initials' => 'RD', 'role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer);
        $workspace = Workspace::create(['code' => 'VIEW', 'name' => 'Viewer board']);
        $workspace->members()->attach($viewer);
        $other = Workspace::create(['code' => 'HIDE', 'name' => 'Other board']);
        foreach ([$workspace, $other] as $board) {
            $board->ad_settings = ['enabled' => true, 'time' => '00:00', 'days' => range(1, 7), 'staff' => null, 'list' => null];
            $board->save();
            $client = AdClient::create([
                'workspace_id' => $board->id, 'name' => $board->code.' client', 'plan' => 'Monthly',
                'starts' => '2020-01-01', 'ends' => '2099-12-31', 'targets' => ['Combined' => 2], 'creatives' => [],
            ]);
            $client->posts()->create(['title' => $board->code.' news', 'published_at' => now(), 'links' => ['Instagram' => 'https://example.test/story']]);
        }
        foreach (['index', 'clients', 'posts', 'reports'] as $page) {
            $this->get(route('ads.'.$page, $workspace))->assertOk()->assertSee('VIEW client')
                ->assertDontSee('HIDE client')->assertDontSee('HIDE news')->assertDontSee('Save client')->assertDontSee('Save post');
            $this->get(route('ads.'.$page, $other))->assertForbidden();
        }
        $this->get(route('ads.preferences', $workspace))->assertForbidden();
        $this->get(route('ads.posts', $workspace))->assertSee('VIEW news');
    }

    public function test_pause_preserves_history_and_resume_redistributes_the_balance(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 12, 16)->setTime(12, 0));
        $this->actingAs(User::factory()->create(['handle' => 'editor', 'initials' => 'ED', 'role' => 'admin', 'is_active' => true]));
        $workspace = Workspace::create(['name' => 'News', 'code' => 'QA']);
        $workspace->ad_settings = ['enabled' => true, 'days' => range(1, 6), 'time' => '08:00', 'staff' => null, 'list' => null];
        $workspace->save();
        $client = AdClient::create([
            'workspace_id' => $workspace->id, 'name' => 'Blue Cafe', 'plan' => 'Monthly',
            'starts' => '2026-12-15', 'ends' => '2026-12-31', 'targets' => ['Combined' => 40], 'creatives' => [],
        ]);
        foreach ([15, 16] as $day) {
            $client->posts()->create(['title' => 'News', 'published_at' => "2026-12-$day 10:00:00", 'links' => ['Instagram' => "https://example.test/$day"]]);
        }
        $planner = app(AdPlanner::class);
        $planner->sync($workspace);
        $card = $workspace->cards()->sole();
        $ids = $card->checklistItems->modelKeys();
        $url = route('ads.status', [$workspace, $client]);
        foreach ([0, 1, 0] as $active) {
            $this->post($url, compact('active'))->assertRedirect();
            $items = $card->fresh()->checklistItems;
            $this->assertSame($ids, $items->modelKeys());
            $this->assertTrue($items->first()->is_completed);
            $this->assertNull($items->first()->ad_paused_on);
            $this->assertCount($active ? 0 : 2, $items->whereNotNull('ad_paused_on'));
        }
        $this->travel(1)->day();
        $planner->ensureDailyCard($workspace);
        $this->assertSame(1, $workspace->cards()->count());
        $this->travel(4)->days();
        $this->post($url, ['active' => 1])->assertRedirect();
        $this->assertSame('2026-12-16', $client->refresh()->paused_on);
        $this->assertSame('2026-12-21', $client->resumed_on);
        $this->assertCount(2, $card->fresh()->checklistItems->whereNotNull('ad_paused_on'));
        $this->assertCount(2, $client->posts);
        foreach (range(21, 31) as $day) {
            $planner->ensureDailyCard($workspace);
            $cards = $workspace->cards()->where('ad_day', "2026-12-$day");
            if ($day === 27) {
                $this->assertFalse($cards->exists());
            } else {
                $items = $cards->sole()->checklistItems;
                $this->assertContains($items->count(), [3, 4]);
                foreach ($items as $item) {
                    $client->posts()->create(['title' => $item->title, 'published_at' => $planner->today()->toDateTimeString(), 'links' => ['Instagram' => "https://example.test/post/$item->id"]]);
                }
            }
            $this->travel(1)->day();
        }
        $this->assertSame(40, $client->posts()->count());
    }

    public function test_sunday_publication_reduces_only_its_own_channel_on_monday(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 4, 6)->setTime(9, 0));
        $workspace = Workspace::create(['name' => 'Weekend', 'code' => 'WKND']);
        $workspace->ad_settings = ['days' => range(1, 6)];
        $client = AdClient::create([
            'workspace_id' => $workspace->id, 'name' => 'Weekend client', 'plan' => 'Separate',
            'starts' => '2026-04-05', 'ends' => '2026-04-06',
            'targets' => ['Instagram' => 2, 'Facebook' => 2], 'creatives' => [],
        ]);
        $client->posts()->create([
            'title' => 'Sunday news', 'published_at' => '2026-04-05 10:00:00',
            'links' => ['Instagram' => 'https://example.test/sunday'],
        ]);
        $targets = app(AdPlanner::class)->rows($workspace)->pluck('target', 'channel');
        $this->assertSame(1, $targets['Instagram']);
        $this->assertSame(2, $targets['Facebook']);
    }

    public function test_midmonth_client_on_a_six_day_schedule(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 4, 1)->setTime(9, 0));
        $this->actingAs(User::factory()->create(['handle' => 'manager', 'initials' => 'MG', 'role' => 'manager', 'is_active' => true]));
        $planner = app(AdPlanner::class);
        $plan = ['plan' => 'Monthly', 'starts' => '2026-04-01', 'ends' => '2026-04-30', 'targets' => ['Combined' => 40]];
        $workspaces = [];
        foreach (['BASE', 'PLUS'] as $code) {
            $workspace = Workspace::create(['name' => $code, 'code' => $code]);
            $workspace->members()->attach(auth()->id());
            $list = $workspace->lists()->create(['name' => 'Daily', 'position' => 1]);
            $workspace->ad_settings = ['enabled' => true, 'days' => range(1, 6), 'time' => '08:00', 'list' => $list->id, 'staff' => null];
            $workspace->save();
            foreach (range(1, 10) as $i) {
                AdClient::create($plan + ['workspace_id' => $workspace->id, 'name' => "Client $i", 'creatives' => []]);
            }
            $workspaces[$code] = $workspace;
        }

        $newTargets = [];
        foreach (range(1, 30) as $day) {
            $date = $planner->today()->toDateString();
            foreach ($workspaces as $code => $workspace) {
                $planner->ensureDailyCard($workspace);
                $cards = $workspace->cards()->where('ad_day', $date);
                if ($planner->today()->isSunday()) {
                    $this->assertFalse($cards->exists());

                    continue;
                }
                $card = $cards->sole();
                if ($code === 'PLUS' && $day === 16) {
                    $first = $card->checklistItems()->firstOrFail();
                    AdClient::findOrFail($first->ad_client_id)->posts()->create([
                        'title' => 'Morning news', 'published_at' => $planner->today()->toDateTimeString(),
                        'links' => ['Instagram' => 'https://example.test/early'],
                    ]);
                    $planner->sync($workspace);
                    $before = $card->checklistItems()->get()->toArray();
                    $this->assertCount(16, $before);
                    $this->assertTrue($before[0]['is_completed']);
                    $this->post(route('ads.client', $workspace), [
                        'name' => 'New client', 'starts' => $date, 'mode' => 'Combined', 'active' => 1,
                    ] + $plan)->assertSessionHasNoErrors()->assertRedirect();
                    $this->assertSame($card->id, $cards->sole()->id);
                    $after = $card->checklistItems()->get()->toArray();
                    $this->assertSame($before, array_slice($after, 0, count($before)));
                    $this->assertCount(count($before) + 4, $after);
                }
                $clients = AdClient::whereWorkspaceId($workspace->id)->get()->keyBy('id');
                $items = $card->checklistItems()->get();
                $counts = $items->countBy(fn ($item) => $clients[$item->ad_client_id]->name);
                if ($code === 'BASE') {
                    $baseline = $counts;
                } else {
                    $newTargets[$day] = $counts->pull('New client', 0);
                    $this->assertSame($baseline->sortKeys()->all(), $counts->sortKeys()->all(), $date);
                }
                foreach ($items->where('is_completed', false) as $item) {
                    $clients[$item->ad_client_id]->posts()->create([
                        'title' => $item->title, 'published_at' => $planner->today()->toDateTimeString(),
                        'links' => ['Instagram' => "https://example.test/news/$item->id"],
                    ]);
                }
            }
            $this->travel(1)->day();
        }
        $this->assertSame([...array_fill(0, 13, 0), 4, ...array_fill(0, 12, 3)], array_values($newTargets));
        $this->assertSame(21, AdClient::has('posts', '=', 40)->count());
    }

    public function test_scheduler_creates_one_next_day_card_with_unfinished_ads(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 12, 30)->setTime(8, 0));
        $workspace = Workspace::create(['name' => 'News', 'code' => 'NEWS']);
        $list = $workspace->lists()->create(['name' => 'Today', 'position' => 1]);
        $workspace->ad_settings = [
            'enabled' => true, 'time' => '08:00', 'days' => range(1, 7),
            'list' => $list->id, 'staff' => null,
        ];
        $workspace->save();
        $client = AdClient::create([
            'workspace_id' => $workspace->id, 'name' => 'Demo Jewellery', 'plan' => 'Monthly',
            'starts' => '2026-12-30', 'ends' => '2026-12-31',
            'targets' => ['Combined' => 4], 'creatives' => [],
        ]);
        $this->artisan('schedule:run')->assertSuccessful();
        $first = $workspace->cards()->where('ad_day', '2026-12-30')->sole();
        $this->assertCount(2, $first->checklistItems);
        $this->actingAs(User::factory()->create(['handle' => 'editor', 'initials' => 'ED', 'role' => 'admin', 'is_active' => true]));
        $this->post(route('ads.post', $workspace), [
            'client' => $client->id, 'title' => 'Morning news', 'published_at' => '2026-12-30T08:00',
            'links' => ['Instagram' => 'https://example.test/morning'],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, $first->checklistItems()->where('is_completed', false)->count());

        // No dashboard visit or direct planner call should be needed on the second day.
        $this->travel(1439)->minutes();
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame(1, $workspace->cards()->count());
        $this->travel(1)->minute();
        $this->artisan('schedule:run')->assertSuccessful();
        $next = $workspace->cards()->where('ad_day', '2026-12-31')->sole();
        $this->assertSame('2026-12-31', $next->due_date->toDateString());
        $this->assertSame($list->id, $next->board_list_id);
        $this->assertSame(3, $next->checklistItems()->where('ad_client_id', $client->id)->where('is_completed', false)->count());
        $this->travel(1)->minute();
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame(2, $workspace->cards()->count());
        $this->assertCount(3, $next->fresh()->checklistItems);
        $this->assertSame(1, $first->checklistItems()->where('is_completed', true)->count());
    }

    public function test_thirty_days_cover_all_ten_clients_without_overbooking(): void
    {
        $this->travelTo(now()->parse('2026-04-01 08:00'));
        $workspace = Workspace::create(['name' => 'Daily', 'code' => 'DAY', 'position' => 1]);
        $workspace->ad_settings = ['days' => range(1, 7)];
        foreach (range(1, 10) as $i) {
            AdClient::create(['workspace_id' => $workspace->id, 'name' => "Client $i", 'plan' => 'Monthly', 'starts' => '2026-04-01', 'ends' => '2026-04-30', 'targets' => ['Combined' => 40], 'creatives' => []]);
        }
        $planner = app(AdPlanner::class);
        foreach (range(1, 30) as $day) {
            $rows = $planner->rows($workspace);
            $this->assertContains($rows->sum('target'), [13, 14]);
            foreach ($rows as $row) {
                $this->assertContains($row['target'], [1, 2]);
                for ($i = 0; $i < $row['target']; $i++) {
                    $row['client']->posts()->create(['title' => "News $day/$i", 'published_at' => $planner->today()->toDateTimeString(), 'links' => ['Instagram' => "https://example.org/$day/$i"]]);
                }
            }
            $this->travel(1)->day();
        }
        $this->assertCount(10, AdClient::has('posts', '=', 40)->get());
    }

    public static function aprilSchedules(): array
    {
        return [
            'all days' => [range(1, 7), [], 188, [13, 14, 14], [11, 19, 14, 16, 14, 17, 13, 17, 14, 16, 16, 14, 16, 15]],
            'Sundays off' => [range(1, 6), [5, 12, 19, 26], 184, [15, 14, 18], [18, 17, 0, 19, 17, 19, 18, 17, 19, 0, 18, 18, 19, 17]],
        ];
    }

    #[DataProvider('aprilSchedules')]
    public function test_midmonth_shortfalls_are_spread_over_remaining_daily_cards(
        array $workingDays, array $daysOff, int $postedBySixteenth, array $midmonth, array $remaining
    ): void {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 4, 1)->setTime(9, 0));
        $workspace = Workspace::create(['name' => 'April news', 'code' => 'APR']);
        $list = $workspace->lists()->create(['name' => 'Daily', 'position' => 1]);
        $workspace->ad_settings = [
            'enabled' => true, 'time' => '08:00', 'days' => $workingDays,
            'list' => $list->id, 'staff' => null,
        ];
        $workspace->save();
        foreach (range(1, 10) as $i) {
            AdClient::create([
                'workspace_id' => $workspace->id, 'name' => "Client $i", 'plan' => 'Monthly',
                'starts' => '2026-04-01', 'ends' => '2026-04-30',
                'targets' => ['Combined' => 40], 'creatives' => [],
            ]);
        }

        $planner = app(AdPlanner::class);
        $capacity = [14 => 6, 15 => 0, 16 => 8];
        $targets = [];
        $published = 0;
        $workdaysLeft = 30 - count($daysOff);
        foreach (range(1, 30) as $day) {
            $planner->ensureDailyCard($workspace);
            if (in_array($day, $daysOff, true)) {
                $this->assertFalse($workspace->cards()->where('ad_day', $planner->today()->toDateString())->exists());
                $this->assertSame(0, $planner->rows($workspace)->sum('target'));
                $targets[$day] = 0;
                $this->travel(1)->day();

                continue;
            }
            $card = $workspace->cards()->where('ad_day', $planner->today()->toDateString())->sole();
            $items = $card->checklistItems;
            $targets[$day] = $items->count();
            foreach ($planner->rows($workspace) as $row) {
                $average = ($row['goal'] - $row['count']) / $workdaysLeft;
                $this->assertContains($row['target'], [(int) floor($average), (int) ceil($average)], "Day $day");
            }
            $workdaysLeft--;
            $this->assertSame(10, $items->pluck('ad_client_id')->unique()->count(), "Day $day client coverage");
            $completed = $items->take($capacity[$day] ?? $targets[$day]);
            foreach ($completed as $item) {
                AdClient::findOrFail($item->ad_client_id)->posts()->create([
                    'title' => $item->title, 'published_at' => $planner->today()->toDateTimeString(),
                    'links' => ['Instagram' => "https://example.test/news/$item->id"],
                ]);
            }
            $published += $completed->count();
            $planner->sync($workspace);
            $this->assertSame($completed->count(), $card->checklistItems()->where('is_completed', true)->count());
            $this->assertSame($targets[$day] - $completed->count(), $planner->rows($workspace)->sum('pending'));
            if ($day === 16) {
                $this->assertSame($postedBySixteenth, $published);
            }
            $this->travel(1)->day();
        }
        $this->assertSame(30 - count($daysOff), $workspace->cards()->count());
        $this->assertSame($midmonth, array_slice($targets, 13, 3));
        $this->assertSame($remaining, array_slice($targets, 16));
        $this->assertSame(400, $published);
        $this->assertSame(10, AdClient::has('posts', '=', 40)->count());
    }

    public function test_daily_card_publications_and_client_access(): void
    {
        $this->travelTo(now()->parse('2026-04-01 08:00'));
        $this->actingAs(User::factory()->create(['handle' => 'editor', 'initials' => 'ED', 'role' => 'admin', 'is_active' => true]));
        $w = Workspace::create(['name' => 'News', 'code' => 'NEWS', 'position' => 1]);
        $base = "/workspaces/$w->id/ads";
        $this->get($base)->assertOk();
        $this->post("$base/settings", ['days' => range(1, 7), 'time' => '00:00', 'enabled' => 1, 'staff' => null, 'list' => null])->assertSessionHasNoErrors();
        foreach (range(1, 10) as $i) {
            $this->post("$base/clients", ['name' => "Client $i", 'plan' => 'Premium', 'active' => 1, 'mode' => 'Combined', 'starts' => '2026-04-01', 'ends' => '2026-04-30', 'targets' => ['Combined' => 40]])->assertSessionHasNoErrors();
        }
        $w->refresh();
        app(AdPlanner::class)->sync($w);
        $this->assertCount(1, $w->cards);
        $card = $w->cards->first();
        $this->assertCount(14, $card->checklistItems);
        $this->get($base)->assertOk()->assertSee('Client 1');
        $client = AdClient::first();
        $data = ['client' => $client->id, 'title' => 'News story', 'published_at' => '2026-04-01T11:00', 'links' => ['Instagram' => 'https://example.org/1', 'Facebook' => 'https://example.org/2']];
        $this->post("$base/posts", $data)->assertSessionHasNoErrors();
        $this->post("$base/posts", $data)->assertSessionHasErrors('links');
        $this->assertEquals(1, $card->checklistItems()->where('is_completed', true)->count());
        Storage::fake('local');
        $data['links'] = ['WhatsApp' => null];
        $data['whatsapp'] = '1';
        $data['poster'] = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aZkAAAAASUVORK5CYII='));
        $this->post("$base/posts", $data)->assertSessionHasNoErrors();
        $this->assertEquals(2, $card->checklistItems()->where('is_completed', true)->count());
        $this->get("$base/reports/$client->id")->assertOk()->assertSee('News story');
        $share = URL::temporarySignedRoute('ads.share', now()->addDay(), [$client, 'revision' => 0]);
        auth()->logout();
        $html = $this->get($share)->assertOk()->assertSee('News story')->assertDontSee('Client 2')->getContent();
        preg_match('/<img src="([^"]+)"/', $html, $matches);
        $proof = html_entity_decode($matches[1]);
        $this->get($proof)->assertOk();
        $client->increment('revision');
        $this->get($proof)->assertForbidden();
        $this->get($share)->assertForbidden();
        $this->actingAs(User::factory()->create(['handle' => 'outside', 'initials' => 'OT', 'role' => 'member', 'is_active' => true]));
        $this->get($base)->assertForbidden();
    }

    public function test_separate_targets_and_carry_forward(): void
    {
        $this->travelTo(now()->parse('2026-04-29 08:00'));
        $w = Workspace::create(['name' => 'News', 'code' => 'NEWS', 'position' => 1]);
        $w->ad_settings = ['days' => range(1, 7)];
        $c = AdClient::create(['workspace_id' => $w->id, 'name' => 'Test', 'plan' => 'Separate', 'starts' => '2026-04-01', 'ends' => '2026-04-30', 'targets' => ['Instagram' => 4, 'Facebook' => 2], 'creatives' => []]);
        $c->posts()->create(['title' => 'Example', 'published_at' => '2026-04-29 08:00', 'links' => ['Instagram' => 'https://example.org/a', 'Facebook' => 'https://example.org/b']]);
        $planner = app(AdPlanner::class);
        $this->assertEquals(1, $planner->rows($w)->sum('pending'));
        $this->travel(1)->day();
        $this->assertEquals(4, $planner->rows($w)->sum('pending'));
    }
}
