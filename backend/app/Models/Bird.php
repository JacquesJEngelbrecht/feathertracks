<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use Database\Factories\BirdFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $user_id
 * @property int $species_id
 * @property int|null $mutation_id
 * @property string|null $identifier
 * @property BirdSex $sex
 * @property BirdStatus $status
 * @property Carbon|null $hatched_on
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $owner
 * @property-read Species $species
 * @property-read Mutation|null $mutation
 */
class Bird extends Model
{
    /** @use HasFactory<BirdFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'species_id',
        'mutation_id',
        'identifier',
        'sex',
        'status',
        'hatched_on',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sex' => BirdSex::class,
            'status' => BirdStatus::class,
            'hatched_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /**
     * @return BelongsTo<Mutation, $this>
     */
    public function mutation(): BelongsTo
    {
        return $this->belongsTo(Mutation::class);
    }

    /**
     * @param  Builder<Bird>  $query
     * @return Builder<Bird>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
