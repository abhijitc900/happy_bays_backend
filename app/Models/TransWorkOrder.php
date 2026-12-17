<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransWorkOrder extends Model
{
    protected $fillable = [
        'work_order_id', 'appointment_id', 'customer_name', 'customer_phone', 'customer_email', 'form_data', 'status', 'signed_at'
    ];
}
