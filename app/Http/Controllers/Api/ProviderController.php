<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Http\Resources\ProviderResource;
use App\Models\Provider;
use App\Models\Service;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class ProviderController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProviderResource::collection(
            Provider::with(['user', 'branch', 'services'])
                ->where('is_active', true)
                ->get()
        );
    }

    public function show(Provider $provider): ProviderResource
    {
        return new ProviderResource(
            $provider->load(['user', 'branch', 'services', 'workingHours'])
        );
    }

    public function availability(
        AvailabilityRequest $request,
        Provider $provider,
        AvailabilityService $availability,
    ): JsonResponse {
        $service = Service::findOrFail($request->integer('service_id'));
        $date = Carbon::parse($request->string('date'));

        return response()->json([
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'date' => $date->toDateString(),
            'slots' => $availability->slotsFor($provider, $service, $date),
        ]);
    }
}
