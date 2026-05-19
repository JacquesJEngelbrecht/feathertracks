<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HealthEventType;
use App\Models\Concerns\HasMedia;
use Database\Factories\HealthEventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $bird_id
 * @property HealthEventType $type
 * @property Carbon $occurred_on
 * @property string $title
 * @property string|null $vet_name
 * @property string|null $medication
 * @property string|null $dosage
 * @property int|null $weight_grams
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Bird $bird
 */
class HealthEvent extends Model
{
    /** @use HasFactory<HealthEventFactory> */
    use HasFactory, HasMedia, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bird_id',
        'type',
        'occurred_on',
        'title',
        'vet_name',
        'medication',
        'dosage',
        'weight_grams',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => HealthEventType::class,
            'occurred_on' => 'date',
            'weight_grams' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Bird, $this>
     */
    public function bird(): BelongsTo
    {
        return $this->belongsTo(Bird::class);
    }
}
