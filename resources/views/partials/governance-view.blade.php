<div class="nb-scroll flex-1 overflow-y-auto p-4 sm:p-6" x-show="isPlatformOperator">
    <div class="mx-auto max-w-6xl space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Pending Approvals</p>
                <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400" x-text="governance?.pending_accounts_count ?? 0"></p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">New admin accounts awaiting approval</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Limit Requests</p>
                <p class="mt-1 text-2xl font-bold text-indigo-600 dark:text-indigo-400" x-text="governance?.pending_limit_requests_count ?? 0"></p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pending daily upload extensions</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Pending Invitations</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400" x-text="governance?.pending_invitations_count ?? 0"></p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Active invitation requests</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Total Clients / Users</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white" x-text="(governance?.clients || []).length"></p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="`Default quota: ${governance?.default_limit_mb ?? 100} MB/day`"></p>
            </div>
        </div>

        <!-- Upload Limit Extension Requests -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Upload Limit Extension Requests</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Review user requests for extra daily storage and approve or adjust their MB/day limit.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead>
                        <tr class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-4">Client / User</th>
                            <th class="py-2.5 pr-4">Used At Request</th>
                            <th class="py-2.5 pr-4">Current Limit</th>
                            <th class="py-2.5 pr-4">Requested Limit</th>
                            <th class="py-2.5 pr-4">Reason</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                        <template x-if="(governance?.limit_requests || []).length === 0">
                            <tr>
                                <td colspan="7" class="py-6 text-center text-xs text-slate-400">No upload limit extension requests yet.</td>
                            </tr>
                        </template>
                        <template x-for="req in (governance?.limit_requests || [])" :key="req.id">
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold text-slate-900 dark:text-white" x-text="req.user_name"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="req.user_email"></p>
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300" x-text="req.used_formatted_at_request"></td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300" x-text="`${req.current_limit_mb} MB/day`"></td>
                                <td class="py-3 pr-4 font-semibold text-indigo-600 dark:text-indigo-400" x-text="`${req.requested_limit_mb} MB/day`"></td>
                                <td class="max-w-xs py-3 pr-4 text-slate-600 dark:text-slate-300" x-text="req.reason || '—'"></td>
                                <td class="py-3 pr-4">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                        :class="{
                                            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': req.status === 'pending',
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': req.status === 'approved',
                                            'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': req.status === 'rejected',
                                        }"
                                        x-text="req.status"
                                    ></span>
                                </td>
                                <td class="py-3 text-right">
                                    <template x-if="req.status === 'pending'">
                                        <div class="inline-flex items-center gap-1.5">
                                            <input
                                                type="number"
                                                min="1"
                                                max="102400"
                                                x-model.number="limitRequestDrafts[req.id]"
                                                class="w-20 rounded-lg border border-slate-200 px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                title="Limit in MB/day"
                                            >
                                            <button
                                                type="button"
                                                @click="approveLimitRequest(req)"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                type="button"
                                                @click="rejectLimitRequest(req)"
                                                class="rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                            >
                                                Reject
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="req.status !== 'pending'">
                                        <span class="text-[11px] text-slate-400" x-text="req.approved_limit_mb ? `Set to ${req.approved_limit_mb} MB` : (req.reviewed_at_human || 'Reviewed')"></span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Clients & Daily Upload Limits (Direct Extension) -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Clients, Account Approvals &amp; Daily Limits</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Approve pending accounts, view today's usage and total storage, and extend any client's daily upload limit.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead>
                        <tr class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-4">Client</th>
                            <th class="py-2.5 pr-4">Role &amp; Auth</th>
                            <th class="py-2.5 pr-4">Approval Status</th>
                            <th class="py-2.5 pr-4">Today's Usage</th>
                            <th class="py-2.5 pr-4">Total Stored</th>
                            <th class="py-2.5 pr-4">Daily Limit (MB)</th>
                            <th class="py-2.5 text-right">Manage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                        <template x-for="client in (governance?.clients || [])" :key="client.id">
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold text-slate-900 dark:text-white" x-text="client.name"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="client.email"></p>
                                </td>
                                <td class="py-3 pr-4">
                                    <span :class="roleBadgeClass(client.role)" class="rounded px-1.5 py-0.5 text-[10px] font-semibold" x-text="getRoleMeta(client.role).short_label"></span>
                                    <span class="ml-1 text-[11px] text-slate-400" x-text="client.auth_provider"></span>
                                </td>
                                <td class="py-3 pr-4">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="client.is_approved
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'"
                                        x-text="client.is_approved ? 'Approved' : 'Pending Approval'"
                                    ></span>
                                    <span
                                        x-show="!client.is_active"
                                        class="ml-1 inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
                                    >
                                        Inactive
                                    </span>
                                </td>
                                <td class="py-3 pr-4 font-medium text-slate-700 dark:text-slate-200" x-text="`${client.used_today_formatted} / ${client.daily_upload_limit_mb} MB`"></td>
                                <td class="py-3 pr-4 text-slate-500 dark:text-slate-400" x-text="`${client.total_storage_formatted} (${client.files_count} files)`"></td>
                                <td class="py-3 pr-4">
                                    <div class="inline-flex items-center gap-1.5">
                                        <input
                                            type="number"
                                            min="1"
                                            max="102400"
                                            x-model.number="clientLimitDrafts[client.id]"
                                            class="w-20 rounded-lg border border-slate-200 px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        >
                                        <button
                                            type="button"
                                            @click="saveClientUploadLimit(client, clientLimitDrafts[client.id])"
                                            class="rounded-lg bg-indigo-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-indigo-700"
                                        >
                                            Extend
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-show="!client.is_approved || !client.is_active"
                                            @click="approveAccount(client.id)"
                                            class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                        >
                                            Approve
                                        </button>
                                        <button
                                            type="button"
                                            x-show="client.is_approved && client.is_active && client.id !== authUser?.id"
                                            @click="rejectAccount(client.id)"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-rose-950/40"
                                        >
                                            Deactivate
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Invitation Requests -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Invitation Requests</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Workspace invitations sent to team members and clients.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead>
                        <tr class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-4">Invitee</th>
                            <th class="py-2.5 pr-4">Role</th>
                            <th class="py-2.5 pr-4">Invited By</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5">Expires</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                        <template x-if="(governance?.invitations || []).length === 0">
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs text-slate-400">No invitations sent yet.</td>
                            </tr>
                        </template>
                        <template x-for="inv in (governance?.invitations || [])" :key="inv.id">
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold text-slate-900 dark:text-white" x-text="inv.name"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="inv.email"></p>
                                </td>
                                <td class="py-3 pr-4">
                                    <span :class="roleBadgeClass(inv.role)" class="rounded px-1.5 py-0.5 text-[10px] font-semibold" x-text="getRoleMeta(inv.role).short_label"></span>
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300" x-text="inv.inviter_name"></td>
                                <td class="py-3 pr-4">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                        :class="{
                                            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': inv.status === 'pending',
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': inv.status === 'accepted',
                                            'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400': inv.status === 'expired',
                                        }"
                                        x-text="inv.status"
                                    ></span>
                                </td>
                                <td class="py-3 text-slate-500 dark:text-slate-400" x-text="inv.expires_at_human"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
