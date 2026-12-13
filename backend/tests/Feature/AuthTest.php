<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_wallet_with_zero_balance(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Maria Silva',
            'email' => 'maria@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'token',
            ]);

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '0.00',
        ]);
    }

    public function test_user_can_login_and_access_protected_routes(): void
    {
        $user = User::factory()->create([
            'email' => 'joao@example.com',
            'password' => 'secret123',
        ]);
        $user->wallet()->create(['balance' => '0.00']);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'joao@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'joao@example.com');
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'joao@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'joao@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_user_can_logout_and_token_is_revoked(): void
    {
        $user = User::factory()->create();
        $user->wallet()->create(['balance' => '0.00']);

        $token = $user->createToken('auth_token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_new_login_revokes_previous_session_token(): void
    {
        $user = User::factory()->create([
            'email' => 'sessao@example.com',
            'password' => 'secret123',
        ]);
        $user->wallet()->create(['balance' => '0.00']);

        $firstToken = $this->postJson('/api/auth/login', [
            'email' => 'sessao@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $secondToken = $this->postJson('/api/auth/login', [
            'email' => 'sessao@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();

        $this->withToken($firstToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($secondToken)
            ->getJson('/api/auth/me')
            ->assertOk();
    }
}
