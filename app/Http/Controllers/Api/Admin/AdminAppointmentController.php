<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminAppointmentController extends Controller
{
    private const RELATIONS = ['customer', 'provider.user', 'service', 'branch'];

    public function index(Request $request): AnonymousResourceCollection
    {
        return AppointmentResource::collection(
            Appointment::with(self::RELATIONS)
                ->when($request->query('date'), fn ($q, $date) => $q->whereDate('starts_at', $date))
                ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
                ->when($request->query('provider_id'), fn ($q, $id) => $q->where('provider_id', $id))
                ->orderBy('starts_at')
                ->paginate(20)
        );
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): AppointmentResource
    {
        $status = $request->string('status');
        $appointment->update([
            'status' => $status,
            'cancelled_at' => $status === Appointment::STATUS_CANCELLED ? now() : $appointment->cancelled_at,
        ]);

        return new AppointmentResource($appointment->load(self::RELATIONS));
    }
}
