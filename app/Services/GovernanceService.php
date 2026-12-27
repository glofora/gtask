<?php

namespace App\Services;

use App\Models\CardAttachment;
use App\Models\Invitation;
use App\Models\UploadLimitRequest;
use App\Models\User;

class GovernanceService
{
    public function __construct(private readonly UploadQuotaService $quota) {}

    /**
     * Build portal governance state for the configured .env approval/limit operator.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(): array
    {
        $todayUsageByUser = CardAttachment::query()
            ->selectRaw('user_id, COALESCE(SUM(size_bytes), 0) as total_bytes')
            ->whereNotNull('user_id')
            ->where('created_at', '>=', now()->startOfDay())
            ->groupBy('user_id')
            ->pluck('total_bytes', 'user_id');

        $totalUsageByUser = CardAttachment::query()
            ->selectRaw('user_id, COALESCE(SUM(size_bytes), 0) as total_bytes, COUNT(*) as files_count')
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $clients = User::orderBy('is_approved')
            ->orderBy('id')
            ->get()
            ->map(function (User $u) use ($todayUsageByUser, $totalUsageByUser): array {
                $usedTodayBytes = (int) ($todayUsageByUser[$u->id] ?? 0);
                $totalRow = $totalUsageByUser->get($u->id);
                $limitMb = $this->quota->limitMbFor($u);

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'handle' => $u->handle,
                    'initials' => $u->initials,
                    'role' => $u->role,
                    'auth_provider' => $u->auth_provider ?? 'email',
                    'is_active' => (bool) $u->is_active,
                    'is_approved' => (bool) $u->is_approved,
                    'approved_at_human' => $u->approved_at?->diffForHumans(),
                    'created_at_human' => $u->created_at?->diffForHumans() ?? 'just now',
                    'daily_upload_limit_mb' => $limitMb,
                    'has_custom_limit' => $u->daily_upload_limit_mb !== null,
                    'used_today_bytes' => $usedTodayBytes,
                    'used_today_formatted' => $this->quota->formatBytes($usedTodayBytes),
                    'total_storage_bytes' => (int) ($totalRow->total_bytes ?? 0),
                    'total_storage_formatted' => $this->quota->formatBytes((int) ($totalRow->total_bytes ?? 0)),
                    'files_count' => (int) ($totalRow->files_count ?? 0),
                ];
            })
            ->values()
            ->all();

        $limitRequests = UploadLimitRequest::with(['user:id,name,email,role,daily_upload_limit_mb', 'reviewer:id,name'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (UploadLimitRequest $req): array => [
                'id' => $req->id,
                'user_id' => $req->user_id,
                'user_name' => $req->user?->name ?? 'Unknown User',
                'user_email' => $req->user?->email ?? '',
                'user_role' => $req->user?->role ?? User::ROLE_MEMBER,
                'current_user_limit_mb' => $req->user ? $this->quota->limitMbFor($req->user) : $req->current_limit_mb,
                'current_limit_mb' => $req->current_limit_mb,
                'requested_limit_mb' => $req->requested_limit_mb,
                'approved_limit_mb' => $req->approved_limit_mb,
                'used_bytes_at_request' => $req->used_bytes_at_request,
                'used_formatted_at_request' => $this->quota->formatBytes($req->used_bytes_at_request),
                'reason' => $req->reason,
                'status' => $req->status,
                'reviewer_name' => $req->reviewer?->name,
                'reviewed_at_human' => $req->reviewed_at?->diffForHumans(),
                'created_at_human' => $req->created_at?->diffForHumans() ?? 'just now',
            ])
            ->values()
            ->all();

        $invitations = Invitation::with('inviter:id,name,email')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (Invitation $inv): array => [
                'id' => $inv->id,
                'name' => $inv->name,
                'email' => $inv->email,
                'role' => $inv->role,
                'inviter_name' => $inv->inviter?->name ?? 'System',
                'status' => $inv->isAccepted() ? 'accepted' : ($inv->isExpired() ? 'expired' : 'pending'),
                'expires_at_human' => $inv->expires_at->diffForHumans(),
                'created_at_human' => $inv->created_at?->diffForHumans() ?? 'just now',
            ])
            ->values()
            ->all();

        $pendingAccountsCount = collect($clients)->where('is_approved', false)->count();
        $pendingLimitRequestsCount = collect($limitRequests)->where('status', UploadLimitRequest::STATUS_PENDING)->count();
        $pendingInvitationsCount = collect($invitations)->where('status', 'pending')->count();

        return [
            'pending_accounts_count' => $pendingAccountsCount,
            'pending_limit_requests_count' => $pendingLimitRequestsCount,
            'pending_invitations_count' => $pendingInvitationsCount,
            'total_pending_count' => $pendingAccountsCount + $pendingLimitRequestsCount,
            'default_limit_mb' => max(1, (int) config('gtask.daily_upload_limit_mb', 100)),
            'clients' => $clients,
            'limit_requests' => $limitRequests,
            'invitations' => $invitations,
        ];
    }
}
