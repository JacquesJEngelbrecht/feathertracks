<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property string $subject_type
 * @property string $subject_id
 * @property ActivityEvent $event
 * @property array<string, mixed>|null $payload
 * @property Carbon $created_at
 * @property-read User|null $actor
 * @property-read Model $subject
 * @property-read Collection<int, User> $audience
 */
class Activity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'subject_type',
        'subject_id',
        'event',
        'payload',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => ActivityEvent::class,
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Record an activity and attach the audience.
     *
     * @param  array<string, mixed>|null  $payload
     * @param  array<int, int>  $audience  Additional user ids beyond the actor & subject owner.
     */
    public static function log(
        ?User $actor,
        Model $subject,
        ActivityEvent $event,
        ?array $payload = null,
        array $audience = [],
    ): self {
        /** @var self $activity */
        $activity = self::query()->create([
            'actor_id' => $actor?->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => (string) $subject->getKey(),
            'event' => $event,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        $ids = array_unique(array_filter(array_map('intval', array_merge(
            $actor !== null ? [$actor->id] : [],
            $audience,
        ))));

        if ($ids !== []) {
            $activity->audience()->sync($ids);
        }

        return $activity;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function audience(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_user');
    }

    /**
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->whereHas('audience', fn (Builder $q) => $q->whereKey($user->id));
    }
}
