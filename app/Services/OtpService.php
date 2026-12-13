<?php

namespace App\Services;

use App\Mail\OtpVerificationMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OtpService
{
    public function issue(
        string $email,
        string $purpose,
        ?User $user = null,
        array $payload = [],
        bool $remember = false
    ): EmailOtp {
        $normalizedEmail = Str::lower(trim($email));

        EmailOtp::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        $code = $this->generateCode();

        $otp = EmailOtp::create([
            'token' => Str::random(48),
            'email' => $normalizedEmail,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'payload' => $payload ?: null,
            'user_id' => $user?->id,
            'remember' => $remember,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(EmailOtp::TTL_MINUTES),
        ]);

        $recipientName = $user?->name ?? ($payload['name'] ?? 'there');
        $this->dispatchMail($normalizedEmail, $code, $purpose, $recipientName);

        return $otp;
    }

    public function resend(EmailOtp $otp): EmailOtp
    {
        $code = $this->generateCode();

        $otp->forceFill([
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(EmailOtp::TTL_MINUTES),
            'created_at' => now(),
        ])->save();

        $recipientName = $otp->user?->name ?? ($otp->payload['name'] ?? 'there');
        $this->dispatchMail($otp->email, $code, $otp->purpose, $recipientName);

        return $otp;
    }

    public function canResend(EmailOtp $otp): bool
    {
        return $otp->created_at === null
            || $otp->created_at->lte(now()->subSeconds(EmailOtp::RESEND_COOLDOWN_SECONDS));
    }

    public function verify(EmailOtp $otp, string $code): bool
    {
        if ($otp->verified_at !== null || $otp->isExpired() || $otp->hasExceededAttempts()) {
            return false;
        }

        $otp->increment('attempts');

        if (! Hash::check(trim($code), $otp->code_hash)) {
            return false;
        }

        $otp->forceFill(['verified_at' => now()])->save();

        return true;
    }

    public function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if (strlen($local) <= 2) {
            $maskedLocal = substr($local, 0, 1).'*';
        } else {
            $maskedLocal = substr($local, 0, 2).str_repeat('*', max(2, strlen($local) - 2));
        }

        return $maskedLocal.'@'.$domain;
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function dispatchMail(string $email, string $code, string $purpose, string $recipientName): void
    {
        Mail::to($email)->send(new OtpVerificationMail(
            code: $code,
            purpose: $purpose,
            recipientName: $recipientName,
        ));

        if (app()->isLocal() && empty(config('mail.mailers.gsend.api_key'))) {
            Log::info("[gTask Local OTP] {$email} ({$purpose}): {$code}");
        }
    }
}
