<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransAppointmentReview extends Model
{
    protected $fillable = [
        'appointment_id', 'customer_id', 'rating', 'review', 'status'
    ];
}
