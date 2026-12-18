<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\TicketController;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketUpdateRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see TicketController
 */
final class TicketControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function guest_is_redirected_to_login(): void
    {
        // setUp() je prijavio korisnika, pa ga ovde odjavljujemo.
        auth()->logout();
        $this->assertGuest();

        $response = $this->get('/tickets');

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function index_displays_view(): void
    {
        $tickets = Ticket::factory()->count(3)->for($this->user)->create();

        $response = $this->get(route('tickets.index'));

        $response->assertOk();
        $response->assertViewIs('ticket.index');
        $response->assertViewHas('tickets', fn ($viewTickets) => $viewTickets->pluck('id')->sort()->values()->all() === $tickets->pluck('id')->sort()->values()->all());
    }

    #[Test]
    public function index_shows_only_own_tickets_to_user(): void
    {
        $own = Ticket::factory()->for($this->user)->create();
        $foreign = Ticket::factory()->create();

        $response = $this->get(route('tickets.index'));

        $response->assertOk();
        $response->assertSee($own->title);
        $response->assertDontSee($foreign->title);
    }

    #[Test]
    public function index_shows_all_tickets_to_agent(): void
    {
        $tickets = Ticket::factory()->count(2)->create();

        $response = $this->actingAs(User::factory()->agent()->create())->get(route('tickets.index'));

        $response->assertOk();
        $response->assertViewHas('tickets', fn ($viewTickets) => $viewTickets->count() === 2);
        $response->assertSee($tickets[0]->title);
    }

    #[Test]
    public function index_filters_by_status_and_search(): void
    {
        $open = Ticket::factory()->for($this->user)->create(['status' => 'open', 'title' => 'Ne radi projektor']);
        Ticket::factory()->for($this->user)->create(['status' => 'closed', 'title' => 'Ne radi miš']);

        $this->get(route('tickets.index', ['status' => 'open']))
            ->assertViewHas('tickets', fn ($tickets) => $tickets->pluck('id')->all() === [$open->id]);

        $this->get(route('tickets.index', ['q' => 'projektor']))
            ->assertViewHas('tickets', fn ($tickets) => $tickets->pluck('id')->all() === [$open->id]);

        $this->get(route('tickets.index', ['q' => $open->number]))
            ->assertViewHas('tickets', fn ($tickets) => $tickets->pluck('id')->all() === [$open->id]);
    }

    #[Test]
    public function create_displays_view(): void
    {
        $response = $this->get(route('tickets.create'));

        $response->assertOk();
        $response->assertViewIs('ticket.create');
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            TicketController::class,
            'store',
            TicketStoreRequest::class
        );
    }

    #[Test]
    public function store_saves_and_redirects(): void
    {
        $title = fake()->sentence(4);
        $description = fake()->text();
        $priority = fake()->randomElement(['low', 'medium', 'high']);
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->post(route('tickets.store'), [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'category_id' => $category->id,
            'location_id' => $location->id,
        ]);

        $tickets = Ticket::query()
            ->where('title', $title)
            ->where('description', $description)
            ->where('priority', $priority)
            ->where('category_id', $category->id)
            ->where('location_id', $location->id)
            ->get();
        $this->assertCount(1, $tickets);
        $ticket = $tickets->first();

        // Prijavilac i status se ne šalju iz forme, postavlja ih kontroler.
        $this->assertEquals($this->user->id, $ticket->user_id);
        $this->assertEquals('open', $ticket->status);
        $this->assertNull($ticket->agent_id);

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('ticket.id', $ticket->id);
        $response->assertSessionHas('ticket.created', true);
    }

    #[Test]
    public function store_ignores_status_and_user_from_form(): void
    {
        $otherUser = User::factory()->create();

        $this->post(route('tickets.store'), [
            'title' => 'Pokušaj podmetanja',
            'description' => 'Opis',
            'priority' => 'low',
            'status' => 'closed',
            'user_id' => $otherUser->id,
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
        ]);

        $ticket = Ticket::where('title', 'Pokušaj podmetanja')->firstOrFail();
        $this->assertEquals($this->user->id, $ticket->user_id);
        $this->assertEquals('open', $ticket->status);
    }

    #[Test]
    public function store_saves_attachment_and_owner_can_download_it(): void
    {
        Storage::fake();

        $this->post(route('tickets.store'), [
            'title' => 'Kvar sa slikom',
            'description' => 'Opis',
            'priority' => 'high',
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'attachment' => UploadedFile::fake()->image('kvar.jpg'),
        ])->assertSessionHasNoErrors();

        $ticket = Ticket::where('title', 'Kvar sa slikom')->firstOrFail();
        $this->assertNotNull($ticket->attachment_path);
        Storage::assertExists($ticket->attachment_path);

        $this->get(route('tickets.attachment', $ticket))->assertOk();
        $this->actingAs(User::factory()->create())
            ->get(route('tickets.attachment', $ticket))
            ->assertForbidden();
    }

    #[Test]
    public function store_rejects_invalid_attachment(): void
    {
        $response = $this->post(route('tickets.store'), [
            'title' => 'Kvar',
            'description' => 'Opis',
            'priority' => 'high',
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'attachment' => UploadedFile::fake()->create('virus.exe', 10),
        ]);

        $response->assertSessionHasErrors('attachment');
        $this->assertDatabaseCount('tickets', 0);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create();

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk();
        $response->assertViewIs('ticket.show');
        $response->assertViewHas('ticket', $ticket);
        $response->assertSee($ticket->number);
    }

    #[Test]
    public function show_is_forbidden_for_other_users_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $this->get(route('tickets.show', $ticket))->assertForbidden();
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open']);

        $response = $this->get(route('tickets.edit', $ticket));

        $response->assertOk();
        $response->assertViewIs('ticket.edit');
        $response->assertViewHas('ticket', $ticket);
    }

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            TicketController::class,
            'update',
            TicketUpdateRequest::class
        );
    }

    #[Test]
    public function update_redirects(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ticket = Ticket::factory()->create();
        $title = fake()->sentence(4);
        $description = fake()->text();
        $priority = fake()->randomElement(['low', 'medium', 'high']);
        $status = fake()->randomElement(['open', 'in_progress', 'resolved', 'closed']);
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->put(route('tickets.update', $ticket), [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
        ]);

        $ticket->refresh();

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('ticket.id', $ticket->id);

        $this->assertEquals($title, $ticket->title);
        $this->assertEquals($description, $ticket->description);
        $this->assertEquals($priority, $ticket->priority);
        $this->assertEquals($status, $ticket->status);
        $this->assertEquals($user->id, $ticket->user_id);
        $this->assertEquals($category->id, $ticket->category_id);
        $this->assertEquals($location->id, $ticket->location_id);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ticket = Ticket::factory()->create();

        $response = $this->delete(route('tickets.destroy', $ticket));

        $response->assertRedirect(route('tickets.index'));

        $this->assertModelMissing($ticket);
    }

    #[Test]
    public function regular_user_gets_403_when_deleting_other_users_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->delete(route('tickets.destroy', $ticket));

        $response->assertForbidden();
        $this->assertModelExists($ticket);
    }

    #[Test]
    public function owner_cannot_delete_own_ticket(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open']);

        $this->delete(route('tickets.destroy', $ticket))->assertForbidden();
        $this->assertModelExists($ticket);
    }

    #[Test]
    public function owner_cannot_edit_ticket_once_in_progress(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'in_progress']);

        $this->get(route('tickets.edit', $ticket))->assertForbidden();
    }

    // ---- UC2: dodela (admin) i preuzimanje (agent) ----

    #[Test]
    public function admin_assigns_agent_and_status_becomes_in_progress(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->actingAs($admin)->patch(route('tickets.assign', $ticket), [
            'agent_id' => $agent->id,
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals($agent->id, $ticket->agent_id);
        $this->assertEquals('in_progress', $ticket->status);
    }

    #[Test]
    public function regular_user_gets_403_on_assign(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->patch(route('tickets.assign', $ticket), ['agent_id' => $agent->id]);

        $response->assertForbidden();
        $this->assertNull($ticket->fresh()->agent_id);
    }

    #[Test]
    public function assign_rejects_user_who_is_not_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->actingAs($admin)->patch(route('tickets.assign', $ticket), [
            'agent_id' => $this->user->id, // obican korisnik, nije agent
        ]);

        $response->assertSessionHasErrors('agent_id');
        $this->assertNull($ticket->fresh()->agent_id);
    }

    #[Test]
    public function agent_claims_unassigned_ticket(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->actingAs($agent)->patch(route('tickets.claim', $ticket));

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals($agent->id, $ticket->agent_id);
        $this->assertEquals('in_progress', $ticket->status);
    }

    #[Test]
    public function other_agent_cannot_claim_already_claimed_ticket(): void
    {
        $firstAgent = User::factory()->agent()->create();
        $secondAgent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $this->actingAs($firstAgent)->patch(route('tickets.claim', $ticket));
        $response = $this->actingAs($secondAgent)->patch(route('tickets.claim', $ticket));

        $response->assertForbidden();
        $this->assertEquals($firstAgent->id, $ticket->fresh()->agent_id);
    }

    #[Test]
    public function claim_does_not_overwrite_agent_who_was_faster(): void
    {
        // Simulacija istovremenog klika: drugi agent je prošao policy proveru
        // pre nego što je prvi upisao preuzimanje. Gate::before preskače
        // policy, pa ostaje samo zaštita atomičnog UPDATE upita.
        Gate::before(fn () => true);

        $firstAgent = User::factory()->agent()->create();
        $secondAgent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $firstAgent->id]);

        $response = $this->actingAs($secondAgent)->patch(route('tickets.claim', $ticket));

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('error');
        $this->assertEquals($firstAgent->id, $ticket->fresh()->agent_id);
    }

    #[Test]
    public function unassigned_filter_shows_only_tickets_without_agent_to_agent(): void
    {
        $agent = User::factory()->agent()->create();
        $unassigned = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);
        Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $this->actingAs($agent)
            ->get(route('tickets.index', ['assignment' => 'unassigned']))
            ->assertViewHas('tickets', fn ($tickets) => $tickets->pluck('id')->all() === [$unassigned->id]);
    }

    #[Test]
    public function show_displays_claim_and_assign_buttons_by_role(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open', 'agent_id' => null]);

        $this->actingAs(User::factory()->agent()->create())->get(route('tickets.show', $ticket))
            ->assertSee('Preuzmi tiket')->assertDontSee('Dodeli agenta');

        $this->actingAs(User::factory()->admin()->create())->get(route('tickets.show', $ticket))
            ->assertSee('Dodeli agenta')->assertDontSee('Preuzmi tiket');

        $this->actingAs($this->user)->get(route('tickets.show', $ticket))
            ->assertDontSee('Preuzmi tiket')->assertDontSee('Dodeli agenta');
    }

    // ---- UC3: obrada i zatvaranje ----

    #[Test]
    public function agent_resolves_own_ticket(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $response = $this->actingAs($agent)->patch(route('tickets.resolve', $ticket));

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');
        $this->assertEquals('resolved', $ticket->fresh()->status);
    }

    #[Test]
    public function other_agent_gets_403_on_resolve(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $response = $this->actingAs(User::factory()->agent()->create())->patch(route('tickets.resolve', $ticket));

        $response->assertForbidden();
        $this->assertEquals('in_progress', $ticket->fresh()->status);
    }

    #[Test]
    public function owner_closes_resolved_ticket(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'resolved']);

        $response = $this->patch(route('tickets.close', $ticket));

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');
        $this->assertEquals('closed', $ticket->fresh()->status);
    }

    #[Test]
    public function owner_reopens_resolved_ticket_and_reason_is_saved_as_comment(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'resolved', 'agent_id' => $agent->id]);

        $response = $this->patch(route('tickets.reopen', $ticket), [
            'reason' => 'Projektor se i dalje gasi posle pet minuta.',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals('in_progress', $ticket->status);
        // Tiket ostaje istom agentu.
        $this->assertEquals($agent->id, $ticket->agent_id);

        $comment = $ticket->comments()->sole();
        $this->assertEquals($this->user->id, $comment->user_id);
        $this->assertStringContainsString('Projektor se i dalje gasi posle pet minuta.', $comment->body);
    }

    #[Test]
    public function reopen_requires_reason(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'resolved']);

        $response = $this->patch(route('tickets.reopen', $ticket), ['reason' => '']);

        $response->assertSessionHasErrors('reason');
        $this->assertEquals('resolved', $ticket->fresh()->status);
        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function other_user_gets_403_on_close(): void
    {
        $ticket = Ticket::factory()->create(['status' => 'resolved']);

        $response = $this->patch(route('tickets.close', $ticket));

        $response->assertForbidden();
        $this->assertEquals('resolved', $ticket->fresh()->status);
    }

    #[Test]
    public function transition_not_in_state_diagram_is_rejected_even_if_policy_allows(): void
    {
        // Policy se preskače (Gate::before), pa ostaje samo provera dijagrama stanja.
        Gate::before(fn () => true);
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open']);

        $response = $this->patch(route('tickets.close', $ticket));

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('error');
        $this->assertEquals('open', $ticket->fresh()->status);
    }

    #[Test]
    public function show_displays_status_buttons_by_role(): void
    {
        $agent = User::factory()->agent()->create();
        $inProgress = Ticket::factory()->for($this->user)->create(['status' => 'in_progress', 'agent_id' => $agent->id]);
        $resolved = Ticket::factory()->for($this->user)->create(['status' => 'resolved', 'agent_id' => $agent->id]);

        $this->actingAs($agent)->get(route('tickets.show', $inProgress))->assertSee('Označi kao rešen');
        $this->actingAs($this->user)->get(route('tickets.show', $inProgress))->assertDontSee('Označi kao rešen');

        $this->actingAs($this->user)->get(route('tickets.show', $resolved))
            ->assertSee('Potvrdi rešenje')
            ->assertSee('Nije rešeno – vrati u obradu');
        $this->actingAs($agent)->get(route('tickets.show', $resolved))
            ->assertDontSee('Potvrdi rešenje')
            ->assertDontSee('Nije rešeno – vrati u obradu');
    }
}
