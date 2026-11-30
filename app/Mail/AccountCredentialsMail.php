<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $userName,
        public readonly string $userEmail,
        public readonly string $userPhone,
        public readonly string $plainPassword,
        public readonly string $roleLabel,
        public readonly string $loginUrl,
        public readonly string $supportEmail
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Riskon Insurance – Your Account Credentials',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-credentials',
            text: 'emails.account-credentials-text',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
