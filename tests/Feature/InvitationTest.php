<?php

namespace Tests\Feature;

use App\Mail\TeamInviteMail;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteGoogleUser;
use Mockery;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_resend_and_accept_invitation_with_password(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $uv = Workspace::where('code', 'UV')->firstOrFail();
        $gl = Workspace::where('code', 'GL')->firstOrFail();

        $res = $this->actingAs($admin)->postJson('/api/invitations', [
            'name' => 'Maya Chen',
            'email' => 'maya@glofora.com',
            'job_title' => 'Product Manager',
            'role' => User::ROLE_MANAGER,
            'workspace_ids' => [$uv->id, $gl->id],
        ])->assertCreated();

        $invitation = Invitation::where('email', 'maya@glofora.com')->firstOrFail();

        Mail::assertSent(TeamInviteMail::class, function (TeamInviteMail $mail) use ($invitation) {
            return $mail->hasTo('maya@glofora.com')
                && str_contains((string) $mail->acceptUrl, $invitation->token);
        });

        // Resend extends expiry and sends another email
        $this->actingAs($admin)
            ->postJson("/api/invitations/{$invitation->id}/resend")
            ->assertOk();
        Mail::assertSent(TeamInviteMail::class, 2);

        // Log out admin so guest can accept invitation
        $this->post('/logout');

        $this->get("/invitations/{$invitation->token}")
            ->assertOk()
            ->assertSee('maya@glofora.com')
            ->assertSee('Accept with Google');

        $this->post("/invitations/{$invitation->token}", [
            'name' => 'Maya Chen',
            'password' => 'MayaSecret123!',
            'password_confirmation' => 'MayaSecret123!',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $maya = User::where('email', 'maya@glofora.com')->firstOrFail();
        $this->assertSame(User::ROLE_MANAGER, $maya->role);
        $this->assertTrue(Hash::check('MayaSecret123!', $maya->password));
        $this->assertNotNull($maya->email_verified_at);
        $this->assertSame([$uv->id, $gl->id], $maya->workspaces()->orderBy('workspaces.id')->pluck('workspaces.id')->all());
        $this->assertNotNull($invitation->fresh()->accepted_at);

        // Cannot reuse accepted invitation
        $this->post('/logout');
        $this->get("/invitations/{$invitation->token}")
            ->assertOk()
            ->assertSee('already been accepted');
    }

    public function test_invited_user_can_accept_via_google_even_when_registration_is_invite_only(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);
        config(['gtask.allow_registration' => false]);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $op = Workspace::where('code', 'OP')->firstOrFail();

        $this->actingAs($admin)->postJson('/api/invitations', [
            'name' => 'External Reviewer',
            'email' => 'reviewer@gmail.com',
            'role' => User::ROLE_VIEWER,
            'workspace_ids' => [$op->id],
        ])->assertCreated();

        $invitation = Invitation::where('email', 'reviewer@gmail.com')->firstOrFail();

        $this->post('/logout');

        $googleUser = Mockery::mock(SocialiteGoogleUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-invited-99');
        $googleUser->shouldReceive('getEmail')->andReturn('reviewer@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('External Reviewer');
        $googleUser->shouldReceive('getAvatar')->andReturn(null);
        $googleUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::where('email', 'reviewer@gmail.com')->firstOrFail();
        $this->assertSame(User::ROLE_VIEWER, $user->role);
        $this->assertSame([$op->id], $user->workspaces()->pluck('workspaces.id')->all());
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_rbac_restricts_invitations_and_allows_revoking(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $manager = User::where('role', User::ROLE_MANAGER)->firstOrFail();
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();

        // Member cannot invite
        $this->actingAs($member)->postJson('/api/invitations', [
            'name' => 'Blocked',
            'email' => 'blocked@gtask.test',
            'role' => User::ROLE_MEMBER,
        ])->assertForbidden();

        // Manager cannot invite an Admin
        $this->actingAs($manager)->postJson('/api/invitations', [
            'name' => 'Admin Attempt',
            'email' => 'admin2@gtask.test',
            'role' => User::ROLE_ADMIN,
        ])->assertForbidden();

        // Manager can invite a Member and revoke it
        $res = $this->actingAs($manager)->postJson('/api/invitations', [
            'name' => 'Temp Invite',
            'email' => 'temp@gtask.test',
            'role' => User::ROLE_MEMBER,
        ])->assertCreated();

        $invId = $res->json('created_invitation_id');

        $this->actingAs($manager)
            ->deleteJson("/api/invitations/{$invId}")
            ->assertOk();

        $this->assertDatabaseMissing('invitations', ['id' => $invId]);
    }
}
