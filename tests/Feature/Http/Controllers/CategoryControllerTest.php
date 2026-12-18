<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\CategoryController;
use App\Http\Requests\CategoryStoreRequest;
use App\Http\Requests\CategoryUpdateRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see CategoryController
 */
final class CategoryControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Kategorije i lokacije menja samo admin (Gate 'admin', middleware can:admin).
        $this->actingAs(User::factory()->admin()->create());
    }

    #[Test]
    public function regular_user_gets_403_on_categories(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/categories');

        $response->assertForbidden();
    }

    #[Test]
    public function index_displays_view(): void
    {
        $categories = Category::factory()->count(3)->create();

        $response = $this->get(route('categories.index'));

        $response->assertOk();
        $response->assertViewIs('category.index');
        // Lista je sortirana po nazivu, pa se porede id-jevi bez obzira na redosled.
        $response->assertViewHas('categories', fn ($viewCategories) => $viewCategories->pluck('id')->sort()->values()->all() === $categories->pluck('id')->sort()->values()->all());
    }

    #[Test]
    public function create_displays_view(): void
    {
        $response = $this->get(route('categories.create'));

        $response->assertOk();
        $response->assertViewIs('category.create');
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            CategoryController::class,
            'store',
            CategoryStoreRequest::class
        );
    }

    #[Test]
    public function store_saves_and_redirects(): void
    {
        $name = fake()->name();

        $response = $this->post(route('categories.store'), [
            'name' => $name,
        ]);

        $categories = Category::query()
            ->where('name', $name)
            ->get();
        $this->assertCount(1, $categories);
        $category = $categories->first();

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('category.id', $category->id);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('categories.show', $category));

        $response->assertOk();
        $response->assertViewIs('category.show');
        $response->assertViewHas('category', $category);
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('categories.edit', $category));

        $response->assertOk();
        $response->assertViewIs('category.edit');
        $response->assertViewHas('category', $category);
    }

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            CategoryController::class,
            'update',
            CategoryUpdateRequest::class
        );
    }

    #[Test]
    public function update_redirects(): void
    {
        $category = Category::factory()->create();
        $name = fake()->name();

        $response = $this->put(route('categories.update', $category), [
            'name' => $name,
        ]);

        $category->refresh();

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('category.id', $category->id);

        $this->assertEquals($name, $category->name);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $category = Category::factory()->create();

        $response = $this->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
    }

    // ---- UC4: upravljanje kategorijama (admin) ----

    #[Test]
    public function admin_sees_category_list_with_ticket_counts(): void
    {
        $network = Category::factory()->create(['name' => 'Mreža']);
        Category::factory()->create(['name' => 'Softver']);
        Ticket::factory()->count(2)->create(['category_id' => $network->id]);

        $response = $this->get(route('categories.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Mreža', 'Softver']);
        $response->assertViewHas('categories', fn ($categories) => $categories->firstWhere('name', 'Mreža')->tickets_count === 2);
    }

    #[Test]
    public function admin_cannot_delete_category_that_has_tickets(): void
    {
        $category = Category::factory()->create();
        Ticket::factory()->create(['category_id' => $category->id]);

        $response = $this->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('error', 'Ne može se obrisati – postoje tiketi u ovoj kategoriji.');
        $this->assertModelExists($category);
    }

    #[Test]
    public function regular_user_does_not_see_admin_links_and_gets_403_on_create(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tickets.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('categories.index').'"', false)
            ->assertDontSee('href="'.route('locations.index').'"', false);

        $this->actingAs($user)->get('/categories/create')->assertForbidden();
    }

    #[Test]
    public function admin_sees_admin_links_in_menu(): void
    {
        $this->get(route('tickets.index'))
            ->assertSee('href="'.route('categories.index').'"', false)
            ->assertSee('href="'.route('locations.index').'"', false);
    }

    #[Test]
    public function update_keeps_own_name_but_rejects_name_of_other_category(): void
    {
        $category = Category::factory()->create(['name' => 'Mreža']);
        Category::factory()->create(['name' => 'Softver']);

        $this->put(route('categories.update', $category), ['name' => 'Mreža', 'description' => 'Novi opis'])
            ->assertSessionHasNoErrors();
        $this->assertEquals('Novi opis', $category->fresh()->description);

        $this->put(route('categories.update', $category), ['name' => 'Softver'])
            ->assertSessionHasErrors('name');
        $this->assertEquals('Mreža', $category->fresh()->name);
    }

    #[Test]
    public function invalid_form_returns_errors_and_old_input(): void
    {
        $response = $this->from(route('categories.create'))
            ->post(route('categories.store'), ['name' => '', 'description' => 'Opis koji treba da ostane']);

        $response->assertRedirect(route('categories.create'));
        // Bez assertSessionHasErrors(): on u testu menja greške u sesiji, pa ih
        // sledeći zahtev ne bi video. Prikazana poruka ionako dokazuje grešku.
        $this->assertDatabaseCount('categories', 0);

        $this->get(route('categories.create'))
            ->assertSee('Opis koji treba da ostane')
            // Poruka iz @error('name'); Laravel poruke su za sada na engleskom.
            ->assertSee('The naziv field is required.');
    }
}
