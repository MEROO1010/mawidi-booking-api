<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProviderAppointmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $provider = $request->user()->provider;

        abort_unless($provider, 403, 'لا يوجد ملف مقدم خدمة مرتبط بحسابك.');

        return AppointmentResource::collection(
            $provider->appointments()
                ->with(['customer', 'provider.user', 'service', 'branch'])
                ->when($request->query('date'), fn ($q, $date) => $q->whereDate('starts_at', $date))
                ->orderBy('starts_at')
                ->paginate(20)
        );
    }
}
