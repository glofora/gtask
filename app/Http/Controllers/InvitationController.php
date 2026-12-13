<?php

namespace App\Http\Controllers;

use App\Mail\TeamInviteMail;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\RbacService;
use App\Services\UserProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class InvitationController extends Controller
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
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(User::ROLES)],
            'workspace_ids' => ['nullable', 'array'],
            'workspace_ids.*' => ['integer', 'exists:workspaces,id'],
        ], [
            'email.unique' => 'A user with this email is already a team member.',
        ]);

        if (! $this->rbac->canInviteMember($actor, $validated['role'])) {
            return response()->json(['message' => 'Your role cannot invite a team member with this role.'], 403);
        }

        $email = Str::lower(trim($validated['email']));

        Invitation::where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        $invitation = Invitation::create([
            'token' => Str::random(48),
            'email' => $email,
            'name' => trim($validated['name']),
            'job_title' => $validated['job_title'] ?? 'Team Member',
            'role' => $validated['role'],
            'workspace_ids' => collect($validated['workspace_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all(),
            'invited_by' => $actor->id,
            'expires_at' => now()->addDays(Invitation::EXPIRY_DAYS),
        ]);

        $this->dispatchInviteEmail($invitation, $actor);

        return response()->json([
            'created_invitation_id' => $invitation->id,
            'accept_url' => route('invitations.accept.show', ['token' => $invitation->token]),
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function resend(Request $request, Invitation $invitation): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        if (! $this->rbac->canInviteMember($actor, $invitation->role)) {
            return response()->json(['message' => 'Your role cannot resend this invitation.'], 403);
        }

        if ($invitation->isAccepted()) {
            return response()->json(['message' => 'This invitation has already been accepted.'], 422);
        }

        $invitation->forceFill([
            'expires_at' => now()->addDays(Invitation::EXPIRY_DAYS),
        ])->save();

        $this->dispatchInviteEmail($invitation, $actor);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function destroy(Request $request, Invitation $invitation): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        if (! $this->rbac->canInviteMember($actor, $invitation->role)) {
            return response()->json(['message' => 'Your role cannot revoke this invitation.'], 403);
        }

        $invitation->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function showAccept(Request $request, string $token): View
    {
        $invitation = Invitation::with('inviter')
            ->where('token', $token)
            ->first();

        if (! $invitation || $invitation->isAccepted() || $invitation->isExpired()) {
            return view('auth.accept-invite', [
                'invitation' => null,
                'workspaceNames' => [],
                'googleConfigured' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
                'invalidReason' => ! $invitation
                    ? 'This invitation link is invalid or has been revoked.'
                    : ($invitation->isAccepted() ? 'This invitation has already been accepted. Please sign in.' : 'This invitation link has expired. Ask your workspace admin to resend it.'),
            ]);
        }

        $request->session()->put('pending_invite_token', $invitation->token);

        $workspaceNames = Workspace::whereIn('id', $invitation->workspace_ids ?? [])
            ->pluck('name')
            ->all();

        return view('auth.accept-invite', [
            'invitation' => $invitation,
            'workspaceNames' => $workspaceNames,
            'googleConfigured' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'invalidReason' => null,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::where('token', $token)->first();

        if (! $invitation || $invitation->isAccepted() || $invitation->isExpired()) {
            return redirect()->route('login')->withErrors([
                'email' => 'This invitation is invalid, expired, or already accepted.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (User::where('email', $invitation->email)->exists()) {
            $invitation->forceFill(['accepted_at' => now()])->save();

            return redirect()->route('login')->withErrors([
                'email' => 'An account with this email already exists. Please sign in.',
            ]);
        }

        $user = DB::transaction(function () use ($invitation, $validated): User {
            $workspaceIds = Workspace::whereIn('id', $invitation->workspace_ids ?? [])
                ->pluck('id')
                ->all();

            $created = $this->provisioning->createUser([
                'name' => trim($validated['name']),
                'email' => $invitation->email,
                'password' => $validated['password'],
                'role' => $invitation->role,
                'job_title' => $invitation->job_title ?: 'Team Member',
                'auth_provider' => 'email',
                'email_verified_at' => now(),
                'last_login_at' => now(),
                'workspace_ids' => $workspaceIds,
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $created;
        });

        Auth::login($user, true);
        $request->session()->forget(['pending_invite_token', 'preview_user_id']);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    private function dispatchInviteEmail(Invitation $invitation, User $actor): void
    {
        try {
            $workspaceNames = Workspace::whereIn('id', $invitation->workspace_ids ?? [])
                ->pluck('name')
                ->all();

            Mail::to($invitation->email)->send(new TeamInviteMail(
                invitedEmail: $invitation->email,
                invitedName: $invitation->name,
                invitedRole: $invitation->role,
                invitedBy: $actor,
                workspaceNames: $workspaceNames,
                acceptUrl: route('invitations.accept.show', ['token' => $invitation->token]),
            ));
        } catch (Throwable $e) {
            Log::warning('Team invite email dispatch failed', [
                'email' => $invitation->email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
