<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Http\Controllers\Api\TicketController;
use App\Http\Requests\Api\TicketStoreRequest;
use App\Http\Requests\Api\TicketUpdateRequest;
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

    #[Test]
    public function index_behaves_as_expected(): void
    {
        $tickets = Ticket::factory()->count(3)->create();

        $response = $this->get(route('api.tickets.index'));

        $response->assertOk();
        $response->assertJsonStructure([]);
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
    public function store_saves(): void
    {
        $title = fake()->sentence(4);
        $description = fake()->text();
        $priority = fake()->randomElement(['low', 'medium', 'high']);
        $status = fake()->randomElement(['open', 'in_progress', 'resolved', 'closed']);
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->post(route('api.tickets.store'), [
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

        $response->assertCreated();
        $response->assertJsonStructure([]);
    }

    #[Test]
    public function show_behaves_as_expected(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->get(route('api.tickets.show', $ticket));

        $response->assertOk();
        $response->assertJsonStructure([]);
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
    public function update_behaves_as_expected(): void
    {
        $ticket = Ticket::factory()->create();
        $title = fake()->sentence(4);
        $description = fake()->text();
        $priority = fake()->randomElement(['low', 'medium', 'high']);
        $status = fake()->randomElement(['open', 'in_progress', 'resolved', 'closed']);
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $response = $this->put(route('api.tickets.update', $ticket), [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
        ]);

        $ticket->refresh();

        $response->assertOk();
        $response->assertJsonStructure([]);

        $this->assertEquals($title, $ticket->title);
        $this->assertEquals($description, $ticket->description);
        $this->assertEquals($priority, $ticket->priority);
        $this->assertEquals($status, $ticket->status);
        $this->assertEquals($user->id, $ticket->user_id);
        $this->assertEquals($category->id, $ticket->category_id);
        $this->assertEquals($location->id, $ticket->location_id);
    }

    #[Test]
    public function destroy_deletes_and_responds_with(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->delete(route('api.tickets.destroy', $ticket));

        $response->assertNoContent();

        $this->assertModelMissing($ticket);
    }
}
