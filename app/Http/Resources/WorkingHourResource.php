<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkingHourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider_id' => $this->provider_id,
            'weekday' => $this->weekday,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'break_start' => $this->break_start ? substr($this->break_start, 0, 5) : null,
            'break_end' => $this->break_end ? substr($this->break_end, 0, 5) : null,
        ];
    }
}
