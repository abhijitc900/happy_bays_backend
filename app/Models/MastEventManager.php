<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MastEventManager extends Model
{
    protected $table = 'manage_events';
    protected $fillable = [
        'month_letters',
        'month',
        'year',
        'date',
        'no_of_events',
        'note',
        'day',
        'service_id',
        'status'
    ];

    public function serviceType()
    {
        return $this->belongsTo(MastService::class, 'mast_service_id', 'service_id')->select('service_id', 'service_name');
    }
}
