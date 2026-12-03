<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesApiQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTaskReferenceRequest;
use App\Http\Requests\Api\UpdateTaskReferenceRequest;
use App\Http\Resources\TaskReferenceResource;
use App\Models\TaskReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskReferenceController extends Controller
{
    use HandlesApiQuery;

    /**
     * List task references with optional search, filters, sorting, and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        [$sortBy, $sortDir] = $this->resolveSort(
            $request,
            ['id', 'title', 'task_type', 'default_difficulty_points', 'created_at', 'updated_at'],
        );

        $query = TaskReference::query()
            ->with('division')
            ->withCount('tasks')
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = (string) $request->query('search');
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('task_type'), function ($q) use ($request): void {
                $q->where('task_type', (string) $request->query('task_type'));
            })
            ->when($request->has('division_id') && $request->query('division_id') !== '', function ($q) use ($request): void {
                $divisionId = $request->query('division_id');
                if ($divisionId === 'null') {
                    $q->whereNull('division_id');
                } else {
                    $q->where('division_id', (int) $divisionId);
                }
            })
            ->orderBy($sortBy, $sortDir);

        return TaskReferenceResource::collection(
            $query->paginate($this->resolvePerPage($request))->withQueryString()
        );
    }

    /**
     * Store a new task reference.
     */
    public function store(StoreTaskReferenceRequest $request): JsonResponse
    {
        $taskReference = TaskReference::create($request->validated());
        $taskReference->load('division')->loadCount('tasks');

        return (new TaskReferenceResource($taskReference))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single task reference.
     */
    public function show(TaskReference $taskReference): TaskReferenceResource
    {
        $taskReference->load('division')->loadCount('tasks');

        return new TaskReferenceResource($taskReference);
    }

    /**
     * Update an existing task reference.
     */
    public function update(UpdateTaskReferenceRequest $request, TaskReference $taskReference): TaskReferenceResource
    {
        $taskReference->update($request->validated());
        $taskReference->load('division')->loadCount('tasks');

        return new TaskReferenceResource($taskReference);
    }

    /**
     * Delete a task reference.
     */
    public function destroy(TaskReference $taskReference): JsonResponse
    {
        $taskReference->delete();

        return response()->json([
            'message' => 'Task reference deleted successfully.',
        ]);
    }
}
