<?php

namespace Tests\Feature;

use App\Livewire\Kanban\TaskSlideOver;
use App\Models\Division;
use App\Models\Task;
use App\Models\TaskMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskSlideOverTest extends TestCase
{
    use RefreshDatabase;

    private User $director;
    private User $manager;
    private User $staff;
    private User $otherStaff;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('director', 'web');
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('staff', 'web');

        $division = Division::create(['name' => 'Tax']);

        $this->director = User::factory()->create([
            'division_id' => $division->id,
            'base_point_rate' => 30000,
        ]);
        $this->director->assignRole('director');

        $this->manager = User::factory()->create([
            'division_id' => $division->id,
            'base_point_rate' => 20000,
        ]);
        $this->manager->assignRole('manager');

        $this->staff = User::factory()->create([
            'division_id' => $division->id,
            'base_point_rate' => 20000,
        ]);
        $this->staff->assignRole('staff');

        $this->otherStaff = User::factory()->create([
            'division_id' => $division->id,
            'base_point_rate' => 20000,
        ]);
        $this->otherStaff->assignRole('staff');

        $this->task = Task::create([
            'title' => 'Review SPT Masa',
            'description' => 'SOP pengecekan SPT',
            'task_type' => 'Internal',
            'status' => 'In_Progress',
            'difficulty_points' => 20,
            'deadline' => now()->addDays(2),
            'pic_id' => $this->staff->id,
            'manager_id' => $this->manager->id,
        ]);
    }

    public function test_sending_message_keeps_slide_over_open_and_dispatches_notification(): void
    {
        Livewire::actingAs($this->staff)
            ->test(TaskSlideOver::class)
            ->call('open', $this->task->id)
            ->assertSet('isOpen', true)
            ->set('newMessage', 'Update progress selesai 80%')
            ->call('sendMessage')
            ->assertSet('isOpen', true)
            ->assertSet('newMessage', '')
            ->assertSee('Update progress selesai 80%')
            ->assertSee('slideover-panel', false)
            ->assertDispatched('notify', type: 'success', message: 'Message sent.')
            ->assertDispatched('taskMessagesRead');
    }

    public function test_batched_board_refresh_does_not_remount_slide_over_component(): void
    {
        $response = $this->actingAs($this->staff)->get(route('kanban'));
        $response->assertOk();

        $html = $response->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        $snapshotsByName = [];
        foreach ($matches[1] as $encoded) {
            $raw = html_entity_decode($encoded);
            $decoded = json_decode($raw, true);
            $snapshotsByName[$decoded['memo']['name']] = ['raw' => $raw, 'decoded' => $decoded];
        }

        $this->assertArrayHasKey('activity-notifications', $snapshotsByName);
        $this->assertArrayHasKey('kanban.board', $snapshotsByName);
        $this->assertArrayHasKey('kanban.task-slide-over', $snapshotsByName);

        $slideOverId = $snapshotsByName['kanban.task-slide-over']['decoded']['memo']['id'];
        $this->assertSame(
            ['task-slide-over-singleton' => ['div', $slideOverId]],
            $snapshotsByName['kanban.board']['decoded']['memo']['children']
        );

        app('livewire')->flushState();

        // Simulate batched update when notify + taskMessagesRead both fire after sendMessage
        $updateResponse = $this->actingAs($this->staff)
            ->withHeaders(['X-Livewire' => 'true'])
            ->postJson(app('livewire')->getUpdateUri(), [
                '_token' => csrf_token(),
                'components' => [
                    [
                        'snapshot' => $snapshotsByName['activity-notifications']['raw'],
                        'updates' => [],
                        'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
                    ],
                    [
                        'snapshot' => $snapshotsByName['kanban.board']['raw'],
                        'updates' => [],
                        'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
                    ],
                ],
            ]);

        $updateResponse->assertOk();

        $boardPayload = $updateResponse->json('components.1');
        $boardSnapshot = json_decode($boardPayload['snapshot'], true);
        $boardHtml = $boardPayload['effects']['html'];

        $this->assertSame(
            ['task-slide-over-singleton' => ['div', $slideOverId]],
            $boardSnapshot['memo']['children']
        );
        $this->assertStringContainsString('wire:id="' . $slideOverId . '"', $boardHtml);
        $this->assertStringNotContainsString('wire:snapshot', $boardHtml);
    }

    public function test_user_can_send_voice_note_and_authorized_participants_can_stream_it(): void
    {
        Storage::fake('public');

        // Minimal valid WAV header so finfo detects audio/x-wav or audio/wav
        $wavHeader = "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x3E\x00\x00\x80\x7D\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00";
        $voiceFile = UploadedFile::fake()->createWithContent('voice-note.wav', $wavHeader);

        Livewire::actingAs($this->staff)
            ->test(TaskSlideOver::class)
            ->call('open', $this->task->id)
            ->set('voiceNote', $voiceFile)
            ->call('sendVoiceNote', 15)
            ->assertHasNoErrors()
            ->assertSet('isOpen', true)
            ->assertSet('voiceNote', null)
            ->assertSee('Voice Note')
            ->assertSee('0:15')
            ->assertDispatched('notify', type: 'success', message: 'Voice note sent.')
            ->assertDispatched('taskMessagesRead');

        $msg = TaskMessage::where('task_id', $this->task->id)->first();
        $this->assertNotNull($msg);
        $this->assertSame('voice', $msg->attachment_type);
        $this->assertSame(15, $msg->attachment_duration);
        $this->assertNull($msg->message);
        Storage::disk('public')->assertExists($msg->attachment_path);

        // Authorized users (PIC, Manager, Director) can stream without public/storage symlink
        $this->actingAs($this->staff)
            ->get(route('task-messages.voice', $msg))
            ->assertOk();

        $this->actingAs($this->manager)
            ->get(route('task-messages.voice', $msg))
            ->assertOk();

        $this->actingAs($this->director)
            ->get(route('task-messages.voice', $msg))
            ->assertOk();

        // Unrelated staff cannot stream
        $this->actingAs($this->otherStaff)
            ->get(route('task-messages.voice', $msg))
            ->assertForbidden();
    }

    public function test_voice_note_rejects_non_audio_file(): void
    {
        Storage::fake('public');

        $invalidFile = UploadedFile::fake()->createWithContent('evil.txt', 'not audio content');

        Livewire::actingAs($this->staff)
            ->test(TaskSlideOver::class)
            ->call('open', $this->task->id)
            ->set('voiceNote', $invalidFile)
            ->call('sendVoiceNote', 5)
            ->assertHasErrors(['voiceNote']);
    }
}
