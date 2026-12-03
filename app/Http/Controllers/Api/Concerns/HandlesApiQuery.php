<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;

trait HandlesApiQuery
{
    /**
     * Resolve clamped pagination size from request query.
     */
    protected function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        $perPage = (int) $request->integer('per_page', $default);

        return max(1, min($perPage, $max));
    }

    /**
     * Resolve whitelisted sort column and direction from request query.
     *
     * @param  array<int, string>  $allowedColumns
     * @return array{0: string, 1: string}
     */
    protected function resolveSort(Request $request, array $allowedColumns, string $defaultColumn = 'created_at', string $defaultDirection = 'desc'): array
    {
        $sortBy = (string) $request->query('sort_by', $defaultColumn);
        if (! in_array($sortBy, $allowedColumns, true)) {
            $sortBy = $defaultColumn;
        }

        $sortDir = strtolower((string) $request->query('sort_dir', $defaultDirection));
        if (! in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = $defaultDirection;
        }

        return [$sortBy, $sortDir];
    }
}
