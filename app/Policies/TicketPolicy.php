<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Korisnik vidi samo svoje tikete; agent i admin vide sve.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $user->isAgent() || $ticket->user_id === $user->id;
    }
}
