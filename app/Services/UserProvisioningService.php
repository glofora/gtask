<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserProvisioningService
{
    public function createUser(array $attributes): User
    {
        return DB::transaction(function () use ($attributes): User {
            $name = trim((string) $attributes['name']);
            $email = Str::lower(trim((string) $attributes['email']));
            $role = $attributes['role'] ?? $this->determineSignupRole();

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'google_id' => $attributes['google_id'] ?? null,
                'handle' => $this->uniqueHandle($attributes['handle'] ?? Str::before($email, '@') ?: $name),
                'initials' => $this->deriveInitials($name),
                'job_title' => $attributes['job_title'] ?? 'Workspace Member',
                'role' => in_array($role, User::ROLES, true) ? $role : User::ROLE_MEMBER,
                'is_active' => true,
                'avatar_color' => $attributes['avatar_color'] ?? $this->pickAvatarColor($email),
                'avatar_url' => $attributes['avatar_url'] ?? null,
                'auth_provider' => $attributes['auth_provider'] ?? 'email',
                'email_verified_at' => $attributes['email_verified_at'] ?? null,
                'last_login_at' => $attributes['last_login_at'] ?? now(),
                'password' => $attributes['password'] ?? Hash::make(Str::random(40)),
            ]);

            if (! empty($attributes['workspace_ids'])) {
                $user->workspaces()->sync($attributes['workspace_ids']);
            } else {
                $this->provisionStarterWorkspaceIfEmpty($user);
            }

            return $user;
        });
    }

    public function provisionStarterWorkspaceIfEmpty(User $user): void
    {
        if ($user->workspaces()->exists()) {
            return;
        }

        if ($user->isAdmin() && Workspace::exists()) {
            return;
        }

        $maxPosition = (int) Workspace::max('position');
        $firstName = Str::before($user->name, ' ') ?: $user->name;

        $workspace = Workspace::create([
            'code' => Str::upper(Str::substr($user->initials ?: 'MY', 0, 4)),
            'name' => "{$firstName}'s Workspace",
            'description' => 'Personal Kanban & schedule workspace',
            'theme_accent' => 'indigo',
            'position' => $maxPosition + 1,
        ]);

        $workspace->members()->sync([$user->id]);

        foreach (['To Do', 'In Progress', 'Done'] as $index => $listName) {
            $workspace->lists()->create([
                'name' => $listName,
                'position' => $index + 1,
            ]);
        }
    }

    public function determineSignupRole(): string
    {
        if (User::count() === 0) {
            return User::ROLE_ADMIN;
        }

        $configured = (string) config('gtask.default_signup_role', User::ROLE_MEMBER);

        return in_array($configured, [User::ROLE_MANAGER, User::ROLE_MEMBER, User::ROLE_VIEWER], true)
            ? $configured
            : User::ROLE_MEMBER;
    }

    public function uniqueHandle(string $seed): string
    {
        $base = Str::lower(preg_replace('/[^a-zA-Z0-9_]/', '', $seed) ?: 'user');
        $base = Str::substr($base, 0, 24);
        if ($base === '') {
            $base = 'user';
        }

        $candidate = $base;
        $suffix = 1;
        while (User::where('handle', $candidate)->exists()) {
            $candidate = Str::substr($base, 0, 20).$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function deriveInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = collect($words)
            ->filter()
            ->take(2)
            ->map(fn ($w) => Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'NB';
    }

    private function pickAvatarColor(string $email): string
    {
        $palette = ['indigo', 'emerald', 'sky', 'violet', 'amber', 'rose'];

        return $palette[abs(crc32($email)) % count($palette)];
    }
}
