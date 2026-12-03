<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskMessage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaskMessageController extends Controller
{
    /**
     * Stream a task message voice note for authorized task participants.
     * Serving through Laravel avoids requiring public/storage symlinks on shared hosting.
     */
    public function voice(TaskMessage $taskMessage): BinaryFileResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $task = $taskMessage->task;

        if (! $task || ! $taskMessage->isVoiceNote()) {
            abort(404);
        }

        if (! $this->canAccessTask($user, $task, $taskMessage)) {
            abort(403);
        }

        $path = $taskMessage->attachment_path;
        $fullPath = null;

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $fullPath = Storage::disk($disk)->path($path);
                break;
            }
        }

        if (! $fullPath || ! is_file($fullPath)) {
            abort(404);
        }

        $mime = $taskMessage->attachment_mime ?: (mime_content_type($fullPath) ?: 'audio/webm');
        if ($mime === 'video/webm') {
            $mime = 'audio/webm';
        }

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    private function canAccessTask(User $user, Task $task, TaskMessage $taskMessage): bool
    {
        if ($user->isDirector()) {
            return true;
        }

        if (
            $task->pic_id === $user->id
            || $task->original_pic_id === $user->id
            || $task->manager_id === $user->id
            || $taskMessage->user_id === $user->id
        ) {
            return true;
        }

        if ($user->isManager()) {
            $directSubordinateIds = DB::table('manager_staff')
                ->where('manager_id', $user->id)
                ->pluck('staff_id');

            $indirectSubordinateIds = DB::table('manager_staff')
                ->whereIn('manager_id', $directSubordinateIds)
                ->pluck('staff_id');

            $allSubordinateIds = $directSubordinateIds->concat($indirectSubordinateIds)->unique();

            if ($allSubordinateIds->contains($task->pic_id)) {
                return true;
            }
        }

        return $task->messages()->where('user_id', $user->id)->exists();
    }
}
