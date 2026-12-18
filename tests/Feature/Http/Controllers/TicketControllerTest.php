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
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see TicketController
 */
final class TicketControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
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
        $tickets = Ticket::factory()->count(3)->create();

        $response = $this->get(route('tickets.index'));

        $response->assertOk();
        $response->assertViewIs('ticket.index');
        $response->assertViewHas('tickets', $tickets);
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
        $status = fake()->randomElement(['open', 'in_progress', 'resolved', 'closed']);
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->post(route('tickets.store'), [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
        ]);

        $tickets = Ticket::query()
            ->where('title', $title)
            ->where('description', $description)
            ->where('priority', $priority)
            ->where('status', $status)
            ->where('user_id', $user->id)
            ->where('category_id', $category->id)
            ->where('location_id', $location->id)
            ->get();
        $this->assertCount(1, $tickets);
        $ticket = $tickets->first();

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('ticket.id', $ticket->id);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk();
        $response->assertViewIs('ticket.show');
        $response->assertViewHas('ticket', $ticket);
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $ticket = Ticket::factory()->create();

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
        $ticket = Ticket::factory()->create();

        $response = $this->delete(route('tickets.destroy', $ticket));

        $response->assertRedirect(route('tickets.index'));

        $this->assertModelMissing($ticket);
    }
}
