<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WorkingHourRequest;
use App\Http\Resources\WorkingHourResource;
use App\Models\WorkingHour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminWorkingHourController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return WorkingHourResource::collection(
            WorkingHour::when($request->query('provider_id'), fn ($q, $id) => $q->where('provider_id', $id))
                ->orderBy('provider_id')->orderBy('weekday')->get()
        );
    }

    public function store(WorkingHourRequest $request): JsonResponse
    {
        $hour = WorkingHour::updateOrCreate(
            ['provider_id' => $request->integer('provider_id'), 'weekday' => $request->integer('weekday')],
            $request->validated()
        );

        return (new WorkingHourResource($hour))->response()->setStatusCode(201);
    }

    public function show(WorkingHour $workingHour): WorkingHourResource
    {
        return new WorkingHourResource($workingHour);
    }

    public function update(WorkingHourRequest $request, WorkingHour $workingHour): WorkingHourResource
    {
        $workingHour->update($request->validated());

        return new WorkingHourResource($workingHour);
    }

    public function destroy(WorkingHour $workingHour): JsonResponse
    {
        $workingHour->delete();

        return response()->json(['message' => 'تم حذف ساعات الدوام.']);
    }
}
