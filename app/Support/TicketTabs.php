<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kartice liste tiketa (?view=...) po ulozi korisnika.
 *
 * Svaka kartica ima naziv, statuse koje može da sadrži (za filter "Status")
 * i funkciju koja na upit primenjuje odgovarajuće scope-ove iz Ticket modela.
 * Prva kartica u nizu je podrazumevana.
 */
class TicketTabs
{
    /**
     * @return array<string, array{label: string, statuses: list<string>, empty: string, scope: Closure(Builder): void}>
     */
    public static function for(User $user): array
    {
        if ($user->isAdmin()) {
            return [
                'active' => self::tab('Aktivni', Ticket::ACTIVE_STATUSES, 'Nema aktivnih tiketa.',
                    fn (Builder $q) => $q->active()),
                'unassigned' => self::tab('Nedodeljeni', ['open'], 'Svi otvoreni tiketi su dodeljeni.',
                    fn (Builder $q) => $q->unassigned()),
                'archive' => self::tab('Arhiva', Ticket::ARCHIVED_STATUSES, 'Arhiva je prazna.',
                    fn (Builder $q) => $q->archived()),
            ];
        }

        if ($user->isAgent()) {
            return [
                'mine' => self::tab('Moji tiketi', ['in_progress'], 'Trenutno nemate tikete u obradi.',
                    fn (Builder $q) => $q->assignedTo($user)->where('status', 'in_progress')),
                'unassigned' => self::tab('Nedodeljeni', ['open'], 'Nema otvorenih tiketa za preuzimanje.',
                    fn (Builder $q) => $q->unassigned()),
                'archive' => self::tab('Arhiva', Ticket::ARCHIVED_STATUSES, 'Još niste rešili nijedan tiket.',
                    fn (Builder $q) => $q->assignedTo($user)->archived()),
            ];
        }

        // Rešen tiket ostaje među "mojim" dok ga korisnik ne potvrdi (zatvori)
        // ili ne vrati na doradu; tek zatvoren ide u arhivu.
        return [
            'mine' => self::tab('Moji tiketi', ['open', 'in_progress', 'resolved'], 'Nemate otvorenih prijava.',
                fn (Builder $q) => $q->reportedBy($user)->whereIn('status', ['open', 'in_progress', 'resolved'])),
            'archive' => self::tab('Arhiva', ['closed'], 'Nemate zatvorenih prijava.',
                fn (Builder $q) => $q->reportedBy($user)->where('status', 'closed')),
        ];
    }

    /**
     * Ključ kartice iz zahteva ili podrazumevana kartica (prva), ako je
     * vrednost nepoznata ili kartica nije dozvoljena za ulogu.
     */
    public static function resolve(array $tabs, mixed $requested): string
    {
        return is_string($requested) && array_key_exists($requested, $tabs)
            ? $requested
            : array_key_first($tabs);
    }

    private static function tab(string $label, array $statuses, string $empty, Closure $scope): array
    {
        return compact('label', 'statuses', 'empty', 'scope');
    }
}
