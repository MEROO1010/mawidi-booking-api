<?php

namespace Database\Factories;

use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

class TimeOffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'starts_at' => now()->addDays(3)->startOfDay(),
            'ends_at' => now()->addDays(4)->startOfDay(),
            'reason' => 'إجازة',
        ];
    }
}
