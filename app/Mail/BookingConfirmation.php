<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $email;
    public $body;
    public $logo;
    public $subject;

    public function __construct($name, $email, $body, $logo, $subject) {
        $this->name = $name;
        $this->email = $email;
        $this->body = $body;
        $this->logo = $logo;
        $this->subject = $subject;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject.' - '.config('app.name'),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking_confirmation');
    }
}
