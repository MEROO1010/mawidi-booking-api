<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'duration_minutes' => 30,
            'buffer_minutes' => 10,
            'price' => fake()->randomFloat(2, 50, 400),
            'is_active' => true,
        ];
    }
}
