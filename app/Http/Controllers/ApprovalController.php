<?php

namespace App\Http\Controllers;

use App\Models\UploadLimitRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function approveAdmin(Request $request, User $user): View
    {
        $alreadyApproved = (bool) $user->is_approved;

        if (! $alreadyApproved) {
            $user->forceFill([
                'is_approved' => true,
                'approved_at' => now(),
            ])->save();
        }

        return view('auth.approval-result', [
            'title' => $alreadyApproved ? 'Admin Account Already Approved' : 'Admin Account Approved',
            'badge' => 'Admin Approval',
            'message' => $alreadyApproved
                ? "{$user->name} ({$user->email}) is already approved and can access the dashboard."
                : "{$user->name} ({$user->email}) has been approved and can now use the gTask dashboard.",
        ]);
    }

    public function approveUploadLimit(Request $request, User $user, int $limitMb): View
    {
        if ($limitMb < 100 || $limitMb > 10240) {
            abort(422, 'Invalid upload limit requested.');
        }

        $user->forceFill([
            'daily_upload_limit_mb' => $limitMb,
        ])->save();

        $requestId = $request->integer('request');
        if ($requestId > 0) {
            UploadLimitRequest::where('id', $requestId)
                ->where('user_id', $user->id)
                ->where('status', UploadLimitRequest::STATUS_PENDING)
                ->update([
                    'status' => UploadLimitRequest::STATUS_APPROVED,
                    'approved_limit_mb' => $limitMb,
                    'reviewed_at' => now(),
                ]);
        } else {
            UploadLimitRequest::where('user_id', $user->id)
                ->where('status', UploadLimitRequest::STATUS_PENDING)
                ->where('requested_limit_mb', '<=', $limitMb)
                ->update([
                    'status' => UploadLimitRequest::STATUS_APPROVED,
                    'approved_limit_mb' => $limitMb,
                    'reviewed_at' => now(),
                ]);
        }

        return view('auth.approval-result', [
            'title' => 'Daily Upload Limit Extended',
            'badge' => 'Upload Quota Updated',
            'message' => "{$user->name} ({$user->email}) now has a daily upload limit of {$limitMb} MB/day.",
        ]);
    }
}
