<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransAppointmentPackage extends Model
{
    protected $table = 'trans_appointment_package';
    protected $primaryKey = 'appt_package_id';
    protected $fillable = [
        'appointment_id', 'package_id', 'pck_type', 'pck_name', 'pck_cost', 'price_tier_status', 'pricing_tier_id', 'pricing_tier_name', 'pricing_tier_price'
    ];
}
