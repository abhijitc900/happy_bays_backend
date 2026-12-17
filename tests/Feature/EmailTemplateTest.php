<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryReceived;
use App\Mail\WebsiteAppointmentConfirmation;
use App\Mail\WebsiteAppointmentNotification;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    public function test_contact_and_appointment_emails_render_their_details(): void
    {
        config(['app.name' => 'Happy Bays']);

        $contactHtml = (new ContactInquiryReceived(
            full_name: 'Taylor Example',
            email: 'taylor@example.com',
            phone: '+14035550123',
            service: 'Interior Detailing',
            inquiryMessage: 'Please call before arrival.',
        ))->render();

        $this->assertStringContainsString('New Website Inquiry', $contactHtml);
        $this->assertStringContainsString('CAR WASH &amp; DETAIL CENTRE', $contactHtml);
        $this->assertStringContainsString('Please call before arrival.', $contactHtml);

        $details = [
            'reference' => 'REQ-20261127-01',
            'customerName' => 'Taylor Example',
            'customerEmail' => 'taylor@example.com',
            'customerPhone' => '+14035550123',
            'serviceName' => 'Interior Detailing',
            'appointmentDate' => 'December 1, 2026',
            'packages' => ['Complete Detail'],
            'vehicleYear' => '2020',
            'vehicleMake' => 'Rav 4',
            'vehicleModel' => 'Limited',
            'comments' => 'Please call before arrival.',
        ];

        $internalHtml = (new WebsiteAppointmentNotification($details))->render();
        $customerHtml = (new WebsiteAppointmentConfirmation($details))->render();

        $this->assertStringContainsString('New booking request', $internalHtml);
        $this->assertStringContainsString('Rav 4', $internalHtml);
        $this->assertStringContainsString('REQ-20261127-01', $internalHtml);
        $this->assertStringContainsString('Request received', $customerHtml);
        $this->assertStringContainsString('your appointment is not confirmed', $customerHtml);
        $this->assertStringContainsString('Complete Detail', $customerHtml);
    }
}
