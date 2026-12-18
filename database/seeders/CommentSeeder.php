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
        // Odgovor agenta zavisi od statusa tiketa.
        $agentReplies = [
            'in_progress' => 'Tiket je preuzet i problem je u obradi. Javiću kada bude rešeno.',
            'resolved' => 'Problem je otklonjen. Molim vas da proverite da li sada sve radi.',
            'closed' => 'Kvar je otklonjen i tiket je zatvoren.',
        ];

        $userReplies = [
            'in_progress' => 'Hvala, čekam povratnu informaciju.',
            'resolved' => 'Sada sve radi kako treba. Hvala!',
            'closed' => 'Hvala na brzoj pomoći.',
        ];

        // Komentarišu se samo tiketi koje je neki agent preuzeo.
        $tickets = Ticket::whereNotNull('agent_id')->get();

        foreach ($tickets as $ticket) {
            Comment::create([
                'body' => $agentReplies[$ticket->status],
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->agent_id,
            ]);

            Comment::create([
                'body' => $userReplies[$ticket->status],
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->user_id,
            ]);
        }
    }
}
