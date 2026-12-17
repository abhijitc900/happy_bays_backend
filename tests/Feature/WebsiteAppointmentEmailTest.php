<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Mail\WebsiteAppointmentConfirmation;
use App\Mail\WebsiteAppointmentNotification;
use App\Models\TransAppointmentRequest;
use App\Repositories\AppointmentRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class WebsiteAppointmentEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mast_service', function (Blueprint $table): void {
            $table->unsignedBigInteger('service_id')->primary();
            $table->string('service_name');
        });

        DB::table('mast_service')->insert([
            'service_id' => 1,
            'service_name' => 'Interior Detailing',
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('mast_service');

        parent::tearDown();
    }

    public function test_website_booking_sends_internal_and_customer_emails(): void
    {
        config([
            'app.name' => 'Happy Bays',
            'mail.from.address' => 'booking@detailingportal.ca',
            'mail.from.name' => 'Happy Bays Bookings',
        ]);
        Mail::fake();

        $appointmentRequest = new TransAppointmentRequest;
        $appointmentRequest->id = 42;

        $repository = Mockery::mock(AppointmentRepository::class);
        $repository->shouldReceive('store_appointment_request')
            ->once()
            ->andReturn($appointmentRequest);

        $response = (new AppointmentController($repository))->website_appointment_request(
            Request::create('/', 'POST', [
                'customer_name' => 'Taylor Example',
                'customer_phone' => '+14035550123',
                'customer_email' => 'taylor@example.com',
                'service_id' => 1,
                'appointment_date' => '2026-12-01',
                'base_packages' => [['name' => 'Complete Detail']],
                'vehicle_year' => '2020',
                'vehicle_make' => 'Rav 4',
                'vehicle_model' => 'Limited',
                'comment' => 'Please call before arrival.',
            ]),
        );

        $this->assertSame(200, $response->getStatusCode());

        Mail::assertSent(WebsiteAppointmentNotification::class, function (WebsiteAppointmentNotification $mail): bool {
            return collect($mail->to)->contains(
                fn (array $recipient): bool => $recipient['address'] === 'booking@detailingportal.ca',
            )
                && $mail->details['customerName'] === 'Taylor Example'
                && $mail->details['serviceName'] === 'Interior Detailing'
                && $mail->details['vehicleMake'] === 'Rav 4'
                && $mail->details['packages'] === ['Complete Detail']
                && $mail->envelope()->replyTo[0]->address === 'taylor@example.com';
        });

        Mail::assertSent(WebsiteAppointmentConfirmation::class, function (WebsiteAppointmentConfirmation $mail): bool {
            return collect($mail->to)->contains(
                fn (array $recipient): bool => $recipient['address'] === 'taylor@example.com',
            )
                && $mail->details['reference'] === 'REQ-42'
                && $mail->envelope()->replyTo[0]->address === 'booking@detailingportal.ca';
        });
    }
}
