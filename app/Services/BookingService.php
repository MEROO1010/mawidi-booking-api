<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Create an appointment, serialising concurrent bookings for the same
     * provider with a row lock so two customers can never take the same slot.
     */
    public function book(User $customer, int $providerId, int $serviceId, CarbonInterface $startsAt, ?string $notes = null): Appointment
    {
        return DB::transaction(function () use ($customer, $providerId, $serviceId, $startsAt, $notes) {
            $provider = Provider::query()->lockForUpdate()->findOrFail($providerId);
            $service = Service::query()->findOrFail($serviceId);
            $start = Carbon::instance($startsAt->copy());
            $end = $start->copy()->addMinutes($service->duration_minutes);

            $this->assertBookable($provider, $service, $start, $end);

            return Appointment::create([
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'service_id' => $service->id,
                'branch_id' => $provider->branch_id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => Appointment::STATUS_CONFIRMED,
                'notes' => $notes,
            ]);
        });
    }

    public function reschedule(Appointment $appointment, CarbonInterface $newStart): Appointment
    {
        return DB::transaction(function () use ($appointment, $newStart) {
            $provider = Provider::query()->lockForUpdate()->findOrFail($appointment->provider_id);
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $service = $locked->service;
            $start = Carbon::instance($newStart->copy());
            $end = $start->copy()->addMinutes($service->duration_minutes);

            $this->assertBookable($provider, $service, $start, $end, ignoreAppointmentId: $locked->id);

            $locked->update([
                'starts_at' => $start,
                'ends_at' => $end,
                'reminder_sent_at' => null,
            ]);

            return $locked->refresh();
        });
    }

    public function cancel(Appointment $appointment, ?string $reason = null): Appointment
    {
        $appointment->update([
            'status' => Appointment::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        return $appointment->refresh();
    }

    /**
     * @throws ValidationException when the time is not bookable at all
     * @throws BookingConflictException when another active appointment overlaps (HTTP 409)
     */
    private function assertBookable(Provider $provider, Service $service, Carbon $start, Carbon $end, ?int $ignoreAppointmentId = null): void
    {
        if (! $provider->is_active || ! $service->is_active) {
            throw ValidationException::withMessages([
                'provider_id' => ['مقدم الخدمة أو الخدمة غير متاح حالياً.'],
            ]);
        }

        if (! $provider->services()->whereKey($service->id)->exists()) {
            throw ValidationException::withMessages([
                'service_id' => ['مقدم الخدمة لا يقدم هذه الخدمة.'],
            ]);
        }

        if ($start->lte(now())) {
            throw ValidationException::withMessages([
                'starts_at' => ['لا يمكن الحجز في وقت مضى.'],
            ]);
        }

        $workingHour = $provider->workingHours()->where('weekday', $start->dayOfWeek)->first();

        if (! $workingHour) {
            throw ValidationException::withMessages([
                'starts_at' => ['مقدم الخدمة لا يعمل في هذا اليوم.'],
            ]);
        }

        $dayStart = $start->copy()->startOfDay()->setTimeFromTimeString($workingHour->start_time);
        $dayEnd = $start->copy()->startOfDay()->setTimeFromTimeString($workingHour->end_time);

        if ($start->lt($dayStart) || $end->gt($dayEnd)) {
            throw ValidationException::withMessages([
                'starts_at' => ['الوقت المطلوب خارج ساعات دوام مقدم الخدمة.'],
            ]);
        }

        if ($workingHour->break_start && $workingHour->break_end) {
            $breakStart = $start->copy()->startOfDay()->setTimeFromTimeString($workingHour->break_start);
            $breakEnd = $start->copy()->startOfDay()->setTimeFromTimeString($workingHour->break_end);

            if ($start->lt($breakEnd) && $end->gt($breakStart)) {
                throw ValidationException::withMessages([
                    'starts_at' => ['الوقت المطلوب يتعارض مع استراحة مقدم الخدمة.'],
                ]);
            }
        }

        $onTimeOff = $provider->timeOffs()
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($onTimeOff) {
            throw ValidationException::withMessages([
                'starts_at' => ['مقدم الخدمة في إجازة في هذا الوقت.'],
            ]);
        }

        $occupiedEnd = $end->copy()->addMinutes($service->buffer_minutes);

        $conflict = $provider->appointments()
            ->with('service')
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->where('starts_at', '<', $occupiedEnd)
            ->where('ends_at', '>', $start->copy()->subDay())
            ->get()
            ->contains(function (Appointment $existing) use ($start, $occupiedEnd) {
                $existingOccupiedEnd = $existing->ends_at->copy()
                    ->addMinutes($existing->service?->buffer_minutes ?? 0);

                return $start->lt($existingOccupiedEnd) && $occupiedEnd->gt($existing->starts_at);
            });

        if ($conflict) {
            throw new BookingConflictException;
        }
    }
}
