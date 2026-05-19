<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HealthEventType;
use App\Models\Bird;
use App\Models\HealthEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthEvent>
 */
class HealthEventFactory extends Factory
{
    protected $model = HealthEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bird_id' => Bird::factory(),
            'type' => fake()->randomElement(HealthEventType::cases()),
            'occurred_on' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'title' => fake()->sentence(3),
            'vet_name' => fake()->optional()->name(),
            'medication' => null,
            'dosage' => null,
            'weight_grams' => null,
            'notes' => null,
        ];
    }

    public function vaccination(): static
    {
        return $this->state(fn () => [
            'type' => HealthEventType::Vaccination,
            'medication' => fake()->word(),
        ]);
    }

    public function weight(): static
    {
        return $this->state(fn () => [
            'type' => HealthEventType::Weight,
            'weight_grams' => fake()->numberBetween(25, 80),
        ]);
    }
}
