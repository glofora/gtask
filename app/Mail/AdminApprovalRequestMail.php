<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminApprovalRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $adminUser,
        public readonly string $approveUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "gTask Admin Approval Required — {$this->adminUser->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-approval-request',
        );
    }
}
