<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClutchStatus;
use App\Models\Concerns\HasMedia;
use Database\Factories\ClutchFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $pair_id
 * @property Carbon $laid_on
 * @property int $egg_count
 * @property int $hatched_count
 * @property ClutchStatus $status
 * @property Carbon|null $hatched_on
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Pair $pair
 */
class Clutch extends Model
{
    /** @use HasFactory<ClutchFactory> */
    use HasFactory, HasMedia, HasUuids, SoftDeletes;

    protected $table = 'clutches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pair_id',
        'laid_on',
        'egg_count',
        'hatched_count',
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
            'status' => ClutchStatus::class,
            'laid_on' => 'date',
            'hatched_on' => 'date',
            'egg_count' => 'integer',
            'hatched_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pair, $this>
     */
    public function pair(): BelongsTo
    {
        return $this->belongsTo(Pair::class);
    }
}
