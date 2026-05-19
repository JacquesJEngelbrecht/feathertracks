<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Species;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Species $resource
 */
class SpeciesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'common_name' => $this->resource->common_name,
            'scientific_name' => $this->resource->scientific_name,
            'slug' => $this->resource->slug,
            'incubation_days' => $this->resource->incubation_days,
            'fledging_days' => $this->resource->fledging_days,
            'notes' => $this->resource->notes,
            'mutations' => MutationResource::collection($this->whenLoaded('mutations')),
        ];
    }
}
