<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminUserCredentials extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $email, public string $password) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Account Credentials');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-user-credentials');
    }
}
