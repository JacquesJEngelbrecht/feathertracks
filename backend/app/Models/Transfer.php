<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $bird_id
 * @property int $from_user_id
 * @property int|null $to_user_id
 * @property TransferType $type
 * @property TransferStatus $status
 * @property Carbon $occurred_on
 * @property int|null $price_cents
 * @property string|null $currency
 * @property string|null $notes
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Bird $bird
 * @property-read User $fromUser
 * @property-read User|null $toUser
 */
class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bird_id',
        'from_user_id',
        'to_user_id',
        'type',
        'status',
        'occurred_on',
        'price_cents',
        'currency',
        'notes',
        'completed_at',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransferType::class,
            'status' => TransferStatus::class,
            'occurred_on' => 'date',
            'price_cents' => 'integer',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Bird, $this>
     */
    public function bird(): BelongsTo
    {
        return $this->belongsTo(Bird::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
