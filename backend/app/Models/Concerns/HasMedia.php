<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @mixin Model
 */
trait HasMedia
{
    /**
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')->orderBy('position');
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function primaryPhoto(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')->where('is_primary', true);
    }
}
