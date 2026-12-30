<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_with_default_role_and_hashed_password(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123',
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'budi@example.com')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonMissingPath('user.password');

        $stored = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNotSame('rahasia123', $stored->password);
        $this->assertTrue(password_verify('rahasia123', $stored->password));
    }

    public function test_register_can_choose_creator_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Cici', 'email' => 'cici@example.com', 'password' => 'rahasia123', 'role' => 'creator',
        ])->assertCreated()->assertJsonPath('user.role', 'creator');
    }

    public function test_register_rejects_unknown_role_so_nobody_can_self_promote(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'rahasia123', 'role' => 'admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'eve@example.com']);
    }

    public function test_register_validates_input(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        $this->postJson('/api/register', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->postJson('/api/register', [
            'name' => 'X', 'email' => 'dupe@example.com', 'password' => 'pendek',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_returns_jwt_token(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['message', 'user' => ['id', 'email', 'role'], 'token', 'token_type', 'expires_in'])
            ->assertJsonPath('token_type', 'bearer');

        // JWT = tiga bagian (header.payload.signature) dipisah titik
        $this->assertCount(3, explode('.', $response->json('token')));
    }

    public function test_login_with_wrong_credentials_returns_401(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password');

        $this->postJson('/api/login', ['email' => 'tidakada@example.com', 'password' => 'password'])
            ->assertUnauthorized();
    }

    public function test_login_validates_input(): void
    {
        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_me_requires_a_valid_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $this->getJson('/api/me', ['Authorization' => 'Bearer token.palsu.sekali'])->assertUnauthorized();
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->creator()->create();

        $this->getJson('/api/me', $this->bearer($user))
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.role', 'creator');
    }

    public function test_logout_invalidates_the_token(): void
    {
        $user = User::factory()->create();
        $headers = $this->bearer($user);

        $this->getJson('/api/me', $headers)->assertOk();

        $this->postJson('/api/logout', [], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out');

        // token yang sama tidak boleh bisa dipakai lagi
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_refresh_issues_a_new_working_token(): void
    {
        $user = User::factory()->create();
        $old = $this->bearer($user);

        $new = $this->postJson('/api/refresh', [], $old)->assertOk()->json('token');

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$new])->assertOk();
    }
}
