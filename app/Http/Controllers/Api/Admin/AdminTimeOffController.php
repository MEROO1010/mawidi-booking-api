<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TimeOffRequest;
use App\Http\Resources\TimeOffResource;
use App\Models\TimeOff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminTimeOffController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return TimeOffResource::collection(
            TimeOff::when($request->query('provider_id'), fn ($q, $id) => $q->where('provider_id', $id))
                ->orderBy('starts_at')->get()
        );
    }

    public function store(TimeOffRequest $request): JsonResponse
    {
        return (new TimeOffResource(TimeOff::create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(TimeOff $timeOff): TimeOffResource
    {
        return new TimeOffResource($timeOff);
    }

    public function update(TimeOffRequest $request, TimeOff $timeOff): TimeOffResource
    {
        $timeOff->update($request->validated());

        return new TimeOffResource($timeOff);
    }

    public function destroy(TimeOff $timeOff): JsonResponse
    {
        $timeOff->delete();

        return response()->json(['message' => 'تم حذف الإجازة.']);
    }
}
