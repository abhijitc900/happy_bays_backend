<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransAppointmentRequest extends Model
{
    protected $table = 'trans_appointment_requests';

    protected $fillable = [
        'appointment_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'service_id',
        'appointment_date',
        'vehicle_year',
        'vehicle_make',
        'vehicle_model',
        'comment',
        'request_from',
        'request_data',
        'approve_status'
    ];

    protected $appends = ['request_from_name'];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date:Y-m-d',
            'vehicle_year' => 'integer',
            'request_from' => 'integer',
            'request_data' => 'array',
            'approve_status' => 'integer',
        ];
    }

    protected function requestFromName(): Attribute
    {
        return Attribute::get(fn () => match ((int) $this->request_from) {
            2 => 'Calgary Car Detailing',
            3 => 'PPF',
            default => 'Happy Bays',
        });
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(TransAppointment::class, 'appointment_id', 'appt_id');
    }

    public function service()
    {
        return $this->belongsTo(MastService::class, 'service_id', 'service_id');
    }
}
