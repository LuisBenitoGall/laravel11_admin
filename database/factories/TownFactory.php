<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TownFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->city(),
            'slug' => fake()->unique()->slug(),
            'province_id' => \App\Models\Province::factory(),
            'status' => 1,
        ];
    }
}
