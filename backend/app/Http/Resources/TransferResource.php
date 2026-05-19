<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Transfer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Transfer $resource
 */
class TransferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'bird_id' => $this->resource->bird_id,
            'from_user_id' => $this->resource->from_user_id,
            'to_user_id' => $this->resource->to_user_id,
            'type' => $this->resource->type->value,
            'status' => $this->resource->status->value,
            'occurred_on' => $this->resource->occurred_on->toDateString(),
            'price_cents' => $this->resource->price_cents,
            'currency' => $this->resource->currency,
            'notes' => $this->resource->notes,
            'completed_at' => $this->resource->completed_at?->toIso8601String(),
            'cancelled_at' => $this->resource->cancelled_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
