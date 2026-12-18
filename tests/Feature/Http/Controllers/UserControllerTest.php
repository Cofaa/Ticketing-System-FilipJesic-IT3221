<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\UserController;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see UserController
 */
final class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    #[Test]
    public function admin_sees_user_list_and_menu_link(): void
    {
        User::factory()->agent()->create(['name' => 'Agent Petrović']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Agent Petrović')
            ->assertSee('href="'.route('users.index').'"', false);
    }

    #[Test]
    public function admin_creates_agent_who_can_log_in(): void
    {
        $response = $this->post(route('users.store'), [
            'name' => 'Nova Agentkinja',
            'email' => 'agent2@helpdesk.test',
            'role' => User::ROLE_AGENT,
            'password' => 'tajna-lozinka-123',
            'password_confirmation' => 'tajna-lozinka-123',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHasNoErrors();

        $agent = User::where('email', 'agent2@helpdesk.test')->sole();
        $this->assertSame(User::ROLE_AGENT, $agent->role);
        // Lozinka je u bazi hešovana (cast 'hashed'), ne kao čist tekst.
        $this->assertNotSame('tajna-lozinka-123', $agent->password);
        $this->assertTrue(Hash::check('tajna-lozinka-123', $agent->password));

        // Admin se odjavljuje, a novi agent se prijavljuje kroz login formu.
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'agent2@helpdesk.test', 'password' => 'tajna-lozinka-123'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($agent);
    }

    #[Test]
    public function store_validates_required_fields_unique_email_and_password(): void
    {
        $this->post(route('users.store'), [
            'name' => '',
            'email' => $this->admin->email,
            'role' => 'superadmin',
            'password' => 'kratka',
            'password_confirmation' => 'druga',
        ])->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function update_without_password_keeps_old_password(): void
    {
        $user = User::factory()->create(['email' => 'stari@helpdesk.test']);
        $oldHash = $user->password;

        $this->put(route('users.update', $user), [
            'name' => 'Novo Ime',
            'email' => 'stari@helpdesk.test',
            'role' => User::ROLE_AGENT,
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Novo Ime', $user->name);
        $this->assertSame(User::ROLE_AGENT, $user->role);
        $this->assertSame($oldHash, $user->password);
    }

    #[Test]
    public function update_with_password_changes_it(): void
    {
        $user = User::factory()->create();

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'password' => 'nova-lozinka-456',
            'password_confirmation' => 'nova-lozinka-456',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nova-lozinka-456', $user->fresh()->password));
    }

    #[Test]
    public function admin_cannot_change_own_role(): void
    {
        $this->put(route('users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => User::ROLE_USER,
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMIN, $this->admin->fresh()->role);
    }

    #[Test]
    public function admin_can_edit_own_name(): void
    {
        $this->put(route('users.update', $this->admin), [
            'name' => 'Glavni Admin',
            'email' => $this->admin->email,
            'role' => User::ROLE_ADMIN,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Glavni Admin', $this->admin->fresh()->name);
    }

    #[Test]
    public function admin_cannot_delete_self(): void
    {
        $response = $this->delete(route('users.destroy', $this->admin));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('error', 'Ne možete obrisati sopstveni nalog.');
        $this->assertModelExists($this->admin);
    }

    #[Test]
    public function user_with_tickets_cannot_be_deleted(): void
    {
        $reporter = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $commenter = User::factory()->create();
        $ticket = Ticket::factory()->for($reporter)->create(['agent_id' => $agent->id]);
        Comment::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $commenter->id]);

        foreach ([$reporter, $agent, $commenter] as $user) {
            $this->delete(route('users.destroy', $user))
                ->assertRedirect(route('users.index'))
                ->assertSessionHas('error', 'Ne može se obrisati – korisnik ima tikete ili komentare.');
            $this->assertModelExists($user);
        }
    }

    #[Test]
    public function user_without_tickets_is_deleted_with_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('api');

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[Test]
    public function regular_user_gets_403_and_does_not_see_menu_link(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/users')->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->delete(route('users.destroy', $this->admin))->assertForbidden();

        $this->get(route('tickets.index'))->assertDontSee('href="'.route('users.index').'"', false);
    }

    #[Test]
    public function agent_gets_403_on_users(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->get('/users')
            ->assertForbidden();
    }
}
