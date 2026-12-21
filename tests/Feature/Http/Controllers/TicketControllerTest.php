<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\TicketController;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketUpdateRequest;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        // Eksplicitan status: fabrika bira nasumičan, a zatvoreni idu u Arhivu.
        $tickets = Ticket::factory()->count(3)->for($this->user)->create(['status' => 'open']);

        $response = $this->get(route('tickets.index'));

        $response->assertOk();
        $response->assertViewIs('ticket.index');
        $response->assertViewHas('tickets', fn ($viewTickets) => $viewTickets->pluck('id')->sort()->values()->all() === $tickets->pluck('id')->sort()->values()->all());
    }

    #[Test]
    public function index_shows_only_own_tickets_to_user(): void
    {
        $own = Ticket::factory()->for($this->user)->create(['status' => 'open']);
        $foreign = Ticket::factory()->create(['status' => 'open']);

        $response = $this->get(route('tickets.index'));

        $response->assertOk();
        $response->assertSee($own->title);
        $response->assertDontSee($foreign->title);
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
    public function store_ignores_status_from_form(): void
    {
        $this->post(route('tickets.store'), [
            'title' => 'Pokušaj podmetanja',
            'description' => 'Opis',
            'priority' => 'low',
            'status' => 'closed',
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
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->put(route('tickets.update', $ticket), [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'category_id' => $category->id,
            'location_id' => $location->id,
        ]);

        $ticket->refresh();

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $this->assertEquals($title, $ticket->title);
        $this->assertEquals($description, $ticket->description);
        $this->assertEquals($priority, $ticket->priority);
        $this->assertEquals($category->id, $ticket->category_id);
        $this->assertEquals($location->id, $ticket->location_id);
    }

    #[Test]
    public function update_ignores_status_reporter_and_agent_from_form(): void
    {
        // Vlasnik ne sme kroz formu za izmenu da zatvori tiket, preda ga drugom
        // korisniku ili sam sebi "dodeli" agenta – status ide samo kroz akcije.
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open', 'agent_id' => null]);
        $otherUser = User::factory()->create();
        $agent = User::factory()->agent()->create();

        $this->put(route('tickets.update', $ticket), [
            'title' => 'Novi naslov',
            'description' => 'Novi opis',
            'priority' => 'high',
            'category_id' => $ticket->category_id,
            'location_id' => $ticket->location_id,
            'status' => 'closed',
            'user_id' => $otherUser->id,
            'agent_id' => $agent->id,
        ])->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();

        $this->assertSame('Novi naslov', $ticket->title);
        $this->assertSame('open', $ticket->status);
        $this->assertSame($this->user->id, $ticket->user_id);
        $this->assertNull($ticket->agent_id);
    }

    #[Test]
    public function owner_cannot_edit_ticket_after_agent_took_it(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'in_progress']);

        $this->get(route('tickets.edit', $ticket))->assertForbidden();
        $this->put(route('tickets.update', $ticket), [
            'title' => 'Pokušaj',
            'description' => 'Pokušaj',
            'priority' => 'low',
            'category_id' => $ticket->category_id,
            'location_id' => $ticket->location_id,
        ])->assertForbidden();
    }

    #[Test]
    public function edit_form_is_prefilled_with_ticket_data(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open', 'title' => 'Ne radi projektor']);

        $this->get(route('tickets.edit', $ticket))
            ->assertOk()
            ->assertSee('value="Ne radi projektor"', false)
            ->assertSee(route('tickets.update', $ticket), false);
    }

    #[Test]
    public function show_displays_edit_and_delete_buttons_by_role(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open']);

        // Vlasnik otvorenog tiketa: može da izmeni, ne može da obriše.
        $this->get(route('tickets.show', $ticket))
            ->assertSee(route('tickets.edit', $ticket), false)
            ->assertDontSee('Obrisati tiket');

        // Admin: oba dugmeta.
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('tickets.show', $ticket))
            ->assertSee(route('tickets.edit', $ticket), false)
            ->assertSee('Obrisati tiket');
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

    // ---- Kartice liste (?view=) ----

    /**
     * Id-jevi tiketa koje lista prikazuje, sortirani (redosled nije bitan).
     */
    private function listedIds($response): array
    {
        return $response->viewData('tickets')->pluck('id')->sort()->values()->all();
    }

    /**
     * Po jedan tiket u svakom statusu; $agent je dodeljen svima osim otvorenom.
     *
     * @return array<string, Ticket>
     */
    private function ticketInEachStatus(?User $agent = null, ?User $reporter = null): array
    {
        $agent ??= User::factory()->agent()->create();
        $reporter ??= User::factory()->create();

        return [
            'open' => Ticket::factory()->for($reporter)->create(['status' => 'open', 'agent_id' => null]),
            'in_progress' => Ticket::factory()->for($reporter)->create(['status' => 'in_progress', 'agent_id' => $agent->id]),
            'resolved' => Ticket::factory()->for($reporter)->create(['status' => 'resolved', 'agent_id' => $agent->id]),
            'closed' => Ticket::factory()->for($reporter)->create(['status' => 'closed', 'agent_id' => $agent->id]),
        ];
    }

    #[Test]
    public function admin_by_default_sees_active_tickets_without_closed(): void
    {
        $t = $this->ticketInEachStatus();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('tickets.index'));

        $response->assertOk();
        $response->assertViewHas('view', 'active');
        $this->assertSame([$t['open']->id, $t['in_progress']->id], $this->listedIds($response));
        $response->assertDontSee($t['closed']->title);
    }

    #[Test]
    public function admin_archive_shows_resolved_and_closed(): void
    {
        $t = $this->ticketInEachStatus();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('tickets.index', ['view' => 'archive']));

        $this->assertSame([$t['resolved']->id, $t['closed']->id], $this->listedIds($response));
    }

    #[Test]
    public function admin_tabs_show_ticket_counts(): void
    {
        $this->ticketInEachStatus();
        Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('tickets.index'));

        $response->assertViewHas('tabCounts', fn ($counts) => $counts->all() === ['active' => 3, 'unassigned' => 2, 'archive' => 2]);
    }

    #[Test]
    public function agent_by_default_sees_only_own_tickets_in_progress(): void
    {
        $agent = User::factory()->agent()->create();
        $mine = $this->ticketInEachStatus($agent);
        $othersInProgress = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => User::factory()->agent()->create()->id]);

        $response = $this->actingAs($agent)->get(route('tickets.index'));

        $response->assertViewHas('view', 'mine');
        $this->assertSame([$mine['in_progress']->id], $this->listedIds($response));
        $response->assertDontSee($othersInProgress->title);
    }

    #[Test]
    public function agent_unassigned_tab_shows_only_open_tickets_without_agent(): void
    {
        $agent = User::factory()->agent()->create();
        $t = $this->ticketInEachStatus($agent);
        // Otvoren, ali već ima agenta (admin ga je dodelio): nije za preuzimanje.
        Ticket::factory()->create(['status' => 'open', 'agent_id' => $agent->id]);
        // Bez agenta, ali nije otvoren: takođe se ne prikazuje.
        Ticket::factory()->create(['status' => 'closed', 'agent_id' => null]);

        $response = $this->actingAs($agent)->get(route('tickets.index', ['view' => 'unassigned']));

        $this->assertSame([$t['open']->id], $this->listedIds($response));
    }

    #[Test]
    public function agent_archive_shows_only_tickets_they_resolved(): void
    {
        $agent = User::factory()->agent()->create();
        $mine = $this->ticketInEachStatus($agent);
        $this->ticketInEachStatus();

        $response = $this->actingAs($agent)->get(route('tickets.index', ['view' => 'archive']));

        $this->assertSame([$mine['resolved']->id, $mine['closed']->id], $this->listedIds($response));
    }

    #[Test]
    public function user_sees_own_resolved_ticket_on_default_tab_with_confirmation_label(): void
    {
        $t = $this->ticketInEachStatus(reporter: $this->user);
        $this->ticketInEachStatus();

        $response = $this->get(route('tickets.index'));

        $response->assertViewHas('view', 'mine');
        $this->assertSame([$t['open']->id, $t['in_progress']->id, $t['resolved']->id], $this->listedIds($response));
        $response->assertSee('Čeka vašu potvrdu');
    }

    #[Test]
    public function user_archive_shows_only_own_closed_tickets(): void
    {
        $t = $this->ticketInEachStatus(reporter: $this->user);
        $this->ticketInEachStatus();

        $response = $this->get(route('tickets.index', ['view' => 'archive']));

        $this->assertSame([$t['closed']->id], $this->listedIds($response));
        $response->assertDontSee('Čeka vašu potvrdu');
    }

    #[Test]
    public function user_cannot_open_unassigned_tab_and_gets_default(): void
    {
        $own = Ticket::factory()->for($this->user)->create(['status' => 'open', 'agent_id' => null]);
        $foreign = Ticket::factory()->create(['status' => 'open', 'agent_id' => null]);

        $response = $this->get(route('tickets.index', ['view' => 'unassigned']));

        $response->assertOk();
        $response->assertViewHas('view', 'mine');
        $this->assertSame([$own->id], $this->listedIds($response));
        $response->assertDontSee($foreign->title);
        $response->assertDontSee('Nedodeljeni');
    }

    #[Test]
    public function unknown_tab_falls_back_to_default(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('tickets.index', ['view' => 'nepostojeca']))
            ->assertOk()
            ->assertViewHas('view', 'active');

        $this->get(route('tickets.index', ['view' => ['niz']]))
            ->assertOk()
            ->assertViewHas('view', 'active');
    }

    #[Test]
    public function filters_work_inside_selected_tab(): void
    {
        $t = $this->ticketInEachStatus();
        $t['closed']->update(['title' => 'Zatvoren projektor', 'priority' => 'high']);
        Ticket::factory()->create(['status' => 'resolved', 'title' => 'Rešen projektor', 'priority' => 'low']);
        Ticket::factory()->create(['status' => 'open', 'title' => 'Otvoren projektor', 'priority' => 'high']);
        $this->actingAs(User::factory()->admin()->create());

        // Pretraga ne "curi" van kartice: otvoren projektor nije u Arhivi.
        $this->assertCount(2, $this->get(route('tickets.index', ['view' => 'archive', 'q' => 'projektor']))->viewData('tickets'));

        $response = $this->get(route('tickets.index', ['view' => 'archive', 'q' => 'projektor', 'priority' => 'high']));
        $this->assertSame([$t['closed']->id], $this->listedIds($response));

        $response = $this->get(route('tickets.index', ['view' => 'archive', 'status' => 'closed']));
        $this->assertSame([$t['closed']->id], $this->listedIds($response));

        // Status koji ne pripada kartici se ignoriše (ne prazni listu niti izlazi iz kartice).
        $response = $this->get(route('tickets.index', ['view' => 'archive', 'status' => 'open']));
        $response->assertViewHas('filters', fn ($filters) => $filters['status'] === null);
        $this->assertCount(3, $response->viewData('tickets'));
    }

    #[Test]
    public function menu_label_depends_on_role(): void
    {
        // Tekst linka u meniju (bez okolnih razmaka iz Blade šablona).
        $menuLink = fn ($response) => preg_match('#href="'.preg_quote(route('tickets.index'), '#').'"[^>]*>\s*([^<\s][^<]*?)\s*<#', $response->getContent(), $m) ? $m[1] : null;

        $this->assertSame('Moji tiketi', $menuLink($this->get(route('profile.edit'))));
        $this->assertSame('Tiketi', $menuLink($this->actingAs(User::factory()->agent()->create())->get(route('profile.edit'))));
        $this->assertSame('Tiketi', $menuLink($this->actingAs(User::factory()->admin()->create())->get(route('profile.edit'))));
    }

    // ---- Vraćanje tiketa u "Nedodeljeni" ----

    #[Test]
    public function assigned_agent_releases_ticket_and_another_agent_claims_it(): void
    {
        $agent = User::factory()->agent()->create();
        $otherAgent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $this->actingAs($agent)
            ->patch(route('tickets.release', $ticket), ['reason' => 'Potreban je rezervni deo koji nemamo.'])
            ->assertRedirect(route('tickets.index', ['view' => 'unassigned']))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->agent_id);
        $this->assertDatabaseHas('comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'body' => 'Tiket je vraćen među nedodeljene. Razlog: Potreban je rezervni deo koji nemamo.',
        ]);

        // Nestaje sa agentove kartice "Moji tiketi", a pojavljuje se drugom agentu u "Nedodeljenim".
        $this->assertSame([], $this->listedIds($this->actingAs($agent)->get(route('tickets.index'))));
        $this->assertSame([$ticket->id], $this->listedIds($this->actingAs($otherAgent)->get(route('tickets.index', ['view' => 'unassigned']))));

        $this->actingAs($otherAgent)->patch(route('tickets.claim', $ticket))->assertSessionHas('success');
        $this->assertSame($otherAgent->id, $ticket->fresh()->agent_id);
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    #[Test]
    public function release_requires_reason(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $this->actingAs($agent)
            ->patch(route('tickets.release', $ticket), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame($agent->id, $ticket->fresh()->agent_id);
        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function other_agent_and_owner_cannot_release_ticket(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'in_progress', 'agent_id' => $agent->id]);
        $payload = ['reason' => 'Pokušaj tuđeg vraćanja.'];

        $this->actingAs(User::factory()->agent()->create())->patch(route('tickets.release', $ticket), $payload)->assertForbidden();
        $this->actingAs($this->user)->patch(route('tickets.release', $ticket), $payload)->assertForbidden();

        $this->assertSame($agent->id, $ticket->fresh()->agent_id);
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    #[Test]
    public function resolved_ticket_cannot_be_released(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'resolved', 'agent_id' => $agent->id]);

        $this->actingAs($agent)
            ->patch(route('tickets.release', $ticket), ['reason' => 'Ipak ne mogu.'])
            ->assertForbidden();

        $this->assertSame('resolved', $ticket->fresh()->status);
    }

    #[Test]
    public function release_button_is_shown_only_to_assigned_agent(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'in_progress', 'agent_id' => $agent->id]);

        $this->actingAs($agent)->get(route('tickets.show', $ticket))->assertSee('Vrati u Nedodeljene');
        $this->actingAs(User::factory()->agent()->create())->get(route('tickets.show', $ticket))->assertDontSee('Vrati u Nedodeljene');
        $this->actingAs($this->user)->get(route('tickets.show', $ticket))->assertDontSee('Vrati u Nedodeljene');
    }

    // ---- Agent otvara tiket u ime korisnika ----

    /**
     * Ispravni podaci za novi tiket, uz dodatna polja.
     */
    private function ticketPayload(array $extra = []): array
    {
        return [
            'title' => 'Ne radi projektor u sali 3',
            'description' => 'Korisnik je javio telefonom.',
            'priority' => 'high',
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            ...$extra,
        ];
    }

    #[Test]
    public function agent_opens_ticket_on_behalf_of_user(): void
    {
        $agent = User::factory()->agent()->create();
        $reporter = User::factory()->create(['name' => 'Ana Anić']);

        $response = $this->actingAs($agent)->post(route('tickets.store'), $this->ticketPayload(['user_id' => $reporter->id]));

        $ticket = Ticket::sole();
        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success', 'Tiket je otvoren za korisnika Ana Anić i dodeljen vama.');
        $this->assertSame($reporter->id, $ticket->user_id);
        $this->assertSame($agent->id, $ticket->agent_id);
        $this->assertSame('in_progress', $ticket->status);

        // U detaljima se vidi ko je prijavio kvar i kome je dodeljen.
        $this->actingAs($agent)->get(route('tickets.show', $ticket))
            ->assertSeeInOrder(['Prijavio/la', 'Ana Anić', 'Dodeljeno', $agent->name]);
    }

    #[Test]
    public function agent_without_user_id_gets_validation_error(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->post(route('tickets.store'), $this->ticketPayload())
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    #[Test]
    public function agent_cannot_choose_agent_admin_or_missing_user_as_reporter(): void
    {
        $agent = User::factory()->agent()->create();
        $this->actingAs($agent);

        foreach ([$agent->id, User::factory()->agent()->create()->id, User::factory()->admin()->create()->id, 99999] as $userId) {
            $this->post(route('tickets.store'), $this->ticketPayload(['user_id' => $userId]))
                ->assertSessionHasErrors('user_id');
        }

        $this->assertDatabaseCount('tickets', 0);
    }

    #[Test]
    public function regular_user_and_admin_cannot_send_user_id(): void
    {
        $otherUser = User::factory()->create();

        $this->post(route('tickets.store'), $this->ticketPayload(['user_id' => $otherUser->id]))
            ->assertSessionHasErrors('user_id');

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('tickets.store'), $this->ticketPayload(['user_id' => $otherUser->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    #[Test]
    public function user_sees_ticket_opened_by_agent_in_my_tickets(): void
    {
        $agent = User::factory()->agent()->create();
        $this->actingAs($agent)->post(route('tickets.store'), $this->ticketPayload(['user_id' => $this->user->id]));
        $ticket = Ticket::sole();

        $response = $this->actingAs($this->user)->get(route('tickets.index'));

        $response->assertViewHas('view', 'mine');
        $this->assertSame([$ticket->id], $this->listedIds($response));
        $this->get(route('tickets.show', $ticket))->assertOk();
    }

    #[Test]
    public function reporter_list_is_shown_only_to_agent(): void
    {
        $reporter = User::factory()->create(['name' => 'Ana Anić', 'email' => 'ana@helpdesk.test']);
        $otherAgent = User::factory()->agent()->create(['email' => 'drugi.agent@helpdesk.test']);

        $this->actingAs(User::factory()->agent()->create())->get(route('tickets.create'))
            ->assertSee('Korisnik koji prijavljuje kvar')
            ->assertSee('Ana Anić – ana@helpdesk.test')
            ->assertDontSee($otherAgent->email);

        $this->actingAs($this->user)->get(route('tickets.create'))
            ->assertDontSee('Korisnik koji prijavljuje kvar')
            ->assertDontSee('ana@helpdesk.test')
            ->assertViewHas('reporters', fn ($reporters) => $reporters->isEmpty());
    }

    // ---- Brisanje tiketa sa komentarima i prilogom ----

    #[Test]
    public function admin_deletes_ticket_with_comments_and_attachment(): void
    {
        Storage::fake();
        Storage::put('attachments/kvar.jpg', 'slika');
        $ticket = Ticket::factory()->create(['attachment_path' => 'attachments/kvar.jpg']);
        $comments = Comment::factory()->count(2)->create(['ticket_id' => $ticket->id]);
        $otherComment = Comment::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('tickets.destroy', $ticket))
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($ticket);
        $comments->each(fn ($comment) => $this->assertModelMissing($comment));
        Storage::assertMissing('attachments/kvar.jpg');
        // Komentari drugih tiketa ostaju.
        $this->assertModelExists($otherComment);
    }

    #[Test]
    public function failed_ticket_delete_keeps_comments_and_attachment(): void
    {
        Storage::fake();
        Storage::put('attachments/kvar.jpg', 'slika');
        $ticket = Ticket::factory()->create(['attachment_path' => 'attachments/kvar.jpg']);
        $comment = Comment::factory()->create(['ticket_id' => $ticket->id]);

        // Simulira grešku baze posle brisanja komentara: transakcija mora sve da vrati.
        Ticket::deleted(fn () => throw new \RuntimeException('Greška baze'));

        try {
            DB::transaction(fn () => $ticket->delete());
            $this->fail('Očekivan je izuzetak.');
        } catch (\RuntimeException) {
            // očekivano
        }

        $this->assertModelExists($ticket);
        $this->assertModelExists($comment);
        Storage::assertExists('attachments/kvar.jpg');
    }
}
