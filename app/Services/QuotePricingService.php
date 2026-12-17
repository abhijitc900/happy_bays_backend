<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class QuotePricingService
{
    private const MAX_DECIMAL_CENTS = 9_999_999_999;

    public function calculate(array $items, string $discountType, float $discountValue, float $gstPercent): array
    {
        $subtotalCents = 0;
        $pricedItems = [];

        foreach ($items as $index => $item) {
            $unitPriceCents = $this->toCents($item['unit_price']);
            $tierPriceCents = $this->toCents($item['pricing_tier_price'] ?? 0);
            $quantity = (int) $item['quantity'];
            $lineTotalCents = ($unitPriceCents + $tierPriceCents) * $quantity;

            if ($lineTotalCents > self::MAX_DECIMAL_CENTS) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => 'The item total is above the supported maximum.',
                ]);
            }

            $subtotalCents += $lineTotalCents;

            if ($subtotalCents > self::MAX_DECIMAL_CENTS) {
                throw ValidationException::withMessages([
                    'items' => 'The quote subtotal is above the supported maximum.',
                ]);
            }

            $pricedItems[] = [
                'package_id' => $item['package_id'] ?? null,
                'package_type' => $item['package_type'],
                'package_name' => $item['package_name'],
                'unit_price' => $this->fromCents($unitPriceCents),
                'quantity' => $quantity,
                'pricing_tier_id' => $item['pricing_tier_id'] ?? null,
                'pricing_tier_name' => $item['pricing_tier_name'] ?? null,
                'pricing_tier_price' => $this->fromCents($tierPriceCents),
                'line_total' => $this->fromCents($lineTotalCents),
            ];
        }

        if ($discountType === 'percentage' && $discountValue > 100) {
            throw ValidationException::withMessages([
                'discount_value' => 'A percentage discount cannot exceed 100.',
            ]);
        }

        $discountCents = $discountType === 'percentage'
            ? (int) round($subtotalCents * $discountValue / 100)
            : $this->toCents($discountValue);

        if ($discountCents > $subtotalCents) {
            throw ValidationException::withMessages([
                'discount_value' => 'The discount cannot exceed the quote subtotal.',
            ]);
        }

        $taxableCents = $subtotalCents - $discountCents;
        $gstCents = (int) round($taxableCents * $gstPercent / 100);
        $totalCents = $taxableCents + $gstCents;

        if ($totalCents > self::MAX_DECIMAL_CENTS) {
            throw ValidationException::withMessages([
                'gst_percent' => 'The quote total is above the supported maximum.',
            ]);
        }

        return [
            'items' => $pricedItems,
            'subtotal' => $this->fromCents($subtotalCents),
            'discount_amount' => $this->fromCents($discountCents),
            'gst_amount' => $this->fromCents($gstCents),
            'total' => $this->fromCents($totalCents),
        ];
    }

    private function toCents(float|int|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
