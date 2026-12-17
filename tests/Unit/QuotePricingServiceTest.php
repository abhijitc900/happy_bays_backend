<?php

namespace Tests\Unit;

use App\Services\QuotePricingService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuotePricingServiceTest extends TestCase
{
    public function test_it_calculates_item_totals_percentage_discount_and_gst(): void
    {
        $result = (new QuotePricingService)->calculate([
            [
                'package_type' => 'base',
                'package_name' => 'Detailing',
                'unit_price' => 100,
                'quantity' => 2,
                'pricing_tier_price' => 20,
            ],
            [
                'package_type' => 'custom',
                'package_name' => 'Extra',
                'unit_price' => 10,
                'quantity' => 1,
            ],
        ], 'percentage', 10, 5);

        $this->assertSame('250.00', $result['subtotal']);
        $this->assertSame('25.00', $result['discount_amount']);
        $this->assertSame('11.25', $result['gst_amount']);
        $this->assertSame('236.25', $result['total']);
        $this->assertSame('240.00', $result['items'][0]['line_total']);
    }

    public function test_fixed_discount_cannot_exceed_subtotal(): void
    {
        $this->expectException(ValidationException::class);

        (new QuotePricingService)->calculate([
            [
                'package_type' => 'custom',
                'package_name' => 'Extra',
                'unit_price' => 10,
                'quantity' => 1,
            ],
        ], 'fixed', 10.01, 5);
    }

    public function test_item_total_cannot_exceed_database_decimal_precision(): void
    {
        $this->expectException(ValidationException::class);

        (new QuotePricingService)->calculate([
            [
                'package_type' => 'custom',
                'package_name' => 'Extra',
                'unit_price' => 99999999.99,
                'quantity' => 2,
            ],
        ], 'fixed', 0, 5);
    }
}
