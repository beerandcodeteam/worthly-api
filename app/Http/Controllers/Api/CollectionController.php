<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCollectionRequest;
use App\Http\Requests\Api\UpdateCollectionRequest;
use App\Http\Resources\CollectionListResource;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CollectionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $collections = Collection::query()
            ->where('user_id', $request->user()->id)
            ->withCount('analyses')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return CollectionListResource::collection($collections);
    }

    public function store(StoreCollectionRequest $request): JsonResponse
    {
        $collection = Collection::create([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        return CollectionResource::make($collection->loadCount('analyses'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Collection $collection): CollectionResource
    {
        $this->ensureOwner($request, $collection);

        $collection->load('analyses')->loadCount('analyses');

        return CollectionResource::make($collection);
    }

    public function update(UpdateCollectionRequest $request, Collection $collection): CollectionResource
    {
        $this->ensureOwner($request, $collection);

        $collection->update($request->validated());

        return CollectionResource::make($collection->loadCount('analyses'));
    }

    public function destroy(Request $request, Collection $collection): Response
    {
        $this->ensureOwner($request, $collection);

        $collection->delete();

        return response()->noContent();
    }

    private function ensureOwner(Request $request, Collection $collection): void
    {
        if ($collection->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
