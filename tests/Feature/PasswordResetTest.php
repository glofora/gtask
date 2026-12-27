<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Models\EmailOtp;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_reset_otp_and_resets_password(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $user = User::where('role', User::ROLE_MEMBER)->firstOrFail();

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Forgot your password?');

        $this->post('/forgot-password', [
            'email' => $user->email,
        ])->assertRedirect('/reset-password');

        $resetCode = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$resetCode, $user) {
            $resetCode = $mail->code;

            return $mail->hasTo($user->email) && $mail->purpose === EmailOtp::PURPOSE_PASSWORD_RESET;
        });

        $this->assertNotNull($resetCode);

        // Wrong OTP fails and does not change password
        $this->post('/reset-password', [
            'code' => '000000',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        // Valid OTP updates password and redirects to login
        $this->post('/reset-password', [
            'code' => $resetCode,
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertRedirect('/login')
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));

        // User can now log in with new password (+ login OTP)
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'NewSecret123!',
        ])->assertRedirect('/verify-otp');
    }

    public function test_forgot_password_rejects_unknown_or_deactivated_accounts(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $this->post('/forgot-password', [
            'email' => 'missing@gtask.test',
        ])->assertSessionHasErrors('email');

        $deactivated = User::where('role', User::ROLE_VIEWER)->firstOrFail();
        $deactivated->update(['is_active' => false]);

        $this->post('/forgot-password', [
            'email' => $deactivated->email,
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_forgot_password_resend_obeys_cooldown_and_issues_fresh_code(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $user = User::where('role', User::ROLE_MANAGER)->firstOrFail();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/reset-password');

        // Immediate resend blocked by 30s cooldown
        $this->post('/forgot-password/resend')
            ->assertSessionHasErrors('code');

        $otp = EmailOtp::where('email', $user->email)
            ->where('purpose', EmailOtp::PURPOSE_PASSWORD_RESET)
            ->firstOrFail();

        $otp->forceFill(['created_at' => now()->subSeconds(45)])->save();

        $this->post('/forgot-password/resend')
            ->assertSessionHas('status');

        $freshCode = null;
        Mail::assertSent(OtpVerificationMail::class, 2);
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$freshCode) {
            $freshCode = $mail->code;

            return true;
        });

        $this->post('/reset-password', [
            'code' => $freshCode,
            'password' => 'RecoveredPass123!',
            'password_confirmation' => 'RecoveredPass123!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('RecoveredPass123!', $user->fresh()->password));
    }
}
