<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WebsiteAppointmentNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $details) {}

    public function envelope(): Envelope
    {
        $replyTo = filled($this->details['customerEmail'] ?? null)
            ? [new Address($this->details['customerEmail'], $this->details['customerName'])]
            : [];

        return new Envelope(
            subject: 'Online Appointment Request - '.config('app.name'),
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.website-appointment-notification');
    }
}
