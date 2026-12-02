<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use DatabaseMigrations;

    public function test_user_can_register_and_receives_bearer_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Amina Saleh',
            'email' => 'amina@pmt.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'admin', // Must be ignored on public registration.
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.name', 'Amina Saleh')
            ->assertJsonPath('data.user.email', 'amina@pmt.test')
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'role'], 'token']]);

        $this->assertDatabaseHas('users', [
            'email' => 'amina@pmt.test',
            'role' => 'user',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_register_validation_errors_return_422(): void
    {
        User::create([
            'name' => 'Existing',
            'email' => 'taken@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'taken@pmt.test',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_and_fetch_me(): void
    {
        $user = User::create([
            'name' => 'Sara Ali',
            'email' => 'sara@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'sara@pmt.test',
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'sara@pmt.test');

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'sara@pmt.test');
    }

    public function test_login_returns_401_on_bad_credentials_and_422_on_missing_fields(): void
    {
        User::create([
            'name' => 'Sara Ali',
            'email' => 'sara@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/auth/login', [
            'email' => 'sara@pmt.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_unauthenticated_me_and_logout_return_401(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }

    public function test_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::create([
            'name' => 'Omar Hassan',
            'email' => 'omar@pmt.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }
}
