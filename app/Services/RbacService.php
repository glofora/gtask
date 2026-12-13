<?php

namespace App\Services;

use App\Models\CardAttachment;
use App\Models\CardComment;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

class RbacService
{
    /**
     * Metadata describing all 4 RBAC roles for UI display and enforcement.
     */
    public function roleDefinitions(): array
    {
        return [
            User::ROLE_ADMIN => [
                'key' => User::ROLE_ADMIN,
                'label' => 'Super Admin',
                'short_label' => 'Admin',
                'badge_color' => 'indigo',
                'description' => 'Full control over all workspaces, user roles, board lists, task deletion, and final approvals.',
                'sidebar_summary' => 'Full Admin: Manage roles, workspaces, lists, and delete cards.',
            ],
            User::ROLE_MANAGER => [
                'key' => User::ROLE_MANAGER,
                'label' => 'Manager',
                'short_label' => 'Manager',
                'badge_color' => 'emerald',
                'description' => 'Create/edit boards, lists, and tasks; assign team members. Restricted from altering Admin roles.',
                'sidebar_summary' => 'Manager: Create/edit boards, lists, tasks, and assign members.',
            ],
            User::ROLE_MEMBER => [
                'key' => User::ROLE_MEMBER,
                'label' => 'Member',
                'short_label' => 'Member',
                'badge_color' => 'sky',
                'description' => 'Create & move cards, check off subtasks, and post discussion comments. Cannot delete workspaces.',
                'sidebar_summary' => 'Member: Create & move cards, check subtasks, and comment.',
            ],
            User::ROLE_VIEWER => [
                'key' => User::ROLE_VIEWER,
                'label' => 'Viewer (Client)',
                'short_label' => 'Viewer',
                'badge_color' => 'amber',
                'description' => 'Read-only board & calendar visibility with ability to leave review comments on shared cards.',
                'sidebar_summary' => 'Viewer: Read-only board & calendar with review comments.',
            ],
        ];
    }

    public function permissionsFor(User $user): array
    {
        return [
            'create_workspace' => $this->canCreateWorkspace($user),
            'edit_workspace' => $this->canEditWorkspace($user),
            'delete_workspace' => $this->canDeleteWorkspace($user),
            'manage_lists' => $this->canManageLists($user),
            'create_card' => $this->canCreateCard($user),
            'edit_card' => $this->canEditCard($user),
            'assign_card_members' => $this->canAssignCardMembers($user),
            'move_card' => $this->canMoveCard($user),
            'delete_card' => $this->canDeleteCard($user),
            'manage_checklist' => $this->canManageChecklist($user),
            'manage_attachments' => $this->canManageAttachments($user),
            'post_comment' => $this->canPostComment($user),
            'invite_member' => $this->canInviteMember($user),
            'manage_roles' => $this->canManageAnyRoles($user),
            'manage_admin_roles' => $user->isAdmin(),
            'manage_workspace_members' => $this->canManageWorkspaceMembers($user),
            'manage_user_status' => $user->isAdmin(),
            'export_data' => true,
            'import_data' => $user->isAdmin(),
            'reset_demo' => $user->isAdmin() && (bool) config('gtask.demo_mode', false),
        ];
    }

    public function canAccessWorkspace(User $user, Workspace $workspace): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $workspace->members()->where('users.id', $user->id)->exists();
    }

    public function canCreateWorkspace(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canEditWorkspace(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canDeleteWorkspace(User $user): bool
    {
        return $user->isAdmin();
    }

    public function canManageLists(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canCreateCard(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true);
    }

    public function canEditCard(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true);
    }

    public function canAssignCardMembers(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canMoveCard(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true);
    }

    public function canDeleteCard(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canManageChecklist(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true);
    }

    public function canManageAttachments(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true);
    }

    public function canDeleteAttachment(User $user, CardAttachment $attachment): bool
    {
        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true)) {
            return true;
        }

        return $user->isMember() && $attachment->user_id === $user->id;
    }

    public function canPostComment(User $user): bool
    {
        return in_array($user->role, User::ROLES, true);
    }

    public function canDeleteComment(User $user, CardComment $comment): bool
    {
        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true)) {
            return true;
        }

        return $comment->user_id === $user->id;
    }

    public function canInviteMember(User $user, string $targetRole = User::ROLE_MEMBER): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            return $targetRole !== User::ROLE_ADMIN;
        }

        return false;
    }

    public function canManageAnyRoles(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function canChangeRole(User $actor, User $target, string $newRole): bool
    {
        if ($actor->isAdmin()) {
            return in_array($newRole, User::ROLES, true);
        }

        if ($actor->isManager()) {
            if ($target->isAdmin() || $newRole === User::ROLE_ADMIN) {
                return false;
            }

            return in_array($newRole, User::ROLES, true);
        }

        return false;
    }

    public function canManageWorkspaceMembers(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    /**
     * Determine whether the user's email matches ACCOUNT_APPROVAL_EMAIL or UPLOAD_LIMIT_REQUEST_EMAIL.
     */
    public function isPlatformOperator(User $user): bool
    {
        $email = Str::lower(trim((string) $user->email));
        if ($email === '') {
            return false;
        }

        $configured = collect([
            config('gtask.account_approval_email'),
            config('gtask.upload_limit_request_email'),
            config('gtask.approval_email'),
            config('gtask.request_email'),
        ])
            ->filter(fn ($value): bool => is_string($value) && trim($value) !== '')
            ->map(fn (string $value): string => Str::lower(trim($value)))
            ->unique()
            ->all();

        return in_array($email, $configured, true);
    }
}
