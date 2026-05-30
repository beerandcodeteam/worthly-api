<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Models\Analysis;
use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CollectionAnalysisController extends Controller
{
    public function store(Request $request, Collection $collection, Analysis $analysis): CollectionResource
    {
        $this->ensureOwner($request, $collection, $analysis);

        $collection->analyses()->syncWithoutDetaching([$analysis->id]);

        return CollectionResource::make($collection->load('analyses')->loadCount('analyses'));
    }

    public function destroy(Request $request, Collection $collection, Analysis $analysis): Response
    {
        $this->ensureOwner($request, $collection, $analysis);

        $collection->analyses()->detach($analysis->id);

        return response()->noContent();
    }

    private function ensureOwner(Request $request, Collection $collection, Analysis $analysis): void
    {
        if ($collection->user_id !== $request->user()->id || $analysis->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
