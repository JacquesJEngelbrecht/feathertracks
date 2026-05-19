<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pair;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Pair $resource
 */
class PairResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'user_id' => $this->resource->user_id,
            'name' => $this->resource->name,
            'male_bird_id' => $this->resource->male_bird_id,
            'female_bird_id' => $this->resource->female_bird_id,
            'status' => $this->resource->status->value,
            'started_on' => $this->resource->started_on?->toDateString(),
            'ended_on' => $this->resource->ended_on?->toDateString(),
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
