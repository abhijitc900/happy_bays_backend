<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AppointmentTimeAvailable implements ValidationRule
{
    public function __construct(
        private string $date,
        private int $serviceId,
        private ?int $excludeApptId = null
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = DB::table('trans_appointment')
            ->whereNull('deleted_at')
            ->whereDate('appointment_date', Carbon::createFromFormat('d-m-Y', $this->date)->format('Y-m-d'))
            ->where('appt_service_id', $this->serviceId)
            ->where('appointment_drop_time', $value . ':00')
            ->when($this->excludeApptId, fn($q) => $q->where('appt_id', '!=', $this->excludeApptId))
            ->exists();

        if ($exists) {
            $fail('This drop time is already booked for the selected service and date.');
        }
    }
}
