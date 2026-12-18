<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->provider(),
            'branch_id' => Branch::factory(),
            'title' => fake()->jobTitle(),
            'bio' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
