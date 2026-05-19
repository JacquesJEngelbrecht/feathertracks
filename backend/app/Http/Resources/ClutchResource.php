<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Clutch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Clutch $resource
 */
class ClutchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'pair_id' => $this->resource->pair_id,
            'laid_on' => $this->resource->laid_on->toDateString(),
            'egg_count' => $this->resource->egg_count,
            'hatched_count' => $this->resource->hatched_count,
            'status' => $this->resource->status->value,
            'hatched_on' => $this->resource->hatched_on?->toDateString(),
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
