<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Bird;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Bird $resource
 */
class BirdResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'user_id' => $this->resource->user_id,
            'species_id' => $this->resource->species_id,
            'mutation_id' => $this->resource->mutation_id,
            'father_id' => $this->resource->father_id,
            'mother_id' => $this->resource->mother_id,
            'clutch_id' => $this->resource->clutch_id,
            'identifier' => $this->resource->identifier,
            'sex' => $this->resource->sex->value,
            'status' => $this->resource->status->value,
            'hatched_on' => $this->resource->hatched_on?->toDateString(),
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
