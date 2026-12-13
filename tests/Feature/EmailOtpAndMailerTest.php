<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Mail\TeamInviteMail;
use App\Models\EmailOtp;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Glofora\GSend\GSendTransport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpAndMailerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gsend_mail_driver_is_registered_and_configured(): void
    {
        config([
            'mail.mailers.gsend.api_key' => 'gsend_test_key',
            'mail.mailers.gsend.endpoint' => 'https://gsend.glofora.com/api/v1/send-mail',
            'mail.mailers.gsend.from_name' => 'gTask',
        ]);

        $mailer = Mail::mailer('gsend');
        $this->assertInstanceOf(GSendTransport::class, $mailer->getSymfonyTransport());
    }

    public function test_password_login_requires_otp_verification(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/verify-otp');

        $this->assertGuest();

        $otpCode = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode, $admin) {
            $otpCode = $mail->code;

            return $mail->hasTo($admin->email) && $mail->purpose === EmailOtp::PURPOSE_LOGIN;
        });

        // Wrong code fails
        $this->post('/verify-otp', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // Correct code logs user in
        $this->post('/verify-otp', ['code' => $otpCode])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_expired_otp_is_rejected_and_resend_after_cooldown_issues_new_code(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $this->post('/login', [
            'email' => $member->email,
            'password' => 'password',
        ])->assertRedirect('/verify-otp');

        $otp = EmailOtp::where('email', $member->email)->firstOrFail();

        // Resend immediately hits cooldown
        $this->post('/verify-otp/resend')->assertSessionHasErrors('code');

        // Simulate expired OTP beyond cooldown
        $otp->forceFill([
            'created_at' => now()->subSeconds(45),
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->post('/verify-otp', ['code' => '123456'])
            ->assertSessionHasErrors('code');

        // Resend now succeeds with a fresh valid code
        $this->post('/verify-otp/resend')->assertSessionHas('status');

        $newCode = null;
        Mail::assertSent(OtpVerificationMail::class, 2);
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$newCode) {
            $newCode = $mail->code;

            return true;
        });

        $this->post('/verify-otp', ['code' => $newCode])->assertRedirect('/');
        $this->assertAuthenticatedAs($member);
    }

    public function test_inviting_team_member_sends_invite_email(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'Invited User',
            'email' => 'invited@glofora.com',
            'handle' => 'invited_user',
            'role' => User::ROLE_MEMBER,
            'workspace_ids' => [1],
        ])->assertCreated();

        Mail::assertSent(TeamInviteMail::class, function (TeamInviteMail $mail) {
            return $mail->hasTo('invited@glofora.com');
        });
    }
}
