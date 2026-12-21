<?php

namespace Tests\Feature\Database;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Demo nalozi iz README-a moraju posle "migrate --seed" imati tikete,
 * inače bi na odbrani lista (i GET /api/tickets) bila prazna.
 */
final class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function demo_user_has_a_ticket_in_every_status(): void
    {
        $this->seed();

        $user = User::where('email', 'user@helpdesk.test')->firstOrFail();

        $statuses = Ticket::where('user_id', $user->id)->pluck('status')->unique()->sort()->values()->all();

        $this->assertSame(['closed', 'in_progress', 'open', 'resolved'], $statuses);
    }

    #[Test]
    public function demo_agent_has_tickets_in_progress_and_resolved(): void
    {
        $this->seed();

        $agent = User::where('email', 'agent@helpdesk.test')->firstOrFail();

        // Ostali tiketi se agentima dele nasumično, pa demo agent može dobiti i više.
        $this->assertGreaterThanOrEqual(2, Ticket::where('agent_id', $agent->id)->where('status', 'in_progress')->count());
        $this->assertGreaterThanOrEqual(1, Ticket::where('agent_id', $agent->id)->where('status', 'resolved')->count());
    }

    #[Test]
    public function demo_user_sees_own_tickets_through_api(): void
    {
        $this->seed();

        $response = $this->postJson(route('api.login'), [
            'email' => 'user@helpdesk.test',
            'password' => 'password',
        ]);

        $token = $response->assertOk()->json('token');
        $user = User::where('email', 'user@helpdesk.test')->firstOrFail();
        // Bar 4 (po jedan u svakom statusu); ostali se dele nasumično.
        $ownCount = Ticket::where('user_id', $user->id)->count();
        $this->assertGreaterThanOrEqual(4, $ownCount);

        $this->withToken($token)
            ->getJson(route('api.tickets.index'))
            ->assertOk()
            ->assertJsonCount($ownCount, 'data');
    }
}
