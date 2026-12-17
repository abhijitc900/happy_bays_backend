<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactInquiryReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $full_name,
        public string $email,
        public ?string $phone,
        public ?string $service,
        public string $inquiryMessage,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), 'Happy Bays'),
            subject: 'New Website Inquiry - Happy Bays',
            replyTo: [new Address($this->email, $this->full_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-inquiry',
            with: [
                'brandName' => 'Happy Bays',
                'brandSubtitle' => 'CAR WASH & DETAIL CENTRE',
            ],
        );
    }
}
