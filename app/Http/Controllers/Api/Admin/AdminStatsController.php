<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Provider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class AdminStatsController extends Controller
{
    public function index(): JsonResponse
    {
        $today = Carbon::today();
        $todayAppointments = Appointment::whereDate('starts_at', $today)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)->count();

        // Occupancy: booked minutes today / total working minutes today.
        $bookedMinutes = Appointment::whereDate('starts_at', $today)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->get()
            ->sum(fn (Appointment $a) => $a->starts_at->diffInMinutes($a->ends_at));

        $workingMinutes = Provider::where('is_active', true)
            ->with(['workingHours' => fn ($q) => $q->where('weekday', $today->dayOfWeek)])
            ->get()
            ->sum(function (Provider $provider) use ($today) {
                $hour = $provider->workingHours->first();
                if (! $hour) {
                    return 0;
                }
                $start = $today->copy()->setTimeFromTimeString($hour->start_time);
                $end = $today->copy()->setTimeFromTimeString($hour->end_time);
                $minutes = $start->diffInMinutes($end);
                if ($hour->break_start && $hour->break_end) {
                    $minutes -= $today->copy()->setTimeFromTimeString($hour->break_start)
                        ->diffInMinutes($today->copy()->setTimeFromTimeString($hour->break_end));
                }

                return $minutes;
            });

        $mostBookedService = Appointment::query()
            ->selectRaw('service_id, COUNT(*) as total')
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->groupBy('service_id')->orderByDesc('total')
            ->with('service')->first();

        $mostBookedProvider = Appointment::query()
            ->selectRaw('provider_id, COUNT(*) as total')
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->groupBy('provider_id')->orderByDesc('total')
            ->with('provider.user')->first();

        return response()->json([
            'date' => $today->toDateString(),
            'today_appointments' => $todayAppointments,
            'occupancy_rate' => $workingMinutes > 0 ? round($bookedMinutes / $workingMinutes, 4) : 0,
            'most_booked_service' => $mostBookedService ? [
                'id' => $mostBookedService->service_id,
                'name' => $mostBookedService->service?->name,
                'total' => (int) $mostBookedService->total,
            ] : null,
            'most_booked_provider' => $mostBookedProvider ? [
                'id' => $mostBookedProvider->provider_id,
                'name' => $mostBookedProvider->provider?->user?->name,
                'total' => (int) $mostBookedProvider->total,
            ] : null,
        ]);
    }
}
