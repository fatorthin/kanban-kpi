<?php

namespace App\Http\Resources;

use App\Models\TaskReference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskReference */
class TaskReferenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'division_id' => $this->division_id !== null ? (int) $this->division_id : null,
            'division' => $this->whenLoaded('division', function () {
                return $this->division ? [
                    'id' => (int) $this->division->id,
                    'name' => $this->division->name,
                ] : null;
            }),
            'title' => $this->title,
            'description' => $this->description,
            'task_type' => $this->task_type,
            'default_difficulty_points' => (int) $this->default_difficulty_points,
            'tasks_count' => $this->whenCounted('tasks', fn ($count) => (int) $count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
