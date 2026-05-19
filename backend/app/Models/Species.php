<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SpeciesFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $common_name
 * @property string|null $scientific_name
 * @property string $slug
 * @property int|null $incubation_days
 * @property int|null $fledging_days
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Mutation> $mutations
 */
class Species extends Model
{
    /** @use HasFactory<SpeciesFactory> */
    use HasFactory;

    protected $table = 'species';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'common_name',
        'scientific_name',
        'slug',
        'incubation_days',
        'fledging_days',
        'notes',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Mutation, $this>
     */
    public function mutations(): HasMany
    {
        return $this->hasMany(Mutation::class);
    }
}
