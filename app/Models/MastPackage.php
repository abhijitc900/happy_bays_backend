<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MastPackage extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'mast_service_id','mast_package_type_id','mast_package_group_id','mast_color_id','package_name','package_price','price_tier_status','status','sort_order'
    ];

    public function serviceType()
    {
        return $this->belongsTo(MastService::class, 'mast_service_id', 'service_id')->select('service_id', 'service_name');
    }

    public function packageType()
    {
        return $this->belongsTo(MastPackageType::class, 'mast_package_type_id')->select('id', 'name');
    }

    public function color()
    {
        return $this->belongsTo(MastColors::class, 'mast_color_id')->select('id', 'color_name', 'color_code');
    }

    public function packageGroup()
    {
        return $this->belongsTo(MastPackageGroup::class, 'mast_package_group_id')->select('id', 'group_name');
    }

    public function packagePricingTiers()
    {
        return $this->hasMany(PackagePricingTier::class, 'mast_package_id');
    }
}
