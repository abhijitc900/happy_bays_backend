<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AppointmentServiceAvailable implements ValidationRule
{
    public function __construct(
        private string $date,
        private int $serviceId,
        private ?int $excludeApptId = null
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = DB::table('manage_events')
            ->whereDate('date', Carbon::createFromFormat('d-m-Y', $this->date)->format('Y-m-d'))
            ->where('service_id', $this->serviceId)
            ->where('no_of_events', '>', 0)
            ->exists();
        if(!$exists){
            $fail('No appointment limit has been configured for the selected service on this date.');
        }
    }
}
