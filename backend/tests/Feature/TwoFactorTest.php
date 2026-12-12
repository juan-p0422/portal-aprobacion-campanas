<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Como Vite: Sanctum debe reconocer el origen para iniciar la sesión de la API.
        config(['sanctum.stateful' => ['127.0.0.1:5173']]);
        $this->withHeaders(['Origin' => 'http://127.0.0.1:5173']);
    }

    private function agency(): User
    {
        return User::factory()->create(['role' => User::AGENCY, 'password' => 'Testing-Password-123!']);
    }

    private function enabledAgency(): User
    {
        $user = $this->agency();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    private function code(User $user): string
    {
        // Solo la librería genera TOTP. El secreto aleatorio nunca se imprime ni se guarda en archivos.
        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
    }

    private function incorrectCode(User $user): string
    {
        $engine = app(Google2FA::class);
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        for ($number = 0; $number < 100; $number++) {
            $code = str_pad((string) $number, 6, '0', STR_PAD_LEFT);
            if (! $engine->verifyKey($secret, $code)) {
                return $code;
            }
        }
        throw new \RuntimeException('No se pudo preparar el caso negativo.');
    }

    private function passwordLogin(User $user): void
    {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Testing-Password-123!'])
            ->assertOk()->assertJsonPath('two_factor', true);
    }

    private function logout(): void
    {
        $this->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
    }

    public function test_pending_login_cannot_access_routes_and_wrong_code_is_rejected(): void
    {
        $user = $this->enabledAgency();
        $this->passwordLogin($user);
        $this->assertGuest('web');
        foreach (['/api/user', '/api/clients', '/api/campaigns', '/api/campaigns/1'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $this->postJson('/api/campaigns', [])->assertUnauthorized();
        $this->postJson('/api/two-factor-challenge', ['code' => $this->incorrectCode($user)])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertGuest('web');
        $this->postJson('/api/two-factor-challenge', ['code' => $this->code($user)])
            ->assertOk()->assertJsonPath('two_factor_verified', true)
            ->assertJsonMissingPath('two_factor_secret')->assertJsonMissingPath('two_factor_recovery_codes');
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/campaigns')->assertOk();
    }

    public function test_activation_requires_password_and_valid_code_before_campaign_access(): void
    {
        $user = $this->agency();
        $this->actingAs($user);
        $this->postJson('/api/two-factor')->assertStatus(423);
        $this->postJson('/api/confirm-password', ['password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/api/confirm-password', ['password' => 'Testing-Password-123!'])->assertSuccessful();
        $this->postJson('/api/two-factor')->assertOk()->assertJsonPath('two_factor_setup_pending', true);
        $user->refresh();
        $this->assertTrue($user->two_factor_secret !== Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
        // No usar assertJsonPath con el SVG: podría imprimir el secreto en un fallo.
        $response = $this->getJson('/api/two-factor/qr-code')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertTrue(is_string($response->json('svg')));
        $this->getJson('/api/campaigns')->assertStatus(423);
        $this->getJson('/api/two-factor/recovery-codes')->assertStatus(423);
        $this->postJson('/api/two-factor/confirm', ['code' => $this->incorrectCode($user)])->assertUnprocessable();
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->postJson('/api/two-factor/confirm', ['code' => $this->code($user)])
            ->assertOk()->assertJsonPath('two_factor_enabled', true)->assertJsonPath('two_factor_verified', true);
        $this->getJson('/api/campaigns')->assertOk();
    }

    public function test_recovery_code_is_consumed_and_cannot_be_reused(): void
    {
        $user = $this->enabledAgency();
        $recovery = $user->recoveryCodes()[0];
        $this->passwordLogin($user);
        $this->postJson('/api/two-factor-challenge', ['recovery_code' => $recovery])->assertOk();
        $this->assertFalse(in_array($recovery, $user->fresh()->recoveryCodes(), true));
        $this->logout();
        $this->passwordLogin($user);
        $this->postJson('/api/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_clients_cannot_manage_two_factor_and_pending_setup_can_be_cancelled(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/confirm-password')->assertForbidden();
        foreach (['/api/two-factor/qr-code', '/api/two-factor/recovery-codes'] as $path) {
            $this->getJson($path)->assertForbidden();
        }
        $this->postJson('/api/two-factor')->assertForbidden();
        $this->postJson('/api/two-factor/confirm')->assertForbidden();
        $this->deleteJson('/api/two-factor')->assertForbidden();
        $user = $this->agency();
        app(EnableTwoFactorAuthentication::class)($user);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->deleteJson('/api/two-factor')->assertOk()->assertJsonPath('two_factor_setup_pending', false);
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->getJson('/api/campaigns')->assertOk();
    }

    public function test_existing_password_only_session_cannot_bypass_confirmed_two_factor(): void
    {
        $user = $this->enabledAgency();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('two_factor_verified', false);
        $this->getJson('/api/campaigns')->assertStatus(423);
        $this->postJson('/api/campaigns', [])->assertStatus(423);
        $this->getJson('/api/two-factor/recovery-codes')->assertStatus(423);
        $this->deleteJson('/api/two-factor')->assertStatus(423);
    }

    public function test_verified_agency_can_rotate_recovery_codes_and_disable_two_factor(): void
    {
        $user = $this->enabledAgency();
        $oldCodes = $user->recoveryCodes();
        $this->passwordLogin($user);
        $this->postJson('/api/two-factor-challenge', ['code' => $this->code($user)])->assertOk();
        $this->getJson('/api/two-factor/recovery-codes')->assertStatus(423);
        $this->postJson('/api/confirm-password', ['password' => 'Testing-Password-123!'])->assertSuccessful();
        $response = $this->getJson('/api/two-factor/recovery-codes')->assertOk();
        $this->assertTrue(count($response->json()) === 8);
        $this->postJson('/api/two-factor/recovery-codes')->assertOk();
        $this->assertTrue(count(array_intersect($oldCodes, $user->fresh()->recoveryCodes())) === 0);
        $this->deleteJson('/api/two-factor')->assertOk()->assertJsonPath('two_factor_enabled', false);
        $this->assertNull($user->fresh()->two_factor_recovery_codes);
        $this->getJson('/api/campaigns')->assertOk();
    }

    public function test_challenge_is_rate_limited_and_cancel_invalidates_pending_login(): void
    {
        $user = $this->enabledAgency();
        $this->passwordLogin($user);
        $wrong = $this->incorrectCode($user);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/two-factor-challenge', ['code' => $wrong])->assertUnprocessable();
        }
        $this->postJson('/api/two-factor-challenge', ['code' => $wrong])->assertStatus(429);
        $this->postJson('/api/login/cancel')->assertNoContent();
        $this->assertFalse(session()->has('login.id'));
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_two_factor_routes_require_csrf(): void
    {
        $this->actingAs($this->agency());
        $this->app->instance('env', 'local');
        $this->postJson('/api/two-factor')->assertStatus(419);
        $this->postJson('/api/two-factor-challenge')->assertStatus(419);
        $this->postJson('/api/confirm-password')->assertStatus(419);
    }
}
