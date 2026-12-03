<?php

namespace App\Livewire\Kanban;

use App\Models\Task;
use App\Models\TaskMessage;
use App\Models\MessageReadStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class TaskSlideOver extends Component
{
    use WithFileUploads;

    public ?int $taskId   = null;
    public ?Task $task    = null;
    public bool $isOpen   = false;
    public string $newMessage = '';
    public $voiceNote = null;
    public string $newDeadline = '';
    public bool $isEditingDeadline = false;

    protected $listeners = ['openTask' => 'open'];

    public function open(int $taskId): void
    {
        $this->taskId = $taskId;
        $this->task   = $this->loadTask($taskId);
        $this->isOpen = true;
        $this->voiceNote = null;
        $this->resetValidation();
        $this->markAllRead();
        $this->dispatch('taskMessagesRead');
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->task   = null;
        $this->taskId = null;
        $this->voiceNote = null;
        $this->resetValidation();
    }

    public function editDeadline(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->isDirector()) return;
        $this->newDeadline = $this->task->deadline->format('Y-m-d\TH:i');
        $this->isEditingDeadline = true;
    }

    public function saveDeadline(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->isDirector()) return;
        $this->validate(['newDeadline' => 'required|date']);

        $oldDeadline = $this->task->deadline->format('d M Y, H:i');
        $this->task->update(['deadline' => $this->newDeadline]);
        
        activity()
            ->useLog('task_activity')
            ->causedBy($user)
            ->performedOn($this->task)
            ->log("Deadline tugas diubah dari {$oldDeadline} menjadi " . $this->task->deadline->format('d M Y, H:i'));

        $this->isEditingDeadline = false;
        $this->task->refresh();
        $this->dispatch('notify', type: 'success', message: 'Deadline updated.');
    }

    public function cancelEditDeadline(): void
    {
        $this->isEditingDeadline = false;
    }

    public function sendMessage(): void
    {
        $this->validate(['newMessage' => 'required|string|max:2000']);
        $user = Auth::user();
        $task = Task::findOrFail($this->taskId);

        $msg = TaskMessage::create([
            'task_id' => $this->taskId,
            'user_id' => $user->id,
            'message' => $this->newMessage,
        ]);

        $this->finalizeMessage($task, $msg, mb_substr($msg->message, 0, 120), 'Message sent.');
    }

    public function sendVoiceNote(int $duration = 0): void
    {
        if (! $this->taskId) {
            return;
        }

        $this->validate([
            'voiceNote' => 'required|file|max:2048|mimetypes:audio/webm,video/webm,audio/ogg,audio/opus,audio/mp4,audio/x-m4a,video/mp4,audio/wav,audio/x-wav,audio/aac,audio/mpeg',
        ]);

        $user = Auth::user();
        $task = Task::findOrFail($this->taskId);

        $rawMime = $this->voiceNote->getMimeType() ?: 'audio/webm';
        $mime = match ($rawMime) {
            'video/webm' => 'audio/webm',
            'video/mp4'  => 'audio/mp4',
            default      => $rawMime,
        };

        $extension = $this->resolveAudioExtension($mime, $this->voiceNote->getClientOriginalExtension());
        $directory = 'task-voices/' . now()->format('Y/m');
        $filename  = Str::uuid()->toString() . '.' . $extension;
        $path      = $this->voiceNote->storeAs($directory, $filename, 'public');

        $caption = trim($this->newMessage);

        $msg = TaskMessage::create([
            'task_id'             => $this->taskId,
            'user_id'             => $user->id,
            'message'             => $caption !== '' ? $caption : null,
            'attachment_path'     => $path,
            'attachment_type'     => 'voice',
            'attachment_mime'     => $mime,
            'attachment_duration' => max(1, min(180, $duration)),
        ]);

        $this->voiceNote = null;
        $this->finalizeMessage($task, $msg, '[Voice Note ' . $msg->formattedDuration() . ']', 'Voice note sent.');
    }

    private function finalizeMessage(Task $task, TaskMessage $msg, string $preview, string $toastMessage): void
    {
        activity()
            ->useLog('task_activity')
            ->causedBy(Auth::user())
            ->performedOn($task)
            ->withProperties([
                'task_id'         => $task->id,
                'message_id'      => $msg->id,
                'message_preview' => $preview,
            ])
            ->log('Pesan baru pada tugas: "' . $task->title . '"');

        $this->newMessage = '';
        $this->task       = $this->loadTask($this->taskId);
        $this->markAllRead();
        $this->dispatch('notify', type: 'success', message: $toastMessage);
        $this->dispatch('taskMessagesRead');
    }

    private function loadTask(int $taskId): Task
    {
        return Task::with(['pic', 'originalPic', 'manager', 'client', 'taskReference', 'messages.user'])
            ->findOrFail($taskId);
    }

    private function resolveAudioExtension(string $mime, ?string $clientExt): string
    {
        return match ($mime) {
            'audio/webm'                    => 'webm',
            'audio/ogg', 'audio/opus'       => 'ogg',
            'audio/mp4', 'audio/x-m4a'      => 'm4a',
            'audio/wav', 'audio/x-wav'      => 'wav',
            'audio/aac'                     => 'aac',
            'audio/mpeg'                    => 'mp3',
            default                         => $clientExt ?: 'webm',
        };
    }

    private function markAllRead(): void
    {
        $userId = Auth::id();
        $messages = TaskMessage::where('task_id', $this->taskId)
            ->where('user_id', '!=', $userId)
            ->get();

        foreach ($messages as $msg) {
            MessageReadStatus::updateOrCreate(
                ['message_id' => $msg->id, 'user_id' => $userId],
                ['read_at'    => now()]
            );
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.kanban.task-slide-over');
    }
}
