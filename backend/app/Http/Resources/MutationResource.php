<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Mutation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Mutation $resource
 */
class MutationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'species_id' => $this->resource->species_id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'inheritance' => $this->resource->inheritance->value,
            'inheritance_label' => $this->resource->inheritance->label(),
            'description' => $this->resource->description,
        ];
    }
}
