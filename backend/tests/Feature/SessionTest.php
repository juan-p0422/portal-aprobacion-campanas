<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_user_or_campaigns(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->getJson('/api/campaigns')->assertUnauthorized();
        $this->getJson('/api/campaigns/1')->assertUnauthorized();
        $this->getJson('/api/user', ['Authorization' => 'Bearer invalid-test-token'])->assertUnauthorized();
    }

    public function test_login_me_and_logout_use_a_session_without_exposing_password(): void
    {
        $user = User::factory()->create(['password' => 'Testing-Password-123!']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Testing-Password-123!', 'role' => 'agency'])
            ->assertOk()->assertJsonPath('role', User::CLIENT)->assertJsonMissingPath('password');
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id)->assertJsonMissingPath('remember_token');
        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
        // Cada petición HTTP real reconstruye el guard; la suite comparte la aplicación.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_invalid_credentials_and_missing_fields_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrect'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => 'unknown@example.test', 'password' => 'incorrect'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'unknown@example.test', 'password' => 'incorrect'])
            ->assertStatus(429);
    }

    public function test_csrf_cookie_is_available_and_login_without_token_is_rejected(): void
    {
        // Laravel omite CSRF en testing; este caso lo activa para comprobar el middleware real.
        $this->app->instance('env', 'local');
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->postJson('/api/login', ['email' => 'unknown@example.test', 'password' => 'incorrect'])
            ->assertStatus(419);
    }

    public function test_logout_requires_csrf_even_with_an_authenticated_session(): void
    {
        $this->actingAs(User::factory()->create());
        $this->app->instance('env', 'local');
        $this->postJson('/api/logout')->assertStatus(419);
    }
}
