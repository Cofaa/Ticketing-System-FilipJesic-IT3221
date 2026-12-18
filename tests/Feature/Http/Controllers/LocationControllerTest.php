<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\LocationController;
use App\Http\Requests\LocationStoreRequest;
use App\Http\Requests\LocationUpdateRequest;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see LocationController
 */
final class LocationControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Kategorije i lokacije menja samo admin (Gate 'admin', middleware can:admin).
        $this->actingAs(User::factory()->admin()->create());
    }

    #[Test]
    public function index_displays_view(): void
    {
        $locations = Location::factory()->count(3)->create();

        $response = $this->get(route('locations.index'));

        $response->assertOk();
        $response->assertViewIs('location.index');
        // Lista je sortirana po nazivu, pa se porede id-jevi bez obzira na redosled.
        $response->assertViewHas('locations', fn ($viewLocations) => $viewLocations->pluck('id')->sort()->values()->all() === $locations->pluck('id')->sort()->values()->all());
    }

    #[Test]
    public function create_displays_view(): void
    {
        $response = $this->get(route('locations.create'));

        $response->assertOk();
        $response->assertViewIs('location.create');
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            LocationController::class,
            'store',
            LocationStoreRequest::class
        );
    }

    #[Test]
    public function store_saves_and_redirects(): void
    {
        $name = fake()->name();
        $building = fake()->word();

        $response = $this->post(route('locations.store'), [
            'name' => $name,
            'building' => $building,
        ]);

        $locations = Location::query()
            ->where('name', $name)
            ->where('building', $building)
            ->get();
        $this->assertCount(1, $locations);
        $location = $locations->first();

        $response->assertRedirect(route('locations.index'));
        $response->assertSessionHas('location.id', $location->id);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $location = Location::factory()->create();

        $response = $this->get(route('locations.show', $location));

        $response->assertOk();
        $response->assertViewIs('location.show');
        $response->assertViewHas('location', $location);
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $location = Location::factory()->create();

        $response = $this->get(route('locations.edit', $location));

        $response->assertOk();
        $response->assertViewIs('location.edit');
        $response->assertViewHas('location', $location);
    }

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            LocationController::class,
            'update',
            LocationUpdateRequest::class
        );
    }

    #[Test]
    public function update_redirects(): void
    {
        $location = Location::factory()->create();
        $name = fake()->name();
        $building = fake()->word();

        $response = $this->put(route('locations.update', $location), [
            'name' => $name,
            'building' => $building,
        ]);

        $location->refresh();

        $response->assertRedirect(route('locations.index'));
        $response->assertSessionHas('location.id', $location->id);

        $this->assertEquals($name, $location->name);
        $this->assertEquals($building, $location->building);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $location = Location::factory()->create();

        $response = $this->delete(route('locations.destroy', $location));

        $response->assertRedirect(route('locations.index'));

        $this->assertModelMissing($location);
    }

    // ---- UC4: upravljanje lokacijama (admin) ----

    #[Test]
    public function admin_cannot_delete_location_that_has_tickets(): void
    {
        $location = Location::factory()->create();
        Ticket::factory()->create(['location_id' => $location->id]);

        $response = $this->delete(route('locations.destroy', $location));

        $response->assertRedirect(route('locations.index'));
        $response->assertSessionHas('error', 'Ne može se obrisati – postoje tiketi na ovoj lokaciji.');
        $this->assertModelExists($location);
    }

    #[Test]
    public function floor_is_optional_but_must_be_integer(): void
    {
        $this->post(route('locations.store'), ['name' => 'Laboratorija', 'building' => 'Zgrada C'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('locations', ['name' => 'Laboratorija', 'floor' => null]);

        $this->post(route('locations.store'), ['name' => 'Sala', 'building' => 'Zgrada C', 'floor' => '2.5'])
            ->assertSessionHasErrors('floor');
        $this->post(route('locations.store'), ['name' => '', 'building' => ''])
            ->assertSessionHasErrors(['name', 'building']);
    }
}
