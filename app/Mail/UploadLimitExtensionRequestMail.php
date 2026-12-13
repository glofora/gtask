<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UploadLimitExtensionRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $requester,
        public readonly string $usedTodayFormatted,
        public readonly int $currentLimitMb,
        public readonly int $requestedLimitMb,
        public readonly ?string $reason,
        public readonly string $approveUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "gTask Upload Limit Extension Request — {$this->requester->name} ({$this->requestedLimitMb} MB/day)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.upload-limit-extension-request',
        );
    }
}
