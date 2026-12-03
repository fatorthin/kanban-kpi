<?php

namespace Tests\Feature\Api;

use App\Models\Division;
use App\Models\TaskReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskReferenceApiTest extends TestCase
{
    use RefreshDatabase;

    private Division $taxDivision;

    private Division $accountingDivision;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('staff', 'web');

        $this->taxDivision = Division::create(['name' => 'Tax']);
        $this->accountingDivision = Division::create(['name' => 'Accounting']);
    }

    public function test_guest_cannot_access_task_reference_endpoints(): void
    {
        $ref = TaskReference::create([
            'title' => 'SPT Masa PPN',
            'task_type' => 'Client',
            'default_difficulty_points' => 30,
        ]);

        $this->getJson('/api/task-references')->assertUnauthorized();
        $this->postJson('/api/task-references', [])->assertUnauthorized();
        $this->getJson("/api/task-references/{$ref->id}")->assertUnauthorized();
        $this->putJson("/api/task-references/{$ref->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/task-references/{$ref->id}")->assertUnauthorized();
    }

    public function test_authenticated_user_can_crud_task_references(): void
    {
        $staff = User::factory()->create(['division_id' => $this->taxDivision->id]);
        $staff->assignRole('staff');
        Sanctum::actingAs($staff);

        // Create
        $createResponse = $this->postJson('/api/task-references', [
            'division_id' => $this->taxDivision->id,
            'title' => 'SPT Tahunan Badan',
            'description' => 'Penyusunan SPT Tahunan Badan.',
            'task_type' => 'Client',
            'default_difficulty_points' => 150,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.title', 'SPT Tahunan Badan')
            ->assertJsonPath('data.division.name', 'Tax')
            ->assertJsonPath('data.task_type', 'Client')
            ->assertJsonPath('data.default_difficulty_points', 150);

        $id = $createResponse->json('data.id');

        // Show
        $this->getJson("/api/task-references/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.tasks_count', 0);

        // Update (partial)
        $this->patchJson("/api/task-references/{$id}", [
            'division_id' => $this->accountingDivision->id,
            'task_type' => 'Internal',
            'default_difficulty_points' => 80,
        ])->assertOk()
            ->assertJsonPath('data.division.name', 'Accounting')
            ->assertJsonPath('data.task_type', 'Internal')
            ->assertJsonPath('data.default_difficulty_points', 80)
            ->assertJsonPath('data.title', 'SPT Tahunan Badan');

        // Delete
        $this->deleteJson("/api/task-references/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Task reference deleted successfully.');

        $this->assertDatabaseMissing('task_references', ['id' => $id]);
    }

    public function test_can_list_filter_and_search_task_references(): void
    {
        Sanctum::actingAs(User::factory()->create());

        TaskReference::create([
            'division_id' => $this->taxDivision->id,
            'title' => 'SPT Masa PPN',
            'description' => 'Pelaporan PPN bulanan',
            'task_type' => 'Client',
            'default_difficulty_points' => 30,
        ]);

        TaskReference::create([
            'division_id' => $this->accountingDivision->id,
            'title' => 'Rekonsiliasi Bank',
            'description' => 'Audit mutasi',
            'task_type' => 'Client',
            'default_difficulty_points' => 50,
        ]);

        TaskReference::create([
            'division_id' => null,
            'title' => 'Weekly Sync',
            'description' => 'Internal coordination',
            'task_type' => 'Internal',
            'default_difficulty_points' => 10,
        ]);

        $this->getJson('/api/task-references?task_type=Internal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Weekly Sync');

        $this->getJson("/api/task-references?division_id={$this->taxDivision->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'SPT Masa PPN');

        $this->getJson('/api/task-references?division_id=null')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Weekly Sync');

        $this->getJson('/api/task-references?search=Rekonsiliasi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Rekonsiliasi Bank');
    }

    public function test_validation_errors_on_store_and_update(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/task-references', [
            'title' => '',
            'task_type' => 'InvalidType',
            'division_id' => 99999,
            'default_difficulty_points' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'task_type',
                'division_id',
                'default_difficulty_points',
            ]);
    }
}
