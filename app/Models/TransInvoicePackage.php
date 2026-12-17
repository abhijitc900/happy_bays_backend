<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransInvoicePackage extends Model
{
    protected $table = 'trans_invoice_package';
    protected $primaryKey = 'invoice_details_id';
    protected $fillable = ['invoice_id','invoice_package_id','invoice_package_type','invoice_package_name','invoice_package_cost','invoice_package_qty','total','price_tier_status', 'pricing_tier_id', 'pricing_tier_name', 'pricing_tier_price'];

    public function pricingTier()
    {
        return $this->hasOne(PackagePricingTier::class, 'mast_package_id', 'invoice_package_id')
            ->whereColumn('pricing_tier_id', 'price_tier_status');
    }
}
