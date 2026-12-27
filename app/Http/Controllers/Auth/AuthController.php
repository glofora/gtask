<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otp)
    {
    }

    public function showLogin(): View
    {
        return view('auth.login', [
            'googleConfigured' => $this->isGoogleConfigured(),
            'allowRegistration' => (bool) config('gtask.allow_registration', true),
            'demoMode' => (bool) config('gtask.demo_mode', false),
        ]);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (! config('gtask.allow_registration', true)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Self-service registration is disabled. Ask an administrator to invite your email.',
            ]);
        }

        return view('auth.register', [
            'googleConfigured' => $this->isGoogleConfigured(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account has been deactivated. Contact a workspace administrator.']);
        }

        return $this->beginOtpChallenge($request, $user, $request->boolean('remember'));
    }

    public function register(Request $request): RedirectResponse
    {
        if (! config('gtask.allow_registration', true)) {
            abort(403, 'Registration is disabled.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        try {
            $challenge = $this->otp->issue(
                email: $validated['email'],
                purpose: EmailOtp::PURPOSE_REGISTER,
                payload: [
                    'name' => trim($validated['name']),
                    'password_encrypted' => Crypt::encryptString($validated['password']),
                ],
                remember: true,
            );
        } catch (Throwable $e) {
            Log::error('Failed to dispatch registration OTP email', ['error' => $e->getMessage()]);

            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => 'Unable to send verification email right now. Check mailer configuration and try again.']);
        }

        $request->session()->put('otp_challenge_token', $challenge->token);

        return redirect()->route('otp.show')->with('status', 'We sent a 6-digit verification code to your email.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function beginOtpChallenge(Request $request, User $user, bool $remember): RedirectResponse
    {
        try {
            $challenge = $this->otp->issue(
                email: $user->email,
                purpose: EmailOtp::PURPOSE_LOGIN,
                user: $user,
                remember: $remember,
            );
        } catch (Throwable $e) {
            Log::error('Failed to dispatch login OTP email', ['error' => $e->getMessage()]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Unable to send OTP verification email right now. Check mailer configuration and try again.']);
        }

        $request->session()->put('otp_challenge_token', $challenge->token);

        return redirect()->route('otp.show')->with('status', 'We sent a 6-digit verification code to your email.');
    }

    private function isGoogleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
