<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransAppointmentFeedback extends Model
{
    protected $table = 'trans_appointment_feedback_messages';
    protected $fillable = [
        'appointment_id', 'brand_id', 'sent_by', 'sent_to', 'status', 'message', 'is_sent', 'twilio_message_sid', 'direction'
    ];

    public function sender()
    {
        return $this->belongsTo(AdminUser::class, 'sent_by', 'emp_id');
    }
}
