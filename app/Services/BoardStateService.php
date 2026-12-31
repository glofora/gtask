<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BoardStateService
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly GovernanceService $governance,
    ) {}

    public function resolveActor(Request $request): User
    {
        /** @var User $realUser */
        $realUser = $request->user();

        if ($this->canSwitchSession($realUser)) {
            $previewUserId = $request->session()->get('preview_user_id');
            if ($previewUserId && (int) $previewUserId !== $realUser->id) {
                $previewUser = User::where('is_active', true)->find($previewUserId);
                if ($previewUser) {
                    return $previewUser;
                }
                $request->session()->forget('preview_user_id');
            }
        }

        return $realUser;
    }

    public function canSwitchSession(User $realUser): bool
    {
        return $realUser->isAdmin() || (bool) config('gtask.demo_mode', false);
    }

    public function buildBootstrap(User $actor, ?User $realUser = null): array
    {
        $realUser = $realUser ?? Auth::user() ?? $actor;

        $users = User::with('workspaces:id')
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 WHEN 'member' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'handle' => $u->handle,
                'initials' => $u->initials,
                'job_title' => $u->job_title,
                'role' => $u->role,
                'is_active' => (bool) $u->is_active,
                'avatar_color' => $u->avatar_color,
                'avatar_url' => $u->avatar_url,
                'auth_provider' => $u->auth_provider ?? 'email',
                'email' => $u->email,
                'workspace_ids' => $u->workspaces->pluck('id')->values()->all(),
            ])->values()->all();

        $workspaceQuery = Workspace::with([
            'members:id',
            'lists',
            'cards.assignees:id',
            'cards.checklistItems',
            'cards.attachments.uploader:id,name,initials',
            'cards.comments.author:id,name,initials,role,avatar_color,avatar_url,handle',
        ])->orderBy('position')->orderBy('id');

        if (! $actor->isAdmin()) {
            $workspaceQuery->whereHas('members', fn ($q) => $q->where('users.id', $actor->id));
        }

        $workspaces = $workspaceQuery->get()->map(function (Workspace $ws) {
            return [
                'id' => $ws->id,
                'code' => $ws->code,
                'ads_enabled' => ! empty($ws->ad_settings['enabled']),
                'name' => $ws->name,
                'description' => $ws->description,
                'theme_accent' => $ws->theme_accent,
                'position' => $ws->position,
                'member_ids' => $ws->members->pluck('id')->values()->all(),
                'lists' => $ws->lists->map(fn ($list) => [
                    'id' => $list->id,
                    'workspace_id' => $list->workspace_id,
                    'name' => $list->name,
                    'position' => $list->position,
                ])->values()->all(),
                'cards' => $ws->cards->map(fn ($card) => [
                    'id' => $card->id,
                    'workspace_id' => $card->workspace_id,
                    'board_list_id' => $card->board_list_id,
                    'title' => $card->title,
                    'description' => $card->description ?? '',
                    'priority' => $card->priority,
                    'due_date' => $card->due_date?->format('Y-m-d'),
                    'labels' => $card->labels ?? [],
                    'position' => $card->position,
                    'assignee_ids' => $card->assignees->pluck('id')->values()->all(),
                    'checklist_items' => $card->checklistItems->map(fn ($item) => [
                        'id' => $item->id,
                        'card_id' => $item->card_id,
                        'title' => $item->title,
                        'is_completed' => (bool) $item->is_completed,
                        'ad_client_id' => $item->ad_client_id,
                        'ad_paused_on' => $item->ad_paused_on,
                        'position' => $item->position,
                    ])->values()->all(),
                    'attachments' => $card->attachments->map(fn ($att) => [
                        'id' => $att->id,
                        'card_id' => $att->card_id,
                        'user_id' => $att->user_id,
                        'original_name' => $att->original_name,
                        'mime_type' => $att->mime_type,
                        'size_bytes' => (int) $att->size_bytes,
                        'original_size_bytes' => $att->original_size_bytes ? (int) $att->original_size_bytes : null,
                        'is_image' => (bool) $att->is_image,
                        'download_url' => route('api.attachments.show', ['attachment' => $att->id]),
                        'preview_url' => route('api.attachments.show', ['attachment' => $att->id, 'inline' => 1]),
                        'created_at_human' => $att->created_at?->diffForHumans() ?? 'just now',
                        'uploader' => $att->uploader ? [
                            'id' => $att->uploader->id,
                            'name' => $att->uploader->name,
                            'initials' => $att->uploader->initials,
                        ] : null,
                    ])->values()->all(),
                    'comments_count' => $card->comments->count(),
                    'comments' => $card->comments
                        ->whereNull('parent_id')
                        ->map(function ($comment) use ($card) {
                            $replies = $card->comments
                                ->where('parent_id', $comment->id)
                                ->sortBy('id')
                                ->map(fn ($reply) => $this->serializeComment($reply))
                                ->values()
                                ->all();

                            return array_merge($this->serializeComment($comment), [
                                'replies' => $replies,
                            ]);
                        })->values()->all(),
                ])->values()->all(),
            ];
        })->values()->all();

        $activeUserPayload = collect($users)->firstWhere('id', $actor->id);
        $authUserPayload = collect($users)->firstWhere('id', $realUser->id);

        $invitations = $this->rbac->canInviteMember($actor)
            ? Invitation::with('inviter:id,name')
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->get()
                ->map(fn (Invitation $inv) => [
                    'id' => $inv->id,
                    'name' => $inv->name,
                    'email' => $inv->email,
                    'job_title' => $inv->job_title,
                    'role' => $inv->role,
                    'workspace_ids' => $inv->workspace_ids ?? [],
                    'accept_url' => route('invitations.accept.show', ['token' => $inv->token]),
                    'expires_at_human' => $inv->expires_at->diffForHumans(),
                    'inviter_name' => $inv->inviter?->name,
                ])->values()->all()
            : [];

        $isPlatformOperator = $this->rbac->isPlatformOperator($realUser);

        return [
            'auth_user' => $authUserPayload,
            'active_user' => $activeUserPayload,
            'is_impersonating' => $realUser->id !== $actor->id,
            'can_switch_session' => $this->canSwitchSession($realUser),
            'is_platform_operator' => $isPlatformOperator,
            'demo_mode' => (bool) config('gtask.demo_mode', false),
            'permissions' => $this->rbac->permissionsFor($actor),
            'roles' => $this->rbac->roleDefinitions(),
            'theme_accents' => Workspace::THEME_ACCENTS,
            'users' => $users,
            'invitations' => $invitations,
            'workspaces' => $workspaces,
            'governance' => $isPlatformOperator ? $this->governance->buildPayload() : null,
        ];
    }

    private function serializeComment($comment): array
    {
        return [
            'id' => $comment->id,
            'card_id' => $comment->card_id,
            'user_id' => $comment->user_id,
            'parent_id' => $comment->parent_id,
            'body' => $comment->body,
            'created_at' => $comment->created_at?->toIso8601String(),
            'created_at_human' => $comment->created_at?->diffForHumans() ?? 'just now',
            'author' => $comment->author ? [
                'id' => $comment->author->id,
                'name' => $comment->author->name,
                'initials' => $comment->author->initials,
                'role' => $comment->author->role,
                'avatar_color' => $comment->author->avatar_color,
                'avatar_url' => $comment->author->avatar_url,
                'handle' => $comment->author->handle,
            ] : null,
        ];
    }
}
