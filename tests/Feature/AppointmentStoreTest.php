<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;

class AppointmentStoreTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed required master data
        DB::table('mast_service')->insert([
            ['service_id' => 1, 'service_name' => 'Service A', 'created_at' => now(), 'updated_at' => now()],
            ['service_id' => 2, 'service_name' => 'Service B', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_invoice_brands')->insert([
            ['id' => 1, 'brand_name' => 'Brand A', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_pricing_tiers')->insert([
            ['id' => 1, 'tier_name' => 'Standard', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_make')->insert([
            ['make_id' => 1, 'make_name' => 'Toyota', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_model')->insert([
            ['model_id' => 1, 'make_id' => 1, 'model_name' => 'Camry', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_appointment_statuses')->insert([
            ['id' => 1, 'name' => 'Pending', 'color_code' => '#000', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('mast_packages')->insert([
            ['id' => 1, 'package_name' => 'Base Wash', 'package_price' => 50, 'price_tier_status' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'package_name' => 'Wax Addon', 'package_price' => 20, 'price_tier_status' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->user = AdminUser::factory()->create();
    }

    private function appointmentPayload(int $serviceId): array
    {
        return [
            'appt_service_id'         => $serviceId,
            'mast_invoice_brand_id'   => 1,
            'customer_name'           => 'John Doe',
            'customer_phone'          => '0123456789',
            'customer_email'          => 'john@example.com',
            'appt_car_year'           => 2020,
            'appt_make_id'            => 1,
            'appt_model_id'           => 1,
            'mast_price_tier_id'      => 1,
            'appointment_date'        => now()->addDay()->format('d-m-Y'),
            'appointment_drop_time'   => '09:00',
            'appointment_pickup_time' => '17:00',
            'appt_status'             => 1,
            'comment'                 => null,
            'base_packages'           => [['mast_package_id' => 1]],
            'addon_packages'          => [['mast_package_id' => 2]],
            'custom_packages'         => [['package_name' => 'Extra Polish', 'package_price' => 30.00]],
        ];
    }

    public function test_can_store_multiple_services_on_same_date(): void
    {
        $date = now()->addDay()->format('d-m-Y');

        // Store appointment for Service A
        $responseA = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(1));

        $responseA->assertStatus(200);

        // Store appointment for Service B on the same date
        $responseB = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(2));

        $responseB->assertStatus(200);

        // Both appointments exist on the same date with different services
        $this->assertDatabaseCount('trans_appointment', 2);

        $this->assertDatabaseHas('trans_appointment', [
            'appt_service_id'  => 1,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
        ]);

        $this->assertDatabaseHas('trans_appointment', [
            'appt_service_id'  => 2,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
        ]);
    }

    public function test_same_service_can_have_multiple_appointments_on_same_date(): void
    {
        // First appointment — Service A
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(1))
            ->assertStatus(200);

        // Second appointment — same Service A, different customer phone
        $payload = $this->appointmentPayload(1);
        $payload['customer_phone'] = '0987654321';

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $payload)
            ->assertStatus(200);

        $this->assertDatabaseCount('trans_appointment', 2);

        $this->assertEquals(
            2,
            DB::table('trans_appointment')
                ->where('appt_service_id', 1)
                ->whereDate('appointment_date', now()->addDay()->format('Y-m-d'))
                ->count()
        );
    }

    public function test_create_reuses_customer_when_name_differs_only_by_case(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(1))
            ->assertStatus(200);

        $payload = $this->appointmentPayload(2);
        $payload['customer_name'] = 'JOHN DOE';

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $payload)
            ->assertStatus(200);

        $this->assertDatabaseCount('trans_invoice_customer_details', 1);
        $this->assertSame(
            DB::table('trans_appointment')->orderBy('appt_id')->value('appt_customer_id'),
            DB::table('trans_appointment')->orderByDesc('appt_id')->value('appt_customer_id')
        );
    }

    public function test_create_does_not_match_customer_with_same_phone_and_different_name(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(1))
            ->assertStatus(200);

        $payload = $this->appointmentPayload(2);
        $payload['customer_name'] = 'Jane Doe';

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $payload)
            ->assertStatus(200);

        $this->assertDatabaseCount('trans_invoice_customer_details', 2);
        $this->assertNotSame(
            DB::table('trans_appointment')->orderBy('appt_id')->value('appt_customer_id'),
            DB::table('trans_appointment')->orderByDesc('appt_id')->value('appt_customer_id')
        );
    }

    public function test_update_reuses_customer_when_name_differs_only_by_case(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/appointments', $this->appointmentPayload(1))
            ->assertStatus(200);

        $appointmentId = DB::table('trans_appointment')->value('appt_id');
        $payload = $this->appointmentPayload(2);
        $payload['customer_name'] = 'JOHN DOE';

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/appointments/{$appointmentId}", $payload)
            ->assertStatus(200);

        $this->assertDatabaseCount('trans_invoice_customer_details', 1);
        $this->assertSame(
            DB::table('trans_invoice_customer_details')->value('customer_id'),
            DB::table('trans_appointment')->where('appt_id', $appointmentId)->value('appt_customer_id')
        );
    }
}
