<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\HealthEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read HealthEvent $resource
 */
class HealthEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'bird_id' => $this->resource->bird_id,
            'type' => $this->resource->type->value,
            'occurred_on' => $this->resource->occurred_on->toDateString(),
            'title' => $this->resource->title,
            'vet_name' => $this->resource->vet_name,
            'medication' => $this->resource->medication,
            'dosage' => $this->resource->dosage,
            'weight_grams' => $this->resource->weight_grams,
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
