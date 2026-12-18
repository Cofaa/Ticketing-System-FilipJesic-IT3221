<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'body' => fake()->text(),
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
        ];
    }
}
