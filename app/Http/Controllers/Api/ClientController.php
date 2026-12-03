<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesApiQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreClientRequest;
use App\Http\Requests\Api\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    use HandlesApiQuery;

    /**
     * List clients with optional search, grade/trashed filters, sorting, and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        [$sortBy, $sortDir] = $this->resolveSort(
            $request,
            ['id', 'name', 'code', 'grade', 'created_at', 'updated_at'],
        );

        $trashed = (string) $request->query('trashed', '');

        $query = Client::query()
            ->when($trashed === 'with', fn ($q) => $q->withTrashed())
            ->when($trashed === 'only', fn ($q) => $q->onlyTrashed())
            ->withCount('tasks')
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = (string) $request->query('search');
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('grade'), function ($q) use ($request): void {
                $q->where('grade', (string) $request->query('grade'));
            })
            ->orderBy($sortBy, $sortDir);

        return ClientResource::collection(
            $query->paginate($this->resolvePerPage($request))->withQueryString()
        );
    }

    /**
     * Store a new client.
     */
    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());
        $client->loadCount('tasks');

        return (new ClientResource($client))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single client.
     */
    public function show(Client $client): ClientResource
    {
        $client->loadCount('tasks');

        return new ClientResource($client);
    }

    /**
     * Update an existing client.
     */
    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        $client->update($request->validated());
        $client->loadCount('tasks');

        return new ClientResource($client);
    }

    /**
     * Soft delete a client.
     */
    public function destroy(Client $client): JsonResponse
    {
        $client->delete();

        return response()->json([
            'message' => 'Client deleted successfully.',
        ]);
    }

    /**
     * Restore a soft-deleted client.
     */
    public function restore(int $id): ClientResource
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $client->restore();
        $client->loadCount('tasks');

        return new ClientResource($client);
    }
}
