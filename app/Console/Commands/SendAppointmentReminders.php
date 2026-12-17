<?php

namespace App\Console\Commands;

use App\Models\TransAppointment;
use App\Repositories\AppointmentRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send SMS and email reminders for tomorrow\'s appointments';

    public function handle(AppointmentRepository $appointmentRepository): int
    {
        $runId = (string) Str::uuid();
        $startedAt = microtime(true);
        $targetDate = today()->addDay()->toDateString();

        Log::channel('appointment_reminders')->info('Appointment reminder cron started.', [
            'run_id' => $runId,
            'target_date' => $targetDate,
        ]);

        $template = \App\Models\MessageTemplate::query()->firstOrFail();
        if(!empty($template) && $template->auto_booking_confirmation==0){
            Log::channel('appointment_reminders')->info('Appointment reminder cron skipped because auto_booking_confirmation is disabled.', [
                'run_id' => $runId,
                'target_date' => $targetDate,
            ]);
            return self::SUCCESS;

        }

        try {
            $appointments = TransAppointment::query()
                ->whereDate('appointment_date', $targetDate)
                ->where('approve_status', 1)
                ->where('is_send_message', 1)
                ->where('appt_status', '!=', 3)
                ->whereDoesntHave('reminders', fn ($query) => $query->where('status', 1))
                ->get(['appt_id']);
        } catch (\Throwable $exception) {
            report($exception);
            Log::channel('appointment_reminders')->error('Appointment reminder cron could not load appointments.', [
                'run_id' => $runId,
                'target_date' => $targetDate,
                'exception' => $exception->getMessage(),
            ]);

            return self::FAILURE;
        }

        Log::channel('appointment_reminders')->info('Appointment reminder cron found appointments to process.', [
            'run_id' => $runId,
            'appointment_count' => $appointments->count(),
        ]);

        if ($appointments->isEmpty()) {
            $this->info('No appointments require reminders.');
            Log::channel('appointment_reminders')->info('Appointment reminder cron completed with no appointments.', [
                'run_id' => $runId,
                'target_date' => $targetDate,
                'duration_seconds' => round(microtime(true) - $startedAt, 3),
            ]);

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        foreach ($appointments as $appointment) {
            try {
                $results = $appointmentRepository->sendScheduledReminder($appointment->appt_id);
            } catch (\Throwable $exception) {
                report($exception);
                $this->error("Could not send reminder for appointment {$appointment->appt_id}; see the application log.");
                Log::channel('appointment_reminders')->error('Appointment reminder failed.', [
                    'run_id' => $runId,
                    'appointment_id' => $appointment->appt_id,
                    'exception' => $exception->getMessage(),
                ]);
                $failed++;

                continue;
            }

            $attempted = array_filter($results, fn ($result) => $result !== null);
            $channelFailures = array_filter($attempted, fn ($result) => $result === false);

            if ($channelFailures || ! $attempted) {
                $failed++;
                $this->error("Reminder delivery was incomplete for appointment {$appointment->appt_id}.");
                Log::channel('appointment_reminders')->warning('Appointment reminder delivery was incomplete.', [
                    'run_id' => $runId,
                    'appointment_id' => $appointment->appt_id,
                    'channel_results' => $results,
                ]);

                continue;
            }

            $channels = implode(' and ', array_keys($attempted));
            $this->info("Sent {$channels} reminder for appointment {$appointment->appt_id}.");
            Log::channel('appointment_reminders')->info('Appointment reminder sent.', [
                'run_id' => $runId,
                'appointment_id' => $appointment->appt_id,
                'channel_results' => $results,
            ]);
            $sent++;
        }

        $this->info("Processed {$sent} appointment(s); {$failed} could not be processed.");
        $context = [
            'run_id' => $runId,
            'target_date' => $targetDate,
            'appointment_count' => $appointments->count(),
            'sent_count' => $sent,
            'failed_count' => $failed,
            'duration_seconds' => round(microtime(true) - $startedAt, 3),
        ];
        Log::channel('appointment_reminders')->log(
            $failed === 0 ? 'info' : 'warning',
            'Appointment reminder cron completed.',
            $context
        );

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
