<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\QuoteController;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuoteNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_number_uses_the_highest_existing_quote_number(): void
    {
        DB::table('trans_quotes')->insert([
            $this->quoteRow('Q-1001'),
            $this->quoteRow('Q-1005'),
        ]);

        $this->actingAs(new AdminUser(['user_type' => 'A']));

        $response = app(QuoteController::class)->nextNumber();

        $this->assertSame('Q-1006', $response->getData(true)['data']['quote_number']);
    }

    private function quoteRow(string $quoteNumber): array
    {
        return [
            'quote_number' => $quoteNumber,
            'quote_date' => '2026-12-01',
            'customer_name' => 'Test Customer',
            'customer_phone' => '555-0100',
            'service_id' => 1,
            'service_name' => 'Test Service',
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
