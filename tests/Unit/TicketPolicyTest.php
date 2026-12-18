<?php

namespace Tests\Unit;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Testira pravila iz TicketPolicy direktno, bez baze i bez HTTP zahteva.
 *
 * Korisnici i tiketi se prave sa make() (samo PHP objekti u memoriji),
 * a id-jevi se zadaju ručno jer ih bez upisa u bazu niko ne bi dodelio.
 */
final class TicketPolicyTest extends TestCase
{
    private TicketPolicy $policy;

    private User $owner;

    private User $otherUser;

    private User $agent;

    private User $otherAgent;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Zaštita: ako bilo šta u testu pošalje upit bazi, test pada.
        DB::listen(fn ($query) => $this->fail('Unit test ne sme da koristi bazu: '.$query->sql));

        $this->policy = new TicketPolicy;

        $this->owner = User::factory()->make(['id' => 1]);
        $this->otherUser = User::factory()->make(['id' => 2]);
        $this->agent = User::factory()->agent()->make(['id' => 3]);
        $this->otherAgent = User::factory()->agent()->make(['id' => 4]);
        $this->admin = User::factory()->admin()->make(['id' => 5]);
    }

    /**
     * Tiket vlasnika ($this->owner) sa zadatim atributima.
     *
     * Svi strani ključevi se zadaju eksplicitno: TicketFactory za njih ima
     * User::factory(), Category::factory()..., koje bi i pri make() upisale
     * roditelje u bazu.
     */
    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::factory()->make([
            'id' => 100,
            'user_id' => $this->owner->id,
            'agent_id' => null,
            'category_id' => 1,
            'location_id' => 1,
            'status' => 'open',
            ...$attributes,
        ]);
    }

    #[Test]
    public function agent_can_claim_unassigned_open_ticket(): void
    {
        $this->assertTrue($this->policy->claim($this->agent, $this->ticket()));
    }

    #[Test]
    public function regular_user_cannot_claim_ticket(): void
    {
        $this->assertFalse($this->policy->claim($this->otherUser, $this->ticket()));
        $this->assertFalse($this->policy->claim($this->owner, $this->ticket()));
    }

    #[Test]
    public function agent_cannot_claim_already_claimed_ticket(): void
    {
        $claimed = $this->ticket(['agent_id' => $this->otherAgent->id, 'status' => 'in_progress']);

        $this->assertFalse($this->policy->claim($this->agent, $claimed));

        // I kad je agent dodeljen, a status je (greškom) ostao open.
        $this->assertFalse($this->policy->claim($this->agent, $this->ticket(['agent_id' => $this->otherAgent->id])));
    }

    #[Test]
    public function only_owner_can_close_resolved_ticket(): void
    {
        $resolved = $this->ticket(['agent_id' => $this->agent->id, 'status' => 'resolved']);

        $this->assertTrue($this->policy->close($this->owner, $resolved));

        $this->assertFalse($this->policy->close($this->otherUser, $resolved));
        $this->assertFalse($this->policy->close($this->agent, $resolved));
        $this->assertFalse($this->policy->close($this->admin, $resolved));
    }

    #[Test]
    public function owner_cannot_close_ticket_that_is_not_resolved(): void
    {
        foreach (['open', 'in_progress', 'closed'] as $status) {
            $this->assertFalse(
                $this->policy->close($this->owner, $this->ticket(['status' => $status])),
                "Vlasnik ne sme da zatvori tiket sa statusom {$status}."
            );
        }
    }

    #[Test]
    public function only_owner_can_reopen_resolved_ticket(): void
    {
        $resolved = $this->ticket(['agent_id' => $this->agent->id, 'status' => 'resolved']);

        $this->assertTrue($this->policy->reopen($this->owner, $resolved));
        $this->assertFalse($this->policy->reopen($this->agent, $resolved));
        $this->assertFalse($this->policy->reopen($this->owner, $this->ticket(['status' => 'closed'])));
    }

    #[Test]
    public function owner_can_update_only_open_ticket_admin_always(): void
    {
        $this->assertTrue($this->policy->update($this->owner, $this->ticket()));
        $this->assertFalse($this->policy->update($this->owner, $this->ticket(['status' => 'in_progress'])));
        $this->assertFalse($this->policy->update($this->otherUser, $this->ticket()));
        $this->assertTrue($this->policy->update($this->admin, $this->ticket(['status' => 'closed'])));
    }

    #[Test]
    public function only_admin_can_delete(): void
    {
        $this->assertTrue($this->policy->delete($this->admin, $this->ticket()));
        $this->assertFalse($this->policy->delete($this->owner, $this->ticket()));
        $this->assertFalse($this->policy->delete($this->agent, $this->ticket()));
    }

    #[Test]
    public function only_admin_can_assign_unless_closed(): void
    {
        $this->assertTrue($this->policy->assign($this->admin, $this->ticket()));
        $this->assertFalse($this->policy->assign($this->admin, $this->ticket(['status' => 'closed'])));
        $this->assertFalse($this->policy->assign($this->agent, $this->ticket()));
    }

    #[Test]
    public function assigned_agent_or_admin_can_resolve_ticket_in_progress(): void
    {
        $inProgress = $this->ticket(['agent_id' => $this->agent->id, 'status' => 'in_progress']);

        $this->assertTrue($this->policy->resolve($this->agent, $inProgress));
        $this->assertTrue($this->policy->resolve($this->admin, $inProgress));
        $this->assertFalse($this->policy->resolve($this->otherAgent, $inProgress));
        $this->assertFalse($this->policy->resolve($this->owner, $inProgress));
        $this->assertFalse($this->policy->resolve($this->agent, $this->ticket(['agent_id' => $this->agent->id, 'status' => 'open'])));
    }

    #[Test]
    public function only_assigned_agent_or_admin_can_release_ticket_in_progress(): void
    {
        $inProgress = $this->ticket(['agent_id' => $this->agent->id, 'status' => 'in_progress']);

        $this->assertTrue($this->policy->release($this->agent, $inProgress));
        $this->assertTrue($this->policy->release($this->admin, $inProgress));
        $this->assertFalse($this->policy->release($this->otherAgent, $inProgress));
        $this->assertFalse($this->policy->release($this->owner, $inProgress));

        // Samo dok je u obradi: rešen tiket se ne vraća u nedodeljene.
        $this->assertFalse($this->policy->release($this->agent, $this->ticket(['agent_id' => $this->agent->id, 'status' => 'resolved'])));
    }
}
