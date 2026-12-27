<?php

namespace App\Http\Controllers;

use App\Models\BoardList;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\ChecklistItem;
use App\Models\User;
use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\HtmlSanitizer;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DataPortabilityController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    public function export(Request $request): Response
    {
        $actor = $this->state->resolveActor($request);
        $bootstrap = $this->state->buildBootstrap($actor);

        $payload = [
            'app' => 'gTask',
            'exported_at' => now()->toIso8601String(),
            'exported_by' => $actor->handle,
            'users' => $bootstrap['users'],
            'workspaces' => $bootstrap['workspaces'],
        ];

        $filename = 'gtask-backup-'.now()->format('Y-m-d').'.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]
        );
    }

    public function import(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $actor->isAdmin()) {
            return response()->json(['message' => 'Only Super Admin can import workspace backups.'], 403);
        }

        $validated = $request->validate([
            'users' => ['required', 'array', 'min:1'],
            'workspaces' => ['required', 'array'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            CardComment::query()->delete();
            ChecklistItem::query()->delete();
            DB::table('card_user')->delete();
            Card::query()->delete();
            BoardList::query()->delete();
            DB::table('workspace_user')->delete();
            Workspace::query()->delete();
            User::query()->delete();

            $userIdMap = [];
            $defaultPassword = Hash::make('password');

            foreach ($validated['users'] as $uData) {
                $role = in_array($uData['role'] ?? '', User::ROLES, true) ? $uData['role'] : User::ROLE_MEMBER;
                $user = User::create([
                    'name' => (string) ($uData['name'] ?? 'User'),
                    'handle' => (string) ($uData['handle'] ?? Str::slug((string) ($uData['name'] ?? 'user')).'_'.Str::random(4)),
                    'initials' => Str::substr((string) ($uData['initials'] ?? 'US'), 0, 4),
                    'job_title' => $uData['job_title'] ?? null,
                    'role' => $role,
                    'avatar_color' => $uData['avatar_color'] ?? 'indigo',
                    'email' => (string) ($uData['email'] ?? Str::random(8).'@gtask.test'),
                    'password' => $defaultPassword,
                ]);
                if (isset($uData['id'])) {
                    $userIdMap[(int) $uData['id']] = $user->id;
                }
            }

            foreach ($validated['workspaces'] as $wsIndex => $wsData) {
                $workspace = Workspace::create([
                    'code' => Str::substr((string) ($wsData['code'] ?? 'WS'), 0, 6),
                    'name' => (string) ($wsData['name'] ?? 'Workspace'),
                    'description' => $wsData['description'] ?? null,
                    'theme_accent' => array_key_exists($wsData['theme_accent'] ?? '', Workspace::THEME_ACCENTS)
                        ? $wsData['theme_accent']
                        : 'emerald',
                    'position' => (int) ($wsData['position'] ?? ($wsIndex + 1)),
                ]);

                $memberIds = collect($wsData['member_ids'] ?? [])
                    ->map(fn ($id) => $userIdMap[(int) $id] ?? null)
                    ->filter()
                    ->values()
                    ->all();
                $workspace->members()->sync($memberIds);

                $listIdMap = [];
                foreach (($wsData['lists'] ?? []) as $lIndex => $listData) {
                    $list = $workspace->lists()->create([
                        'name' => (string) ($listData['name'] ?? 'List'),
                        'position' => (int) ($listData['position'] ?? ($lIndex + 1)),
                    ]);
                    if (isset($listData['id'])) {
                        $listIdMap[(int) $listData['id']] = $list->id;
                    }
                }

                foreach (($wsData['cards'] ?? []) as $cIndex => $cardData) {
                    $targetListId = $listIdMap[(int) ($cardData['board_list_id'] ?? 0)]
                        ?? $workspace->lists()->value('id');
                    if (! $targetListId) {
                        continue;
                    }

                    $priority = in_array($cardData['priority'] ?? '', Card::PRIORITIES, true)
                        ? $cardData['priority']
                        : 'medium';

                    $card = Card::create([
                        'workspace_id' => $workspace->id,
                        'board_list_id' => $targetListId,
                        'title' => (string) ($cardData['title'] ?? 'Task'),
                        'description' => $this->sanitizer->sanitize((string) ($cardData['description'] ?? '')),
                        'priority' => $priority,
                        'due_date' => $cardData['due_date'] ?? null,
                        'labels' => is_array($cardData['labels'] ?? null) ? $cardData['labels'] : [],
                        'position' => (int) ($cardData['position'] ?? ($cIndex + 1)),
                    ]);

                    $assigneeIds = collect($cardData['assignee_ids'] ?? [])
                        ->map(fn ($id) => $userIdMap[(int) $id] ?? null)
                        ->filter()
                        ->values()
                        ->all();
                    $card->assignees()->sync($assigneeIds);

                    foreach (($cardData['checklist_items'] ?? []) as $clIndex => $clData) {
                        $card->checklistItems()->create([
                            'title' => (string) ($clData['title'] ?? 'Item'),
                            'is_completed' => (bool) ($clData['is_completed'] ?? false),
                            'position' => (int) ($clData['position'] ?? ($clIndex + 1)),
                        ]);
                    }

                    foreach (($cardData['comments'] ?? []) as $cmData) {
                        $authorId = $userIdMap[(int) ($cmData['user_id'] ?? 0)]
                            ?? User::first()?->id;
                        if ($authorId && ! empty($cmData['body'])) {
                            $parentComment = CardComment::create([
                                'card_id' => $card->id,
                                'user_id' => $authorId,
                                'body' => (string) $cmData['body'],
                            ]);

                            foreach (($cmData['replies'] ?? []) as $replyData) {
                                $replyAuthorId = $userIdMap[(int) ($replyData['user_id'] ?? 0)]
                                    ?? User::first()?->id;
                                if ($replyAuthorId && ! empty($replyData['body'])) {
                                    CardComment::create([
                                        'card_id' => $card->id,
                                        'user_id' => $replyAuthorId,
                                        'parent_id' => $parentComment->id,
                                        'body' => (string) $replyData['body'],
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            $newAdmin = User::where('role', User::ROLE_ADMIN)->first() ?? User::first();
            if ($newAdmin) {
                \Illuminate\Support\Facades\Auth::login($newAdmin, true);
                $request->session()->forget('preview_user_id');
            }
        });

        $newActor = $request->user();

        return response()->json([
            'state' => $this->state->buildBootstrap($newActor, $newActor),
        ]);
    }

    public function resetDemo(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! config('gtask.demo_mode', false)) {
            return response()->json(['message' => 'Demo reset is disabled in production mode.'], 403);
        }

        if (! $actor->isAdmin()) {
            return response()->json(['message' => 'Only Super Admin can reset demo data.'], 403);
        }

        app(DemoDataSeeder::class)->run();

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        \Illuminate\Support\Facades\Auth::login($admin, true);
        $request->session()->forget('preview_user_id');

        return response()->json([
            'state' => $this->state->buildBootstrap($admin, $admin),
        ]);
    }
}
