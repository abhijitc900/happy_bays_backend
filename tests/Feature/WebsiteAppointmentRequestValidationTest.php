<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Repositories\AppointmentRepository;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WebsiteAppointmentRequestValidationTest extends TestCase
{
    private function controller(): AppointmentController
    {
        return new AppointmentController(new AppointmentRepository());
    }

    private function validatePayload(array $payload)
    {
        $request = Request::create('/', 'POST', $payload);
        app(ConvertEmptyStringsToNull::class)->handle($request, fn (Request $request) => $request);

        return $this->controller()->website_appointment_request($request);
    }

    public function test_it_accepts_the_website_appointment_payload(): void
    {
        $this->assertNull($this->validatePayload([
            'customer_name' => 'Test User',
            'customer_phone' => '412547141524',
            'customer_email' => 'developerweb280@gmail.com',
            'name' => 'Test User',
            'phone' => '412547141524',
            'email' => 'developerweb280@gmail.com',
            'service' => 'Car Detailing',
            'service_name' => 'Car Detailing',
            'package' => [
                'name' => 'Fresh & Go',
                'price' => 179,
                'package_name' => 'Fresh & Go',
                'package_price' => 179,
            ],
            'package_name' => 'Fresh & Go',
            'package_price' => 179,
            'packages' => [[
                'name' => 'Fresh & Go',
                'price' => 179,
                'package_name' => 'Fresh & Go',
                'package_price' => 179,
            ]],
            'appointment_packages' => [[
                'name' => 'Fresh & Go',
                'price' => 179,
                'package_name' => 'Fresh & Go',
                'package_price' => 179,
            ]],
            'extras' => ['Carpet & Upholstery Shampooing'],
            'ceramic_choice' => 'Add Ceramic Coating to My Selected Service',
            'coating' => [
                'name' => 'Help Me Choose the Right Coating',
                'price' => null,
                'coating_name' => 'Help Me Choose the Right Coating',
                'coating_price' => null,
            ],
            'coating_name' => 'Help Me Choose the Right Coating',
            'coating_price' => null,
            'vehicle_year' => '2026',
            'vehicle_make' => 'Toyata',
            'vehicle_model' => 'Acura',
            'make' => 'Toyata',
            'model' => 'Acura',
            'preferred_date' => '',
            'appointment_date' => '',
            'comments' => '',
            'comment' => '',
        ]));
    }

    public function test_it_rejects_an_invalid_website_appointment_phone(): void
    {
        try {
            $this->validatePayload([
                'customer_name' => 'Test User',
                'customer_phone' => 'not-a-phone',
                'service' => 'Car Detailing',
            ]);

            $this->fail('Invalid phone number should fail validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('customer_phone', $exception->errors());
        }
    }
}
