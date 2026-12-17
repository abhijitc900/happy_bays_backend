<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmation;
use App\Mail\ContactInquiryReceived;
use App\Mail\WorkOrder;
use Tests\TestCase;

class BusinessMailHeadersTest extends TestCase
{
    public function test_internal_and_customer_emails_use_the_correct_subjects_and_reply_to(): void
    {
        config([
            'app.name' => 'Happy Bays',
            'mail.from.address' => 'booking@detailingportal.ca',
            'mail.from.name' => 'Happy Bays Bookings',
        ]);

        $inquiry = new ContactInquiryReceived(
            full_name: 'Taylor Example',
            email: 'taylor@example.com',
            phone: null,
            service: null,
            inquiryMessage: 'Please contact me.',
        );
        $inquiryEnvelope = $inquiry->envelope();

        $this->assertSame('New Website Inquiry - Happy Bays', $inquiryEnvelope->subject);
        $this->assertSame('Happy Bays', $inquiryEnvelope->from->name);
        $this->assertSame('taylor@example.com', $inquiryEnvelope->replyTo[0]->address);

        $confirmation = new BookingConfirmation(
            'Taylor Example',
            'taylor@example.com',
            'Appointment details',
            '',
            'Appointment Confirmation',
        );
        $confirmationEnvelope = $confirmation->envelope();

        $this->assertSame('Appointment Confirmation - Happy Bays', $confirmationEnvelope->subject);
        $this->assertSame('booking@detailingportal.ca', $confirmationEnvelope->replyTo[0]->address);

        $workOrder = new WorkOrder('Taylor Example', 'Detailing', '', '123', 'https://example.test');
        $workOrder->build();

        $this->assertSame('Work Order Review and Signature Required - Happy Bays', $workOrder->subject);
        $this->assertSame('booking@detailingportal.ca', $workOrder->replyTo[0]['address']);
    }
}
