<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderRequest;
use App\Http\Resources\ProviderResource;
use App\Models\Provider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminProviderController extends Controller
{
    private const RELATIONS = ['user', 'branch', 'services', 'workingHours'];

    public function index(): AnonymousResourceCollection
    {
        return ProviderResource::collection(Provider::with(self::RELATIONS)->get());
    }

    public function store(ProviderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $serviceIds = $data['service_ids'] ?? [];
        unset($data['service_ids']);
        $provider = Provider::create($data);
        $provider->services()->sync($serviceIds);

        return (new ProviderResource($provider->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Provider $provider): ProviderResource
    {
        return new ProviderResource($provider->load(self::RELATIONS));
    }

    public function update(ProviderRequest $request, Provider $provider): ProviderResource
    {
        $data = $request->validated();
        $serviceIds = $data['service_ids'] ?? null;
        unset($data['service_ids']);
        $provider->update($data);
        if ($serviceIds !== null) {
            $provider->services()->sync($serviceIds);
        }

        return new ProviderResource($provider->load(self::RELATIONS));
    }

    public function destroy(Provider $provider): JsonResponse
    {
        $provider->delete();

        return response()->json(['message' => 'تم حذف مقدم الخدمة.']);
    }
}
