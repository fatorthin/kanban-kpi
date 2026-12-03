<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\GradeMultiplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('staff', 'web');

        foreach (['A' => 1.5, 'B' => 1.2, 'C' => 1.0] as $grade => $multiplier) {
            GradeMultiplier::create([
                'grade' => $grade,
                'multiplier' => $multiplier,
            ]);
        }
    }

    public function test_guest_cannot_access_client_endpoints(): void
    {
        $client = Client::create([
            'name' => 'PT Maju Jaya',
            'code' => 'CL-001',
            'grade' => 'A',
        ]);

        $this->getJson('/api/clients')->assertUnauthorized();
        $this->postJson('/api/clients', [])->assertUnauthorized();
        $this->getJson("/api/clients/{$client->id}")->assertUnauthorized();
        $this->putJson("/api/clients/{$client->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/clients/{$client->id}")->assertUnauthorized();
        $this->postJson("/api/clients/{$client->id}/restore")->assertUnauthorized();
    }

    public function test_authenticated_user_can_crud_soft_delete_and_restore_clients(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('staff');
        Sanctum::actingAs($staff);

        // Create
        $createResponse = $this->postJson('/api/clients', [
            'name' => 'PT Megah Sejahtera',
            'code' => 'CL-100',
            'grade' => 'A',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'PT Megah Sejahtera')
            ->assertJsonPath('data.code', 'CL-100')
            ->assertJsonPath('data.grade', 'A');

        $id = $createResponse->json('data.id');

        // Show
        $this->getJson("/api/clients/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.tasks_count', 0);

        // Update (keeping same code must pass unique validation)
        $this->putJson("/api/clients/{$id}", [
            'name' => 'PT Megah Sejahtera Tbk',
            'code' => 'CL-100',
            'grade' => 'B',
        ])->assertOk()
            ->assertJsonPath('data.name', 'PT Megah Sejahtera Tbk')
            ->assertJsonPath('data.grade', 'B');

        // Soft delete
        $this->deleteJson("/api/clients/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Client deleted successfully.');

        $this->assertSoftDeleted('clients', ['id' => $id]);
        $this->getJson("/api/clients/{$id}")->assertNotFound();

        // Restore
        $this->postJson("/api/clients/{$id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.deleted_at', null);

        $this->assertDatabaseHas('clients', ['id' => $id, 'deleted_at' => null]);
    }

    public function test_can_list_search_and_filter_clients(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Client::create(['name' => 'PT Alpha', 'code' => 'ALP-01', 'grade' => 'A']);
        Client::create(['name' => 'CV Beta', 'code' => 'BET-02', 'grade' => 'B']);
        $deleted = Client::create(['name' => 'UD Gamma', 'code' => 'GAM-03', 'grade' => 'C']);
        $deleted->delete();

        $this->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/clients?trashed=only')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'GAM-03');

        $this->getJson('/api/clients?trashed=with')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/clients?grade=A')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'ALP-01');

        $this->getJson('/api/clients?search=BET-02')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'CV Beta');
    }

    public function test_validation_errors_on_store_and_update(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Client::create(['name' => 'Existing', 'code' => 'DUP-01', 'grade' => 'A']);

        $this->postJson('/api/clients', [
            'name' => '',
            'code' => 'DUP-01',
            'grade' => 'Z',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code', 'grade']);
    }
}
