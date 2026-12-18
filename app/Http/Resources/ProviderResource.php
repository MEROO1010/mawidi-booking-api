<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'title' => $this->title,
            'bio' => $this->bio,
            'is_active' => $this->is_active,
            'branch' => new BranchResource($this->whenLoaded('branch')),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'working_hours' => WorkingHourResource::collection($this->whenLoaded('workingHours')),
        ];
    }
}
