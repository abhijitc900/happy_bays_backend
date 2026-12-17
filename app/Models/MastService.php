<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MastService extends Model
{
    protected $table = 'mast_service';
    protected $primaryKey = 'service_id';
    protected $with = ['default_brand'];

    public function default_brand()
    {
        return $this->hasOneThrough(
            MastInvoiceBrand::class,
            MastDefaultBrand::class,
            'service_id', // Foreign key on mast_default_brands
            'id',         // Local key on mast_brands
            'service_id',         // Local key on services
            'brand_id'    // Foreign key on mast_default_brands
        )->select('mast_invoice_brands.id', 'mast_invoice_brands.brand_name');
    }
}
