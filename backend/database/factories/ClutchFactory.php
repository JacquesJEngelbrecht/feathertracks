<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ClutchStatus;
use App\Models\Clutch;
use App\Models\Pair;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clutch>
 */
class ClutchFactory extends Factory
{
    protected $model = Clutch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pair_id' => Pair::factory(),
            'laid_on' => fake()->dateTimeBetween('-90 days', '-1 day')->format('Y-m-d'),
            'egg_count' => fake()->numberBetween(2, 6),
            'hatched_count' => 0,
            'status' => ClutchStatus::Incubating,
            'hatched_on' => null,
            'notes' => null,
        ];
    }

    public function hatched(): static
    {
        return $this->state(function (array $attrs): array {
            $eggs = $attrs['egg_count'] ?? 4;

            return [
                'status' => ClutchStatus::Hatched,
                'hatched_on' => now()->subDays(7)->toDateString(),
                'hatched_count' => max(1, $eggs - 1),
            ];
        });
    }
}
