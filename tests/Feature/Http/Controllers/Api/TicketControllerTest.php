<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Http\Controllers\Api\TicketController;
use App\Http\Requests\Api\TicketStoreRequest;
use App\Http\Requests\Api\TicketUpdateRequest;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JMac\Testing\Traits\AdditionalAssertions;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * REST API /api/tickets, zaštićen Sanctum tokenom.
 *
 * Većina testova koristi Sanctum::actingAs($user): korisnik je "prijavljen"
 * za sanctum guard bez pravog tokena u bazi i bez Authorization zaglavlja.
 * Tako test proverava samo logiku endpoint-a (pravila, JSON, status kodove).
 * Pravi tokeni se koriste samo u testovima za login i logout, jer je tu
 * izdavanje i brisanje tokena upravo ono što se testira.
 *
 * @see TicketController
 */
final class TicketControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email' => 'korisnik@helpdesk.test']);
    }

    // ---- Autentifikacija ----

    #[Test]
    public function tickets_without_token_return_401(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
        $this->postJson('/api/tickets', [])->assertUnauthorized();
    }

    #[Test]
    public function tickets_with_invalid_token_return_401(): void
    {
        $this->withToken('1|nepostojeci-token')->getJson('/api/tickets')->assertUnauthorized();
    }

    #[Test]
    public function login_with_valid_credentials_returns_token_that_works(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'korisnik@helpdesk.test',
            'password' => 'password',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']]);
        $response->assertJsonPath('user.id', $this->user->id);
        $this->assertCount(1, $this->user->tokens);

        $this->withToken($response->json('token'))->getJson('/api/tickets')->assertOk();
    }

    #[Test]
    public function login_with_wrong_password_returns_422(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'korisnik@helpdesk.test',
            'password' => 'pogresna-lozinka',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('email');
        $this->assertCount(0, $this->user->tokens);
    }

    #[Test]
    public function logout_deletes_current_token(): void
    {
        $token = $this->user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertCount(0, $this->user->fresh()->tokens);

        // Auth guard pamti korisnika između zahteva u istom testu; resetujemo ga.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/tickets')->assertUnauthorized();
    }

    // ---- index ----

    #[Test]
    public function user_sees_only_own_tickets(): void
    {
        $own = Ticket::factory()->count(2)->for($this->user)->create();
        Ticket::factory()->create();
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tickets');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing($own->pluck('id')->all(), collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function agent_sees_all_tickets(): void
    {
        Ticket::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->agent()->create());

        $this->getJson('/api/tickets')->assertOk()->assertJsonCount(3, 'data');
    }

    #[Test]
    public function resource_contains_names_not_only_ids(): void
    {
        $category = Category::factory()->create(['name' => 'Mreža']);
        $location = Location::factory()->create(['name' => 'Biblioteka', 'building' => 'Zgrada B', 'floor' => 0]);
        Ticket::factory()->for($this->user)->create(['category_id' => $category->id, 'location_id' => $location->id]);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/tickets')
            ->assertJsonPath('data.0.category.name', 'Mreža')
            ->assertJsonPath('data.0.location.name', 'Biblioteka')
            ->assertJsonPath('data.0.location.label', 'Biblioteka, prizemlje')
            ->assertJsonPath('data.0.reporter.name', $this->user->name);
    }

    // ---- store ----

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(TicketController::class, 'store', TicketStoreRequest::class);
    }

    #[Test]
    public function store_ignores_user_id_status_and_agent_id_from_request(): void
    {
        $otherUser = User::factory()->create();
        $agent = User::factory()->agent()->create();
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/tickets', [
            'title' => 'Ne radi štampač',
            'description' => 'Zaglavljuje papir.',
            'priority' => 'high',
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'user_id' => $otherUser->id,
            'status' => 'closed',
            'agent_id' => $agent->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'Ne radi štampač');
        $response->assertJsonPath('data.user_id', $this->user->id);
        $response->assertJsonPath('data.status', 'open');
        $response->assertJsonPath('data.agent_id', null);

        $ticket = Ticket::sole();
        $this->assertEquals($this->user->id, $ticket->user_id);
        $this->assertEquals('open', $ticket->status);
        $this->assertNull($ticket->agent_id);
    }

    #[Test]
    public function store_validates_input(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/tickets', ['priority' => 'urgent'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'priority', 'category_id', 'location_id']);
    }

    // ---- show ----

    #[Test]
    public function show_returns_own_ticket(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create();
        Sanctum::actingAs($this->user);

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.number', $ticket->number);
    }

    #[Test]
    public function show_returns_403_for_other_users_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($this->user);

        $this->getJson("/api/tickets/{$ticket->id}")->assertForbidden();
    }

    // ---- update ----

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(TicketController::class, 'update', TicketUpdateRequest::class);
    }

    #[Test]
    public function owner_updates_open_ticket_but_cannot_change_status(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'open', 'title' => 'Stari naslov']);
        Sanctum::actingAs($this->user);

        $response = $this->patchJson("/api/tickets/{$ticket->id}", [
            'title' => 'Novi naslov',
            'status' => 'closed',
        ]);

        $response->assertOk();
        $ticket->refresh();
        $this->assertEquals('Novi naslov', $ticket->title);
        $this->assertEquals('open', $ticket->status);
    }

    #[Test]
    public function owner_cannot_update_ticket_in_progress(): void
    {
        $ticket = Ticket::factory()->for($this->user)->create(['status' => 'in_progress']);
        Sanctum::actingAs($this->user);

        $this->patchJson("/api/tickets/{$ticket->id}", ['title' => 'Novi naslov'])->assertForbidden();
    }

    // ---- destroy ----

    #[Test]
    public function user_gets_403_when_deleting_other_users_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($this->user);

        $this->deleteJson("/api/tickets/{$ticket->id}")->assertForbidden();
        $this->assertModelExists($ticket);
    }

    #[Test]
    public function admin_deletes_ticket_and_gets_204(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/tickets/{$ticket->id}")->assertNoContent();
        $this->assertModelMissing($ticket);
    }

    #[Test]
    public function admin_deletes_ticket_with_comments_and_gets_204(): void
    {
        $ticket = Ticket::factory()->create();
        $comment = Comment::factory()->create(['ticket_id' => $ticket->id]);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/tickets/{$ticket->id}")->assertNoContent();

        $this->assertModelMissing($ticket);
        $this->assertModelMissing($comment);
    }
}
