<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $invitedEmail,
        public readonly string $invitedName,
        public readonly string $invitedRole,
        public readonly User $invitedBy,
        public readonly array $workspaceNames = [],
        public readonly ?string $acceptUrl = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You've been invited to gTask",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-invite',
        );
    }
}
