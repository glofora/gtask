<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use App\Services\UserProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class OtpController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly UserProvisioningService $provisioning,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session expired. Please sign in or sign up again.',
            ]);
        }

        $cooldownEnds = $challenge->created_at?->copy()->addSeconds(EmailOtp::RESEND_COOLDOWN_SECONDS);
        $cooldownRemaining = $cooldownEnds && $cooldownEnds->isFuture()
            ? (int) now()->diffInSeconds($cooldownEnds)
            : 0;

        return view('auth.verify-otp', [
            'maskedEmail' => $this->otp->maskEmail($challenge->email),
            'purpose' => $challenge->purpose,
            'expiresInMinutes' => EmailOtp::TTL_MINUTES,
            'cooldownRemaining' => $cooldownRemaining,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session expired. Please sign in or sign up again.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if ($challenge->isExpired()) {
            return back()->withErrors(['code' => 'This verification code has expired. Please request a new code.']);
        }

        if ($challenge->hasExceededAttempts()) {
            return back()->withErrors(['code' => 'Too many incorrect attempts. Please request a new verification code.']);
        }

        if (! $this->otp->verify($challenge, $validated['code'])) {
            $remaining = max(0, EmailOtp::MAX_ATTEMPTS - $challenge->attempts);

            return back()->withErrors([
                'code' => $remaining > 0
                    ? "Invalid verification code. {$remaining} attempt(s) remaining."
                    : 'Too many incorrect attempts. Please request a new verification code.',
            ]);
        }

        if ($challenge->purpose === EmailOtp::PURPOSE_REGISTER) {
            $existing = User::where('email', $challenge->email)->first();
            if ($existing) {
                $user = $existing;
            } else {
                $payload = $challenge->payload ?? [];
                $user = $this->provisioning->createUser([
                    'name' => $payload['name'] ?? 'gTask User',
                    'email' => $challenge->email,
                    'password' => Crypt::decryptString($payload['password_encrypted']),
                    'auth_provider' => 'email',
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ]);
            }

            $challenge->forceFill(['payload' => null, 'user_id' => $user->id])->save();
        } else {
            $user = $challenge->user;
            if (! $user || ! $user->is_active) {
                $request->session()->forget('otp_challenge_token');

                return redirect()->route('login')->withErrors([
                    'email' => 'Your account is unavailable or deactivated.',
                ]);
            }

            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?: now(),
                'last_login_at' => now(),
            ])->save();
        }

        Auth::login($user, $challenge->remember);
        $request->session()->forget(['otp_challenge_token', 'preview_user_id']);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session expired. Please sign in or sign up again.',
            ]);
        }

        if (! $this->otp->canResend($challenge)) {
            return back()->withErrors([
                'code' => 'Please wait a few seconds before requesting another verification code.',
            ]);
        }

        try {
            $this->otp->resend($challenge);
        } catch (Throwable $e) {
            Log::error('Failed to resend OTP email', ['error' => $e->getMessage()]);

            return back()->withErrors([
                'code' => 'Unable to resend verification email right now. Please try again.',
            ]);
        }

        return back()->with('status', 'A fresh 6-digit verification code has been sent to your email.');
    }

    private function resolveChallenge(Request $request): ?EmailOtp
    {
        $token = $request->session()->get('otp_challenge_token');
        if (! $token) {
            return null;
        }

        return EmailOtp::with('user')
            ->where('token', $token)
            ->whereNull('verified_at')
            ->first();
    }
}
