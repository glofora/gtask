<?php

namespace App\Http\Controllers;

use App\Models\UploadLimitRequest;
use App\Models\User;
use App\Services\BoardStateService;
use App\Services\GovernanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GovernanceController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly GovernanceService $governance,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'governance' => $this->governance->buildPayload(),
        ]);
    }

    public function approveAccount(Request $request, User $user): JsonResponse
    {
        $user->forceFill([
            'is_approved' => true,
            'is_active' => true,
            'approved_at' => $user->approved_at ?: now(),
        ])->save();

        return $this->respondWithState($request, "{$user->name} has been approved.");
    }

    public function rejectAccount(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()?->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own active operator account.',
            ], 422);
        }

        $user->forceFill([
            'is_approved' => false,
            'is_active' => false,
        ])->save();

        return $this->respondWithState($request, "{$user->name} has been deactivated.");
    }

    public function approveLimitRequest(Request $request, UploadLimitRequest $limitRequest): JsonResponse
    {
        $validated = $request->validate([
            'approved_limit_mb' => ['nullable', 'integer', 'min:1', 'max:102400'],
        ]);

        $newLimitMb = (int) ($validated['approved_limit_mb'] ?? $limitRequest->requested_limit_mb);

        $limitRequest->user?->forceFill([
            'daily_upload_limit_mb' => $newLimitMb,
        ])->save();

        $limitRequest->forceFill([
            'status' => UploadLimitRequest::STATUS_APPROVED,
            'approved_limit_mb' => $newLimitMb,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ])->save();

        return $this->respondWithState($request, "Daily upload limit updated to {$newLimitMb} MB/day.");
    }

    public function rejectLimitRequest(Request $request, UploadLimitRequest $limitRequest): JsonResponse
    {
        $limitRequest->forceFill([
            'status' => UploadLimitRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ])->save();

        return $this->respondWithState($request, 'Limit extension request rejected.');
    }

    public function updateClientLimit(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'daily_upload_limit_mb' => ['nullable', 'integer', 'min:1', 'max:102400'],
        ]);

        $limitMb = $validated['daily_upload_limit_mb'] ?? null;

        $user->forceFill([
            'daily_upload_limit_mb' => $limitMb !== null ? (int) $limitMb : null,
        ])->save();

        // Resolve any pending requests for this user if limit was raised
        if ($limitMb !== null) {
            UploadLimitRequest::where('user_id', $user->id)
                ->where('status', UploadLimitRequest::STATUS_PENDING)
                ->where('requested_limit_mb', '<=', (int) $limitMb)
                ->update([
                    'status' => UploadLimitRequest::STATUS_APPROVED,
                    'approved_limit_mb' => (int) $limitMb,
                    'reviewed_by' => $request->user()?->id,
                    'reviewed_at' => now(),
                ]);
        }

        $label = $limitMb !== null ? "{$limitMb} MB/day" : 'default limit';

        return $this->respondWithState($request, "Updated {$user->name}'s daily upload limit to {$label}.");
    }

    private function respondWithState(Request $request, string $message): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        return response()->json([
            'message' => $message,
            'state' => $this->state->buildBootstrap($actor, $request->user()),
        ]);
    }
}
