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

    /**
     * Izmena: admin uvek, vlasnik samo dok tiket niko nije preuzeo (status open).
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || ($this->isOwner($user, $ticket) && $ticket->status === 'open');
    }

    /**
     * Brisanje: samo admin.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    /**
     * Dodela agenta: samo admin, i to dok tiket nije zatvoren.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $ticket->status !== 'closed';
    }

    /**
     * Preuzimanje: agent sam preuzima otvoren tiket koji još niko nema.
     */
    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->isAgent() && $ticket->agent_id === null && $ticket->status === 'open';
    }

    /**
     * Označi kao rešen: dodeljeni agent ili admin, dok je tiket u obradi.
     */
    public function resolve(User $user, Ticket $ticket): bool
    {
        $isAssignedAgent = $ticket->agent_id !== null && $ticket->agent_id === $user->id;

        return ($isAssignedAgent || $user->isAdmin()) && $ticket->status === 'in_progress';
    }

    /**
     * Vraćanje u nedodeljene: dodeljeni agent (ili admin) dok je tiket u obradi.
     * Drugi agent ne može da "otme" tuđi tiket ovim putem.
     */
    public function release(User $user, Ticket $ticket): bool
    {
        return $this->resolve($user, $ticket);
    }

    /**
     * Potvrda rešenja: samo vlasnik, kada je tiket rešen.
     */
    public function close(User $user, Ticket $ticket): bool
    {
        return $this->isOwner($user, $ticket) && $ticket->status === 'resolved';
    }

    /**
     * Vraćanje u obradu (rešenje nije dobro): samo vlasnik, kada je tiket rešen.
     */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $this->isOwner($user, $ticket) && $ticket->status === 'resolved';
    }

    private function isOwner(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id !== null && $ticket->user_id === $user->id;
    }
}
