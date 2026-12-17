<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransInvoice extends Model
{
    protected $table = 'trans_invoice';
    protected $primaryKey = 'invoice_id';
    protected $fillable = ['appt_id','service_id','customer_id','invoice_date','car_color','car_plate_no','invoice_tier_type','invoice_code','comment','discount_id','discount_pecentage','discount_amount','gst_percent','gst_amount','gross_total','last_modified_by_user_id','last_modified_date_time','is_paid'];

    public function service()
    {
        return $this->belongsTo(MastService::class, 'service_id', 'service_id');
    }

    public function customer()
    {
        return $this->belongsTo(TransCustomer::class, 'customer_id', 'customer_id');
    }

    public function appointment()
    {
        return $this->belongsTo(TransAppointment::class, 'appt_id', 'appt_id');
    }

    public function invoice_packages()
    {
        return $this->hasMany(TransInvoicePackage::class, 'invoice_id', 'invoice_id');
    }

    public function base_packages()
    {
        return $this->hasMany(TransInvoicePackage::class, 'invoice_id', 'invoice_id')->where('invoice_package_type', 'Base');
    }

    public function addon_packages()
    {
        return $this->hasMany(TransInvoicePackage::class, 'invoice_id', 'invoice_id')->where('invoice_package_type', 'Addon');
    }

    public function custom_packages()
    {
        return $this->hasMany(TransInvoicePackage::class, 'invoice_id', 'invoice_id')->where('invoice_package_type', 'Custom');
    }
    
    public function upgrade_packages()
    {
        return $this->hasMany(TransInvoicePackage::class, 'invoice_id', 'invoice_id')->where('price_tier_status', 1)->where('pricing_tier_price','>', 0);
    }
}
