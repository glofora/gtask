<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function __construct(private readonly OtpService $otp)
    {
    }

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'We could not find an account with that email address.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account has been deactivated. Contact a workspace administrator.']);
        }

        try {
            $challenge = $this->otp->issue(
                email: $user->email,
                purpose: EmailOtp::PURPOSE_PASSWORD_RESET,
                user: $user,
            );
        } catch (Throwable $e) {
            Log::error('Failed to dispatch password reset OTP email', ['error' => $e->getMessage()]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Unable to send reset email right now. Please try again.']);
        }

        $request->session()->put('password_reset_token', $challenge->token);

        return redirect()->route('password.reset')->with('status', 'We sent a 6-digit password reset code to your email.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Your password reset session expired. Request a new code below.',
            ]);
        }

        $cooldownEnds = $challenge->created_at?->copy()->addSeconds(EmailOtp::RESEND_COOLDOWN_SECONDS);
        $cooldownRemaining = $cooldownEnds && $cooldownEnds->isFuture()
            ? (int) now()->diffInSeconds($cooldownEnds)
            : 0;

        return view('auth.reset-password', [
            'maskedEmail' => $this->otp->maskEmail($challenge->email),
            'expiresInMinutes' => EmailOtp::TTL_MINUTES,
            'cooldownRemaining' => $cooldownRemaining,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Your password reset session expired. Please request a new reset code.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($challenge->isExpired()) {
            return back()->withErrors(['code' => 'This reset code has expired. Please request a new code.']);
        }

        if ($challenge->hasExceededAttempts()) {
            return back()->withErrors(['code' => 'Too many incorrect attempts. Please request a new reset code.']);
        }

        if (! $this->otp->verify($challenge, $validated['code'])) {
            $remaining = max(0, EmailOtp::MAX_ATTEMPTS - $challenge->attempts);

            return back()->withErrors([
                'code' => $remaining > 0
                    ? "Invalid verification code. {$remaining} attempt(s) remaining."
                    : 'Too many incorrect attempts. Please request a new reset code.',
            ]);
        }

        $user = $challenge->user;
        if (! $user || ! $user->is_active) {
            $request->session()->forget('password_reset_token');

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is unavailable or deactivated.',
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'email_verified_at' => $user->email_verified_at ?: now(),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->forget('password_reset_token');

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in with your new password.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $challenge = $this->resolveChallenge($request);
        if (! $challenge) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Your password reset session expired. Please request a new code.',
            ]);
        }

        if (! $this->otp->canResend($challenge)) {
            return back()->withErrors([
                'code' => 'Please wait a few seconds before requesting another reset code.',
            ]);
        }

        try {
            $this->otp->resend($challenge);
        } catch (Throwable $e) {
            Log::error('Failed to resend password reset OTP email', ['error' => $e->getMessage()]);

            return back()->withErrors([
                'code' => 'Unable to resend reset email right now. Please try again.',
            ]);
        }

        return back()->with('status', 'A fresh 6-digit password reset code has been sent to your email.');
    }

    private function resolveChallenge(Request $request): ?EmailOtp
    {
        $token = $request->session()->get('password_reset_token');
        if (! $token) {
            return null;
        }

        return EmailOtp::with('user')
            ->where('token', $token)
            ->where('purpose', EmailOtp::PURPOSE_PASSWORD_RESET)
            ->whereNull('verified_at')
            ->first();
    }
}
