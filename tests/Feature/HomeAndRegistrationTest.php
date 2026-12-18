<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class HomeAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_is_redirected_from_home_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    #[Test]
    public function authenticated_user_is_redirected_from_home_to_tickets(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('tickets.index'));
    }

    #[Test]
    public function registration_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Napadač',
            'email' => 'novi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'novi@example.com']);
        $this->assertGuest();
    }

    #[Test]
    public function login_page_has_no_register_link(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('/register');
    }
}
