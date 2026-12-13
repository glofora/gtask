<div class="nb-scroll flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
    <!-- Role Tiers Overview -->
    <section>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">System RBAC Role Tiers</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Every API action is verified server-side against the active session's role.</p>
            </div>

            <button
                x-show="permissions.invite_member"
                @click="openInviteModal()"
                class="flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Invite Team Member</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <template x-for="roleKey in ['admin', 'manager', 'member', 'viewer']" :key="roleKey">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-900 dark:text-white" x-text="getRoleMeta(roleKey).label"></span>
                        <span :class="roleBadgeClass(roleKey)" class="rounded-md px-2 py-0.5 text-[11px] font-semibold" x-text="getRoleMeta(roleKey).short_label"></span>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-400" x-text="getRoleMeta(roleKey).description"></p>
                </div>
            </template>
        </div>
    </section>

    <!-- Team Directory -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Team Directory &amp; Workspace Access</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Member</th>
                        <th class="px-5 py-3">Auth</th>
                        <th class="px-5 py-3">Title</th>
                        <th class="px-5 py-3">RBAC Role</th>
                        <th class="px-5 py-3">Assigned Workspaces</th>
                        <th class="px-5 py-3 text-right">Status / Session</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    <template x-for="user in users" :key="user.id">
                        <tr :class="!user.is_active ? 'opacity-60' : ''" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <template x-if="user.avatar_url">
                                        <img :src="user.avatar_url" :alt="user.name" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                    </template>
                                    <template x-if="!user.avatar_url">
                                        <span
                                            :class="accentBgClass(user.avatar_color)"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                            x-text="user.initials"
                                        ></span>
                                    </template>
                                    <div>
                                        <p class="font-semibold text-slate-900 dark:text-white" x-text="user.name"></p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="`@${user.handle} · ${user.email}`"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    :class="user.auth_provider === 'google' ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                                    class="rounded-md border px-2 py-0.5 text-[11px] font-semibold capitalize"
                                    x-text="user.auth_provider || 'email'"
                                ></span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300" x-text="user.job_title || 'Team Member'"></td>
                            <td class="px-5 py-3.5">
                                <template x-if="canChangeUserRole(user)">
                                    <select
                                        :value="user.role"
                                        @change="changeUserRole(user, $event.target.value)"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    >
                                        <option value="admin" x-show="activeUser.role === 'admin'">Super Admin</option>
                                        <option value="manager">Manager</option>
                                        <option value="member">Member</option>
                                        <option value="viewer">Viewer (Client)</option>
                                    </select>
                                </template>
                                <template x-if="!canChangeUserRole(user)">
                                    <span :class="roleBadgeClass(user.role)" class="inline-block rounded-md px-2.5 py-1 text-xs font-semibold" x-text="getRoleMeta(user.role).label"></span>
                                </template>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <template x-for="ws in workspaces.filter(w => user.workspace_ids.includes(w.id))" :key="ws.id">
                                        <span
                                            :class="accentBgClass(ws.theme_accent)"
                                            class="rounded-md px-2 py-0.5 text-[11px] font-bold"
                                            x-text="ws.code"
                                        ></span>
                                    </template>
                                    <button
                                        x-show="permissions.manage_workspace_members && !(user.role === 'admin' && activeUser.role !== 'admin')"
                                        @click="openMemberWorkspacesModal(user)"
                                        class="rounded-md border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                    >
                                        Edit
                                    </button>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        x-show="permissions.manage_user_status && activeUser && activeUser.id !== user.id"
                                        @click="toggleUserStatus(user)"
                                        :class="user.is_active ? 'border-slate-200 text-slate-600 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300' : 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'"
                                        class="rounded-lg border px-2 py-1 text-[11px] font-semibold"
                                        x-text="user.is_active ? 'Deactivate' : 'Activate'"
                                    ></button>

                                    <template x-if="activeUser && activeUser.id === user.id">
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            Active Session
                                        </span>
                                    </template>
                                    <template x-if="canSwitchSession && user.is_active && (!activeUser || activeUser.id !== user.id)">
                                        <button
                                            @click="switchActiveUser(user.id)"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                        >
                                            Preview Role
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Pending Invitations -->
    <section
        x-show="permissions.invite_member"
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="`Pending Invitations (${invitations.length})`"></h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Invitees can join via Google Sign-In or set their password from the invite link.</p>
            </div>
            <button
                @click="openInviteModal()"
                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                + New Invite
            </button>
        </div>

        <div x-show="invitations.length === 0" class="px-5 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
            No pending invitations right now.
        </div>

        <div x-show="invitations.length > 0" class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Invitee</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Workspaces</th>
                        <th class="px-5 py-3">Expires</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    <template x-for="inv in invitations" :key="inv.id">
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900 dark:text-white" x-text="inv.name"></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="inv.email"></p>
                            </td>
                            <td class="px-5 py-3">
                                <span :class="roleBadgeClass(inv.role)" class="rounded-md px-2 py-0.5 text-xs font-semibold" x-text="getRoleMeta(inv.role).label"></span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <template x-for="ws in workspaces.filter(w => inv.workspace_ids.includes(w.id))" :key="ws.id">
                                        <span :class="accentBgClass(ws.theme_accent)" class="rounded px-1.5 py-0.5 text-[10px] font-bold" x-text="ws.code"></span>
                                    </template>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400" x-text="inv.expires_at_human"></td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        @click="copyToClipboard(inv.accept_url, 'Invitation link copied!')"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200"
                                    >
                                        Copy Link
                                    </button>
                                    <button
                                        @click="resendInvitation(inv)"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-indigo-600 hover:bg-indigo-50 dark:border-slate-700 dark:text-indigo-400"
                                    >
                                        Resend
                                    </button>
                                    <button
                                        @click="revokeInvitation(inv)"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400"
                                    >
                                        Revoke
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
</div>
