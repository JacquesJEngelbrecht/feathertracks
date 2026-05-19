<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MutationInheritance;
use Database\Factories\MutationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $species_id
 * @property string $name
 * @property string $slug
 * @property MutationInheritance $inheritance
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Species $species
 */
class Mutation extends Model
{
    /** @use HasFactory<MutationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'species_id',
        'name',
        'slug',
        'inheritance',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inheritance' => MutationInheritance::class,
        ];
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }
}
