<?php

namespace App\Http\Requests\Api\Concerns;

use App\Models\GradeMultiplier;

trait ResolvesClientGrades
{
    /**
     * Resolve allowed client grades from GradeMultiplier with enum fallback.
     *
     * @return array<int, string>
     */
    protected function allowedGrades(): array
    {
        $grades = GradeMultiplier::query()
            ->pluck('grade')
            ->filter(fn ($grade) => is_string($grade) && $grade !== '')
            ->values()
            ->all();

        return ! empty($grades) ? $grades : ['A', 'B', 'C', 'D', 'E', 'F'];
    }
}
