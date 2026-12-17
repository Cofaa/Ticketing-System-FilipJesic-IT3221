<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'building' => fake()->regexify('[A-Za-z0-9]{100}'),
            'floor' => fake()->numberBetween(-1000, 1000),
        ];
    }
}
