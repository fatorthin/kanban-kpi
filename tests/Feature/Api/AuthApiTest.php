<?php

namespace Tests\Feature\Api;

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('staff', 'web');
    }

    public function test_user_can_login_and_receive_bearer_token(): void
    {
        $division = Division::create(['name' => 'Tax']);
        $user = User::factory()->create([
            'email' => 'api-user@example.test',
            'password' => bcrypt('secret123'),
            'division_id' => $division->id,
            'is_active' => true,
        ]);
        $user->assignRole('staff');

        $response = $this->postJson('/api/login', [
            'email' => 'api-user@example.test',
            'password' => 'secret123',
            'device_name' => 'external-sync',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'is_active', 'division_id', 'division', 'roles'],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'api-user@example.test')
            ->assertJsonPath('user.roles', ['staff']);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'external-sync',
        ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'api-user@example.test',
            'password' => bcrypt('secret123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'api-user@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => bcrypt('secret123'),
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactive@example.test',
            'password' => 'secret123',
        ])->assertForbidden();
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'api-user@example.test',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'api-user@example.test');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_cannot_access_protected_auth_endpoints(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
