<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    private const RELATIONS = ['customer', 'provider.user', 'service', 'branch'];

    public function store(StoreAppointmentRequest $request, BookingService $booking): JsonResponse
    {
        $appointment = $booking->book(
            customer: $request->user(),
            providerId: $request->integer('provider_id'),
            serviceId: $request->integer('service_id'),
            startsAt: Carbon::parse($request->string('starts_at')),
            notes: $request->input('notes'),
        );

        return (new AppointmentResource($appointment->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    public function myAppointments(Request $request): AnonymousResourceCollection
    {
        return AppointmentResource::collection(
            $request->user()->appointments()
                ->with(self::RELATIONS)
                ->orderBy('starts_at')
                ->paginate(20)
        );
    }

    public function cancel(
        CancelAppointmentRequest $request,
        Appointment $appointment,
        BookingService $booking,
    ): AppointmentResource {
        $this->assertOwner($request, $appointment);

        if (! $appointment->isActive()) {
            throw ValidationException::withMessages([
                'status' => ['لا يمكن إلغاء موعد غير نشط.'],
            ]);
        }

        return new AppointmentResource(
            $booking->cancel($appointment, $request->input('reason'))->load(self::RELATIONS)
        );
    }

    public function reschedule(
        RescheduleAppointmentRequest $request,
        Appointment $appointment,
        BookingService $booking,
    ): AppointmentResource {
        $this->assertOwner($request, $appointment);

        if (! $appointment->isActive()) {
            throw ValidationException::withMessages([
                'status' => ['لا يمكن إعادة جدولة موعد غير نشط.'],
            ]);
        }

        return new AppointmentResource(
            $booking->reschedule($appointment, Carbon::parse($request->string('starts_at')))
                ->load(self::RELATIONS)
        );
    }

    private function assertOwner(Request $request, Appointment $appointment): void
    {
        abort_unless($appointment->customer_id === $request->user()->id, 403, 'هذا الموعد لا يخصك.');
    }
}
