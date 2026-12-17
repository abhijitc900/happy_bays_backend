<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MastInvoiceBrandDetails extends Model
{
    protected $fillable = ['mast_invoice_brand_id', 'company_name', 'subtitle', 'company_logo', 'company_phone', 'company_email', 'website', 'header_message', 'footer_message', 'business_address', 'gst_reg_no', 'quote_footer_message'];

    public function invoiceBrand()
    {
        return $this->belongsTo(MastInvoiceBrand::class, 'mast_invoice_brand_id');
    }
}
