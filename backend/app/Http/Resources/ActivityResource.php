<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Activity $resource
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'event' => $this->resource->event->value,
            'event_label' => $this->resource->event->label(),
            'actor_id' => $this->resource->actor_id,
            'subject_type' => $this->resource->subject_type,
            'subject_id' => $this->resource->subject_id,
            'payload' => $this->resource->payload,
            'created_at' => $this->resource->created_at->toIso8601String(),
        ];
    }
}
