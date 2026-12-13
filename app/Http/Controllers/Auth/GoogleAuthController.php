<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use App\Services\UserProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly UserProvisioningService $provisioning)
    {
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google Sign-In is not configured. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in your .env file.',
            ]);
        }

        $redirectUrl = $this->resolveLocalRedirectUrl($request);
        $response = $this->googleDriver($request, $redirectUrl)->redirect();

        if ($this->supportsLocalHandoff($request)) {
            $state = $request->session()->get('state');
            if (is_string($state) && $state !== '') {
                Cache::put(
                    'oauth_local_state:'.$state,
                    $redirectUrl ?: $this->fallbackRedirectUrl($request),
                    now()->addMinutes(5)
                );
            }
        }

        return $response;
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in was cancelled or denied.',
            ]);
        }

        try {
            $googleUser = $this->resolveGoogleUser($request);
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth state mismatch', [
                'host' => $request->getHost(),
                'has_session_state' => $request->session()->has('state'),
                'has_query_state' => $request->filled('state'),
            ]);

            return redirect()->route('login')->withErrors([
                'google' => 'Your Google sign-in session expired or cookies were blocked across browsers. Please try signing in again directly in your browser.',
            ]);
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('login')->withErrors([
                'google' => 'Unable to authenticate with Google right now. Please try again.',
            ]);
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $googleId = (string) $googleUser->getId();

        if ($email === '' || $googleId === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Google did not provide a valid email address for this account.',
            ]);
        }

        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : ($googleUser->user ?? []);
        if (array_key_exists('email_verified', $raw) && $raw['email_verified'] === false) {
            return redirect()->route('login')->withErrors([
                'google' => 'Please verify your email address with Google before signing in.',
            ]);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            if (! $user->is_active) {
                return redirect()->route('login')->withErrors([
                    'google' => 'Your account has been deactivated. Contact a workspace administrator.',
                ]);
            }

            $user->forceFill([
                'google_id' => $user->google_id ?: $googleId,
                'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?: now(),
                'last_login_at' => now(),
            ])->save();
        } else {
            $invitation = Invitation::where('email', $email)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->first();

            if (! $invitation && ! config('gtask.allow_registration', true) && User::count() > 0) {
                return redirect()->route('login')->withErrors([
                    'google' => 'New account registration is invite-only. Ask a workspace admin to invite '.$email.'.',
                ]);
            }

            $workspaceIds = $invitation
                ? Workspace::whereIn('id', $invitation->workspace_ids ?? [])->pluck('id')->all()
                : [];

            $user = $this->provisioning->createUser([
                'name' => $invitation?->name ?: ($googleUser->getName() ?: Str::before($email, '@')),
                'email' => $email,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'role' => $invitation?->role,
                'job_title' => $invitation?->job_title ?: 'Workspace Member',
                'auth_provider' => 'google',
                'email_verified_at' => now(),
                'last_login_at' => now(),
                'workspace_ids' => $workspaceIds,
            ]);

            if ($invitation) {
                $invitation->forceFill(['accepted_at' => now()])->save();
            }
        }

        Auth::login($user, true);
        $request->session()->forget(['preview_user_id', 'pending_invite_token']);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function resolveGoogleUser(Request $request)
    {
        $redirectUrl = $this->resolveLocalRedirectUrl($request);

        try {
            return $this->googleDriver($request, $redirectUrl)->user();
        } catch (InvalidStateException $e) {
            $requestState = (string) $request->input('state', '');
            if ($this->supportsLocalHandoff($request) && $requestState !== '') {
                $cachedRedirect = Cache::pull('oauth_local_state:'.$requestState);
                if (is_string($cachedRedirect) && $cachedRedirect !== '') {
                    return $this->googleDriver($request, $cachedRedirect)->stateless()->user();
                }
            }

            throw $e;
        }
    }

    private function googleDriver(Request $request, ?string $redirectUrl = null)
    {
        $driver = Socialite::driver('google');

        if ($redirectUrl && method_exists($driver, 'redirectUrl')) {
            $driver->redirectUrl($redirectUrl);
        }

        return $driver;
    }

    private function resolveLocalRedirectUrl(Request $request): ?string
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $reqHost = $request->getHost();

        if (in_array($reqHost, ['localhost', '127.0.0.1'], true) && $appHost !== $reqHost) {
            return $this->fallbackRedirectUrl($request);
        }

        return null;
    }

    private function fallbackRedirectUrl(Request $request): string
    {
        return $request->getSchemeAndHttpHost().'/auth/google/callback';
    }

    private function supportsLocalHandoff(Request $request): bool
    {
        return app()->isLocal() && in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
    }
}
