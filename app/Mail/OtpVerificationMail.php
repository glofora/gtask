<?php

namespace App\Mail;

use App\Models\EmailOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
        public readonly string $recipientName = 'there',
        public readonly int $ttlMinutes = EmailOtp::TTL_MINUTES,
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->purpose) {
            EmailOtp::PURPOSE_REGISTER => 'Verify your gTask account — OTP Code',
            EmailOtp::PURPOSE_PASSWORD_RESET => 'Reset your gTask password — OTP Code',
            default => 'Your gTask Sign-In Verification Code',
        };

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-verification',
        );
    }
}
