<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/karte')->assertRedirect('/login');
        $this->get('/karte/daten')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Anmelden');
    }

    public function test_registration_always_creates_an_employee(): void
    {
        $this->post('/register', [
            'name' => 'Test', 'email' => 'test@fod.test', 'role' => 'manager',
            'password' => 'geheim123', 'password_confirmation' => 'geheim123',
        ])->assertRedirect('/karte');

        $this->assertSame(UserRole::Employee, User::sole()->role);
        $this->assertAuthenticated();
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/karte');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
