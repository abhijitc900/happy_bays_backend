<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransQuoteItem extends Model
{
    protected $table = 'trans_quote_items';

    protected $fillable = [
        'package_id',
        'package_type',
        'package_name',
        'unit_price',
        'quantity',
        'pricing_tier_id',
        'pricing_tier_name',
        'pricing_tier_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'pricing_tier_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(TransQuote::class, 'quote_id');
    }
}
