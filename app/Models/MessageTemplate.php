<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $table = 'message_template_settings';
    protected $fillable = ['auto_booking_confirmation', 'auto_ready_for_pickup', 'booking_confirmation_text', 'ready_for_pickup_text', 'reminder_text', 'review_request_text'];
}
