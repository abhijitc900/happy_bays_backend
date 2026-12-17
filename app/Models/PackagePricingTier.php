<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackagePricingTier extends Model
{
    protected $fillable = [
        'mast_package_id', 'mast_pricing_tier_id', 'pricing_tier_price'
    ];

    public function price_tier()
    {
        return $this->belongsTo(MastPricingTier::class,'mast_pricing_tier_id');
    }
}
