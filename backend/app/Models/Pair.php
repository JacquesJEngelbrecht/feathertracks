<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PairStatus;
use Database\Factories\PairFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $user_id
 * @property string|null $name
 * @property string $male_bird_id
 * @property string $female_bird_id
 * @property PairStatus $status
 * @property Carbon|null $started_on
 * @property Carbon|null $ended_on
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $owner
 * @property-read Bird $maleBird
 * @property-read Bird $femaleBird
 * @property-read Collection<int, Clutch> $clutches
 */
class Pair extends Model
{
    /** @use HasFactory<PairFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'male_bird_id',
        'female_bird_id',
        'status',
        'started_on',
        'ended_on',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PairStatus::class,
            'started_on' => 'date',
            'ended_on' => 'date',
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
     * @return BelongsTo<Bird, $this>
     */
    public function maleBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'male_bird_id');
    }

    /**
     * @return BelongsTo<Bird, $this>
     */
    public function femaleBird(): BelongsTo
    {
        return $this->belongsTo(Bird::class, 'female_bird_id');
    }

    /**
     * @return HasMany<Clutch, $this>
     */
    public function clutches(): HasMany
    {
        return $this->hasMany(Clutch::class);
    }

    /**
     * @param  Builder<Pair>  $query
     * @return Builder<Pair>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
