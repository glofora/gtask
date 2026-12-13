<?php

namespace App\Http\Controllers;

use App\Mail\UploadLimitExtensionRequestMail;
use App\Models\UploadLimitRequest;
use App\Services\BoardStateService;
use App\Services\UploadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class UploadLimitRequestController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly UploadQuotaService $quota,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $currentLimitMb = $this->quota->limitMbFor($actor);

        $validated = $request->validate([
            'requested_limit_mb' => ['nullable', 'integer', 'min:'.($currentLimitMb + 50), 'max:10240'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $recipient = trim((string) (config('gtask.request_email') ?: config('gtask.approval_email')));
        if ($recipient === '') {
            return response()->json([
                'message' => 'Limit extension email is not configured. Please contact your server administrator.',
            ], 422);
        }

        $cooldownKey = 'upload_limit_request_cooldown:'.$actor->id;
        if (Cache::has($cooldownKey)) {
            return response()->json([
                'message' => 'An extension request was already sent recently. Please wait a few minutes before sending another.',
            ], 429);
        }

        $requestedLimitMb = (int) ($validated['requested_limit_mb'] ?? ($currentLimitMb + 100));
        $usedBytes = $this->quota->usedTodayBytesFor($actor);
        $reason = filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null;

        $limitRequest = UploadLimitRequest::create([
            'user_id' => $actor->id,
            'current_limit_mb' => $currentLimitMb,
            'requested_limit_mb' => $requestedLimitMb,
            'used_bytes_at_request' => $usedBytes,
            'reason' => $reason,
            'status' => UploadLimitRequest::STATUS_PENDING,
        ]);

        $approveUrl = url()->temporarySignedRoute(
            'approvals.upload-limit.approve',
            now()->addDays(7),
            [
                'user' => $actor->id,
                'limitMb' => $requestedLimitMb,
                'request' => $limitRequest->id,
            ],
        );

        try {
            Mail::to($recipient)->send(new UploadLimitExtensionRequestMail(
                requester: $actor,
                usedTodayFormatted: $this->quota->formatBytes($usedBytes),
                currentLimitMb: $currentLimitMb,
                requestedLimitMb: $requestedLimitMb,
                reason: $reason,
                approveUrl: $approveUrl,
            ));
        } catch (Throwable $e) {
            Log::error('Failed to send upload limit extension request email', [
                'user_id' => $actor->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to send limit extension request email right now. Please try again later.',
            ], 500);
        }

        Cache::put($cooldownKey, true, now()->addMinutes(10));

        return response()->json([
            'message' => 'Your upload limit extension request has been sent to the administrator.',
        ]);
    }
}
