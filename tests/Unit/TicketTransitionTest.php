<?php

namespace Tests\Unit;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Testira dijagram stanja tiketa (Ticket::TRANSITIONS i canTransitionTo),
 * bez baze: tiket se pravi sa make() i nikad se ne upisuje.
 */
final class TicketTransitionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::listen(fn ($query) => $this->fail('Unit test ne sme da koristi bazu: '.$query->sql));
    }

    private function ticket(string $status): Ticket
    {
        // Strani ključevi su zadati, inače bi factory upisao roditelje u bazu.
        return Ticket::factory()->make([
            'status' => $status,
            'user_id' => 1,
            'agent_id' => null,
            'category_id' => 1,
            'location_id' => 1,
        ]);
    }

    public static function allowedTransitions(): array
    {
        return [
            'open -> in_progress (dodela/preuzimanje)' => ['open', 'in_progress'],
            'in_progress -> resolved (agent rešio)' => ['in_progress', 'resolved'],
            'resolved -> closed (vlasnik potvrdio)' => ['resolved', 'closed'],
            'resolved -> in_progress (vraćeno u obradu)' => ['resolved', 'in_progress'],
            'in_progress -> open (agent vratio u nedodeljene)' => ['in_progress', 'open'],
        ];
    }

    public static function forbiddenTransitions(): array
    {
        return [
            'closed -> open' => ['closed', 'open'],
            'closed -> in_progress' => ['closed', 'in_progress'],
            'open -> resolved (preskače obradu)' => ['open', 'resolved'],
            'open -> closed' => ['open', 'closed'],
            'in_progress -> closed (preskače potvrdu)' => ['in_progress', 'closed'],
            'resolved -> open' => ['resolved', 'open'],
            'isti status open -> open' => ['open', 'open'],
            'nepoznat status' => ['open', 'deleted'],
        ];
    }

    #[Test]
    #[DataProvider('allowedTransitions')]
    public function allowed_transition_returns_true(string $from, string $to): void
    {
        $this->assertTrue($this->ticket($from)->canTransitionTo($to));
    }

    #[Test]
    #[DataProvider('forbiddenTransitions')]
    public function forbidden_transition_returns_false(string $from, string $to): void
    {
        $this->assertFalse($this->ticket($from)->canTransitionTo($to));
    }

    #[Test]
    public function closed_ticket_is_final(): void
    {
        $closed = $this->ticket('closed');

        foreach (array_keys(Ticket::STATUSES) as $status) {
            $this->assertFalse($closed->canTransitionTo($status), "closed -> {$status} ne sme biti dozvoljeno.");
        }
    }

    #[Test]
    public function every_status_has_entry_in_transitions(): void
    {
        // Ako neko doda novi status, mora da odluči i kuda iz njega može.
        $this->assertSame(array_keys(Ticket::STATUSES), array_keys(Ticket::TRANSITIONS));
    }
}
