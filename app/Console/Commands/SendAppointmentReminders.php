<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send a reminder for active appointments starting within the next 24 hours (once per appointment).';

    public function handle(): int
    {
        $appointments = Appointment::with(['customer', 'provider.user', 'service', 'branch'])
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->whereBetween('starts_at', [now(), now()->addDay()])
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($appointments as $appointment) {
            $appointment->customer->notify(new AppointmentReminder($appointment));
            $appointment->update(['reminder_sent_at' => now()]);
        }

        $this->info("Sent {$appointments->count()} appointment reminder(s).");

        return self::SUCCESS;
    }
}
