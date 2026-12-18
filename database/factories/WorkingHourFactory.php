<?php

namespace Database\Factories;

use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorkingHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'weekday' => 0,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_start' => '13:00',
            'break_end' => '14:00',
        ];
    }
}
