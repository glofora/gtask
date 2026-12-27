<?php

namespace App\Http\Controllers;

use App\Mail\TeamInviteMail;
use App\Models\User;
use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\RbacService;
use App\Services\UserProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class TeamController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
        private readonly UserProvisioningService $provisioning,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'handle' => ['required', 'string', 'max:60', 'unique:users,handle'],
            'initials' => ['nullable', 'string', 'max:4'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(User::ROLES)],
            'avatar_color' => ['nullable', Rule::in(['indigo', 'emerald', 'amber', 'rose', 'sky', 'violet'])],
            'workspace_ids' => ['nullable', 'array'],
            'workspace_ids.*' => ['integer', 'exists:workspaces,id'],
        ]);

        if (! $this->rbac->canInviteMember($actor, $validated['role'])) {
            return response()->json(['message' => 'Your role cannot invite a team member with this role.'], 403);
        }

        $handle = ltrim(Str::lower(trim($validated['handle'])), '@');
        $initials = ! empty($validated['initials'])
            ? Str::upper(trim($validated['initials']))
            : $this->provisioning->deriveInitials($validated['name']);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'handle' => $handle,
            'initials' => $initials,
            'job_title' => $validated['job_title'] ?? 'Team Member',
            'role' => $validated['role'],
            'is_active' => true,
            'avatar_color' => $validated['avatar_color'] ?? 'sky',
            'auth_provider' => 'email',
            'password' => Hash::make(Str::random(32)),
        ]);

        if (! empty($validated['workspace_ids'])) {
            $user->workspaces()->sync($validated['workspace_ids']);
        }

        try {
            $workspaceNames = Workspace::whereIn('id', $validated['workspace_ids'] ?? [])
                ->pluck('name')
                ->all();
            Mail::to($user->email)->send(new TeamInviteMail(
                invitedEmail: $user->email,
                invitedName: $user->name,
                invitedRole: $user->role,
                invitedBy: $actor,
                workspaceNames: $workspaceNames,
                acceptUrl: route('login'),
            ));
        } catch (Throwable $e) {
            Log::warning('Team invite email dispatch failed', ['email' => $user->email, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'created_user_id' => $user->id,
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $newRole = $validated['role'];

        if (! $this->rbac->canChangeRole($actor, $user, $newRole)) {
            return response()->json([
                'message' => 'Restricted: Only Super Admin can alter Admin roles or promote users to Admin.',
            ], 403);
        }

        if ($user->isAdmin() && $newRole !== User::ROLE_ADMIN) {
            $adminCount = User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'message' => 'Cannot demote the last active Super Admin.',
                ], 422);
            }
        }

        $user->update(['role' => $newRole]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function updateWorkspaces(Request $request, User $user): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        if (! $this->rbac->canManageWorkspaceMembers($actor)) {
            return response()->json(['message' => 'Your role cannot manage workspace assignments.'], 403);
        }

        if ($user->isAdmin() && ! $actor->isAdmin()) {
            return response()->json(['message' => 'Managers cannot modify Super Admin workspace assignments.'], 403);
        }

        $validated = $request->validate([
            'workspace_ids' => ['present', 'array'],
            'workspace_ids.*' => ['integer', 'exists:workspaces,id'],
        ]);

        $user->workspaces()->sync($validated['workspace_ids']);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        if (! $actor->isAdmin()) {
            return response()->json(['message' => 'Only Super Admin can activate or deactivate accounts.'], 403);
        }

        if ($user->id === $request->user()?->id || $user->id === $actor->id) {
            return response()->json(['message' => 'You cannot deactivate your own active account.'], 422);
        }

        if ($user->isAdmin() && $user->is_active) {
            $activeAdmins = User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return response()->json(['message' => 'Cannot deactivate the last active Super Admin.'], 422);
            }
        }

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }
}
