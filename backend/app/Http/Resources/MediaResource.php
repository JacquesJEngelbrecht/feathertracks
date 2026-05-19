<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Media $resource
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'model_type' => $this->resource->model_type,
            'model_id' => $this->resource->model_id,
            'url' => $this->resource->url(),
            'mime_type' => $this->resource->mime_type,
            'size_bytes' => $this->resource->size_bytes,
            'width' => $this->resource->width,
            'height' => $this->resource->height,
            'is_primary' => $this->resource->is_primary,
            'position' => $this->resource->position,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
