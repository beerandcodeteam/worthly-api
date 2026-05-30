<?php

namespace App\Http\Resources;

use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Collection
 */
class CollectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'analyses_count' => $this->whenCounted('analyses'),
            'analyses' => AnalysisListResource::collection($this->whenLoaded('analyses')),
            'created_at' => $this->created_at,
        ];
    }
}
