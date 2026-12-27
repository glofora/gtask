<?php

namespace App\Services;

use App\Models\CardAttachment;
use App\Models\User;

class UploadQuotaService
{
    /**
     * Resolve the daily upload limit (in MB) for a user.
     */
    public function limitMbFor(User $user): int
    {
        if ($user->daily_upload_limit_mb !== null && $user->daily_upload_limit_mb > 0) {
            return (int) $user->daily_upload_limit_mb;
        }

        return max(1, (int) config('gtask.daily_upload_limit_mb', 100));
    }

    /**
     * Resolve the daily upload limit (in bytes) for a user.
     */
    public function limitBytesFor(User $user): int
    {
        return $this->limitMbFor($user) * 1024 * 1024;
    }

    /**
     * Calculate total bytes uploaded by the user since the start of the current day.
     */
    public function usedTodayBytesFor(User $user): int
    {
        return (int) CardAttachment::where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('size_bytes');
    }

    /**
     * Determine whether an incoming upload fits within the user's daily quota.
     *
     * @return array{
     *     allowed: bool,
     *     used_bytes: int,
     *     limit_bytes: int,
     *     limit_mb: int,
     *     remaining_bytes: int,
     *     incoming_bytes: int
     * }
     */
    public function checkCanUpload(User $user, int $incomingBytes): array
    {
        $limitMb = $this->limitMbFor($user);
        $limitBytes = $this->limitBytesFor($user);
        $usedBytes = $this->usedTodayBytesFor($user);
        $remainingBytes = max(0, $limitBytes - $usedBytes);

        return [
            'allowed' => ($usedBytes + $incomingBytes) <= $limitBytes,
            'used_bytes' => $usedBytes,
            'limit_bytes' => $limitBytes,
            'limit_mb' => $limitMb,
            'remaining_bytes' => $remainingBytes,
            'incoming_bytes' => $incomingBytes,
        ];
    }

    /**
     * Format byte counts for human-readable notifications and emails.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2).' MB';
        }

        return number_format($bytes / (1024 * 1024 * 1024), 2).' GB';
    }
}
