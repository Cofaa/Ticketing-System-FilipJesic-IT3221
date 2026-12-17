<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Ticket::whereNotNull('agent_id')->each(function (Ticket $ticket) {
            Comment::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->agent_id,
            ]);
            Comment::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->user_id,
            ]);
        });
    }
}
