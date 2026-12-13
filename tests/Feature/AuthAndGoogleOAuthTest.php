<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteGoogleUser;
use Mockery;
use Tests\TestCase;

class AuthAndGoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(array $overrides = []): void
    {
        $googleUser = Mockery::mock(SocialiteGoogleUser::class);
        $googleUser->shouldReceive('getId')->andReturn($overrides['id'] ?? 'google-uid-12345');
        $googleUser->shouldReceive('getEmail')->andReturn($overrides['email'] ?? 'newuser@example.com');
        $googleUser->shouldReceive('getName')->andReturn($overrides['name'] ?? 'Sarah Connor');
        $googleUser->shouldReceive('getAvatar')->andReturn($overrides['avatar'] ?? 'https://lh3.googleusercontent.com/a/avatar.jpg');
        $googleUser->shouldReceive('getRaw')->andReturn($overrides['raw'] ?? ['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_unauthenticated_api_request_returns_401(): void
    {
        $this->getJson('/api/bootstrap')->assertUnauthorized();
    }

    public function test_email_registration_requires_otp_before_creating_user(): void
    {
        Mail::fake();
        config(['gtask.allow_registration' => true]);

        $response = $this->post('/register', [
            'name' => 'First Admin',
            'email' => 'founder@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect('/verify-otp');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'founder@example.com']);

        $capturedCode = null;
        Mail::assertSent(OtpVerificationMail::class, function ($mail) use (&$capturedCode) {
            $capturedCode = $mail->code;

            return $mail->hasTo('founder@example.com') && $mail->purpose === 'register';
        });

        $this->assertNotNull($capturedCode);

        $this->post('/verify-otp', ['code' => $capturedCode])
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::where('email', 'founder@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertSame('email', $user->auth_provider);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->workspaces()->exists());
    }

    public function test_google_signup_creates_member_and_starter_workspace_when_users_already_exist(): void
    {
        $this->seed(DemoDataSeeder::class);
        config(['gtask.allow_registration' => true]);

        $this->mockGoogleUser([
            'id' => 'google-998877',
            'email' => 'sarah.connor@gmail.com',
            'name' => 'Sarah Connor',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::where('email', 'sarah.connor@gmail.com')->firstOrFail();
        $this->assertSame('google-998877', $user->google_id);
        $this->assertSame('google', $user->auth_provider);
        $this->assertSame(User::ROLE_MEMBER, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('SC', $user->initials);
        $this->assertSame(1, $user->workspaces()->count());
    }

    public function test_google_signin_links_existing_invited_user_and_preserves_workspaces(): void
    {
        $this->seed(DemoDataSeeder::class);
        $anoop = User::where('handle', 'anoopk')->firstOrFail();

        $this->mockGoogleUser([
            'id' => 'google-anoop-1',
            'email' => $anoop->email,
            'name' => $anoop->name,
        ]);

        $this->get('/auth/google/callback')->assertRedirect('/');
        $this->assertAuthenticatedAs($anoop);

        $anoop->refresh();
        $this->assertSame('google-anoop-1', $anoop->google_id);
        $this->assertSame(User::ROLE_MANAGER, $anoop->role);
        $this->assertSame(3, $anoop->workspaces()->count());
    }

    public function test_google_callback_rejects_unverified_email(): void
    {
        $this->mockGoogleUser([
            'raw' => ['email_verified' => false],
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_redirect_warns_gracefully_when_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
    }

    public function test_non_admin_cannot_switch_session_in_production_mode(): void
    {
        $this->seed(DemoDataSeeder::class);
        config(['gtask.demo_mode' => false]);

        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($member)
            ->postJson('/api/session/switch-user', ['user_id' => $admin->id])
            ->assertForbidden();
    }

    public function test_deactivated_user_is_blocked_from_login_and_api(): void
    {
        $this->seed(DemoDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();

        // Admin deactivates member
        $this->actingAs($admin)
            ->patchJson("/api/users/{$member->id}/status")
            ->assertOk();

        $this->assertFalse($member->fresh()->is_active);

        // Deactivated member cannot hit API
        $this->actingAs($member->fresh())
            ->getJson('/api/bootstrap')
            ->assertForbidden();

        // Deactivated member cannot log in via Google either
        $this->mockGoogleUser([
            'id' => 'google-deactivated',
            'email' => $member->email,
            'name' => $member->name,
        ]);

        $this->actingAs($admin); // clear? Wait, logout first
        $this->post('/logout');

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_local_oauth_handoff_recovers_when_embedded_browser_switches_to_system_browser(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->app['env'] = 'local';

        $googleUser = Mockery::mock(SocialiteGoogleUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-handoff-1');
        $googleUser->shouldReceive('getEmail')->andReturn('handoff@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('Handoff User');
        $googleUser->shouldReceive('getAvatar')->andReturn(null);
        $googleUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        Cache::put('oauth_local_state:handoff-state-xyz', 'http://localhost:8000/auth/google/callback', now()->addMinutes(5));

        $this->get('/auth/google/callback?state=handoff-state-xyz&code=authcode')
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'handoff@gmail.com', 'auth_provider' => 'google']);
    }

    public function test_google_signup_stores_long_avatar_url_in_text_column(): void
    {
        $this->seed(DemoDataSeeder::class);
        config(['gtask.allow_registration' => true]);

        $longAvatarUrl = 'https://lh3.googleusercontent.com/a/'.str_repeat('AbCdEf123456', 35).'=s96-c';
        $this->assertGreaterThan(255, strlen($longAvatarUrl));
        $this->assertSame('text', Schema::getColumnType('users', 'avatar_url'));

        $this->mockGoogleUser([
            'id' => 'google-long-avatar',
            'email' => 'longavatar@gmail.com',
            'name' => 'Long Avatar',
            'avatar' => $longAvatarUrl,
        ]);

        $this->get('/auth/google/callback')->assertRedirect('/');

        $user = User::where('email', 'longavatar@gmail.com')->firstOrFail();
        $this->assertSame($longAvatarUrl, $user->avatar_url);
    }
}
