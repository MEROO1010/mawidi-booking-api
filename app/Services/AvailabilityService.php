<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Provider;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AvailabilityService
{
    /**
     * Generate the bookable slots for a provider + service on a given day.
     *
     * A slot is offered only when it fits inside the working hours, does not
     * overlap the break, time off, or an existing active appointment
     * (including the service buffer), and is not in the past.
     *
     * @return array<int, array{starts_at: string, ends_at: string}>
     */
    public function slotsFor(Provider $provider, Service $service, CarbonInterface $date): array
    {
        $day = Carbon::instance($date->copy())->startOfDay();

        $workingHour = $provider->workingHours()
            ->where('weekday', $day->dayOfWeek)
            ->first();

        if (! $workingHour || ! $provider->is_active || ! $service->is_active) {
            return [];
        }

        // Never offer slots for a service this provider does not provide;
        // booking already rejects that combination, so availability must too.
        if (! $provider->services()->whereKey($service->id)->exists()) {
            return [];
        }

        $dayStart = $day->copy()->setTimeFromTimeString($workingHour->start_time);
        $dayEnd = $day->copy()->setTimeFromTimeString($workingHour->end_time);
        $breakStart = $workingHour->break_start
            ? $day->copy()->setTimeFromTimeString($workingHour->break_start) : null;
        $breakEnd = $workingHour->break_end
            ? $day->copy()->setTimeFromTimeString($workingHour->break_end) : null;

        $timeOffs = $provider->timeOffs()
            ->where('starts_at', '<', $day->copy()->endOfDay())
            ->where('ends_at', '>', $day)
            ->get();

        $booked = $provider->appointments()
            ->with('service')
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->where('starts_at', '<', $day->copy()->endOfDay())
            ->where('ends_at', '>', $day)
            ->get();

        $slots = [];
        $step = $service->duration_minutes + $service->buffer_minutes;
        $cursor = $dayStart->copy();

        while ($cursor->copy()->addMinutes($service->duration_minutes)->lte($dayEnd)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($service->duration_minutes);
            // The buffer after the appointment is also occupied time.
            $occupiedEnd = $slotEnd->copy()->addMinutes($service->buffer_minutes);

            $blocked = $slotStart->lte(now())
                || ($breakStart && $slotStart->lt($breakEnd) && $slotEnd->gt($breakStart))
                || $timeOffs->contains(fn ($off) => $slotStart->lt($off->ends_at) && $slotEnd->gt($off->starts_at))
                || $booked->contains(function (Appointment $appointment) use ($slotStart, $occupiedEnd) {
                    $existingOccupiedEnd = $appointment->ends_at->copy()
                        ->addMinutes($appointment->service?->buffer_minutes ?? 0);

                    return $slotStart->lt($existingOccupiedEnd) && $occupiedEnd->gt($appointment->starts_at);
                });

            if (! $blocked) {
                $slots[] = [
                    'starts_at' => $slotStart->toIso8601String(),
                    'ends_at' => $slotEnd->toIso8601String(),
                ];
            }

            $cursor->addMinutes(max($step, 1));
        }

        return $slots;
    }
}
