<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransAppointmentMessage extends Model
{
    protected $fillable = [
        'appointment_id', 'customer_name', 'customer_phone', 'customer_email', 'brand_id', 'brand_name', 'channel', 'message', 'status', 'scheduled_at', 'sent_at', 'message_type', 'provider_response', 'provider_message_id', 'sent_by'
    ];
}
