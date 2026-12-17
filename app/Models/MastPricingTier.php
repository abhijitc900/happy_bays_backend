<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MastPricingTier extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'tier_name', 'baseline_price', 'is_baseline', 'status', 'sort_order'
    ];
}
