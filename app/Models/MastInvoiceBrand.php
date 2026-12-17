<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MastInvoiceBrand extends Model
{
    protected $fillable = [
        'brand_name',
        'status'
    ];

    public function brandDetails()
    {
        return $this->hasOne(MastInvoiceBrandDetails::class, 'mast_invoice_brand_id');
    }
}
