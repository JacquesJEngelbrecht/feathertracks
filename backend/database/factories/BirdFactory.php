<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use App\Models\Bird;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bird>
 */
class BirdFactory extends Factory
{
    protected $model = Bird::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'species_id' => Species::factory(),
            'mutation_id' => null,
            'father_id' => null,
            'mother_id' => null,
            'clutch_id' => null,
            'identifier' => strtoupper(fake()->unique()->bothify('??-####')),
            'sex' => fake()->randomElement(BirdSex::cases()),
            'status' => BirdStatus::Alive,
            'hatched_on' => fake()->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
            'notes' => null,
        ];
    }

    public function deceased(): static
    {
        return $this->state(fn () => ['status' => BirdStatus::Deceased]);
    }

    public function sold(): static
    {
        return $this->state(fn () => ['status' => BirdStatus::Sold]);
    }
}
