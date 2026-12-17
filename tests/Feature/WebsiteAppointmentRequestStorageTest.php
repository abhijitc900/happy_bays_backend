<?php

namespace Tests\Feature;

use App\Repositories\AppointmentRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebsiteAppointmentRequestStorageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('trans_invoice_customer_details', function (Blueprint $table): void {
            $table->id('customer_id');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->text('customer_notes')->nullable();
            $table->unsignedTinyInteger('highlight_comment')->default(0);
            $table->timestamps();
        });

        Schema::create('mast_service', function (Blueprint $table): void {
            $table->unsignedBigInteger('service_id')->primary();
            $table->string('service_name');
        });

        Schema::create('mast_default_brands', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('brand_id');
        });

        Schema::create('mast_invoice_brands', function (Blueprint $table): void {
            $table->id();
            $table->string('brand_name');
        });

        \Illuminate\Support\Facades\DB::table('mast_service')->insert([
            'service_id' => 1,
            'service_name' => 'Detailing',
        ]);

        Schema::create('trans_appointment', function (Blueprint $table): void {
            $table->id('appt_id');
            $table->unsignedBigInteger('appt_customer_id');
            $table->unsignedBigInteger('appt_service_id');
            $table->unsignedBigInteger('mast_invoice_brand_id')->nullable();
            $table->date('appointment_date');
            $table->time('appointment_drop_time')->nullable();
            $table->time('appointment_pickup_time')->nullable();
            $table->unsignedSmallInteger('appt_car_year')->nullable();
            $table->unsignedBigInteger('appt_make_id')->default(0);
            $table->unsignedBigInteger('appt_model_id')->default(0);
            $table->unsignedBigInteger('mast_price_tier_id')->nullable();
            $table->unsignedBigInteger('appt_emp_id')->nullable();
            $table->string('appointment_code');
            $table->longText('comment')->nullable();
            $table->text('customer_notes')->nullable();
            $table->unsignedTinyInteger('highlight_comment')->default(0);
            $table->unsignedTinyInteger('show_note')->default(0);
            $table->unsignedTinyInteger('appt_status')->default(1);
            $table->unsignedTinyInteger('approve_status')->default(0);
            $table->unsignedTinyInteger('is_send_message')->default(0);
            $table->string('source', 50)->default('API');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('trans_appointment_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->string('customer_name', 150);
            $table->string('customer_phone', 20);
            $table->string('customer_email', 150)->nullable();
            $table->unsignedBigInteger('service_id');
            $table->date('appointment_date')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('vehicle_make', 150)->nullable();
            $table->string('vehicle_model', 150)->nullable();
            $table->text('comment')->nullable();
            $table->unsignedTinyInteger('request_from')->default(1);
            $table->json('request_data');
            $table->unsignedTinyInteger('approve_status')->default(0);
            $table->timestamps();
        });

        Schema::create('mast_make', function (Blueprint $table): void {
            $table->id('make_id');
            $table->string('make_name');
            $table->unsignedTinyInteger('make_status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mast_model', function (Blueprint $table): void {
            $table->id('model_id');
            $table->unsignedBigInteger('model_make_id');
            $table->string('model_name');
            $table->unsignedTinyInteger('model_status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('mast_model');
        Schema::dropIfExists('mast_make');
        Schema::dropIfExists('trans_appointment');
        Schema::dropIfExists('trans_appointment_requests');
        Schema::dropIfExists('mast_default_brands');
        Schema::dropIfExists('mast_invoice_brands');
        Schema::dropIfExists('mast_service');
        Schema::dropIfExists('trans_invoice_customer_details');

        parent::tearDown();
    }

    public function test_website_request_is_saved_without_creating_customer_or_appointment(): void
    {
        $request = (new AppointmentRepository)->store_appointment_request([
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'service_id' => 1,
            'appointment_date' => now()->toDateString(),
            'vehicle_year' => '2020',
            'vehicle_make' => 'Rav 4',
            'vehicle_model' => 'Limited',
            'comment' => 'Please call before arrival.',
            'request_from' => 2,
            'ceramic_choice' => 'Add Ceramic Coating',
            'base_packages' => [['name' => 'Complete Detail', 'price' => 179]],
            'custom_form_field' => ['selection' => 'Premium'],
        ]);

        $this->assertDatabaseHas('trans_appointment_requests', [
            'id' => $request->id,
            'appointment_id' => null,
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'customer_email' => null,
            'service_id' => 1,
            'appointment_date' => now()->toDateString(),
            'vehicle_year' => 2020,
            'vehicle_make' => 'Rav 4',
            'vehicle_model' => 'Limited',
            'comment' => 'Please call before arrival.',
            'request_from' => 2,
        ]);
        $this->assertDatabaseCount('trans_invoice_customer_details', 0);
        $this->assertDatabaseCount('trans_appointment', 0);

        $requestData = $request->request_data;
        $this->assertSame('Taylor Example', $requestData['customer_name']);
        $this->assertSame('Please call before arrival.', $requestData['comment']);
        $this->assertSame('Add Ceramic Coating', $requestData['ceramic_choice']);
        $this->assertSame(
            [['name' => 'Complete Detail', 'price' => 179]],
            $requestData['base_packages'],
        );
        $this->assertSame(['selection' => 'Premium'], $requestData['custom_form_field']);
    }

    public function test_pending_website_requests_are_returned_in_paginated_results(): void
    {
        $repository = new AppointmentRepository();
        $pendingRequest = $repository->store_appointment_request([
            'customer_name' => 'Pending User',
            'customer_phone' => '+14035550123',
            'service_id' => 1,
        ]);
        $convertedRequest = $repository->store_appointment_request([
            'customer_name' => 'Converted User',
            'customer_phone' => '+14035550124',
            'service_id' => 1,
        ]);
        $convertedRequest->update(['appointment_id' => 10]);

        $results = $repository->getAllWebsiteAppointmentRequests(10);

        $this->assertSame(1, $results->total());
        $this->assertSame($pendingRequest->id, $results->items()[0]->id);
        $this->assertNotEmpty($results->items()[0]->created_ago);
    }

    public function test_website_request_details_can_be_fetched_by_id(): void
    {
        $repository = new AppointmentRepository();
        $request = $repository->store_appointment_request([
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'customer_email' => 'taylor@example.com',
            'service_id' => 1,
            'vehicle_make' => 'Rav 4',
            'base_packages' => [['name' => 'Complete Detail']],
        ]);

        $details = $repository->getWebsiteAppointmentRequestById($request->id);

        $this->assertSame($request->id, $details->id);
        $this->assertSame('Taylor Example', $details->customer_name);
        $this->assertSame('Rav 4', $details->vehicle_make);
        $this->assertSame([['name' => 'Complete Detail']], $details->request_data['base_packages']);
    }

    public function test_website_request_can_be_deleted(): void
    {
        $repository = new AppointmentRepository();
        $request = $repository->store_appointment_request([
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'service_id' => 1,
        ]);

        $repository->deleteWebsiteAppointmentRequest($request->id);

        $this->assertDatabaseMissing('trans_appointment_requests', ['id' => $request->id]);
    }

    public function test_creating_an_appointment_links_and_approves_its_website_request(): void
    {
        $repository = new AppointmentRepository();
        $request = $repository->store_appointment_request([
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'service_id' => 1,
        ]);

        $appointment = $repository->create([
            'appointment_request_id' => $request->id,
            'appt_service_id' => 1,
            'customer_name' => 'Taylor Example',
            'customer_phone' => '+14035550123',
            'customer_email' => null,
            'appointment_date' => now()->addDay()->format('d-m-Y'),
            'appointment_drop_time' => '09:00',
            'appointment_pickup_time' => null,
            'appt_car_year' => null,
            'appt_make_id' => 0,
            'appt_model_id' => 0,
            'mast_price_tier_id' => null,
            'appt_status' => 1,
            'comment' => null,
            'highlight_comment' => 0,
            'show_note' => 0,
        ]);

        $request->refresh();

        $this->assertSame($appointment->appt_id, $request->appointment_id);
        $this->assertSame(1, $request->approve_status);
    }
}
