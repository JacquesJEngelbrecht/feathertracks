<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BirdSex;
use App\Enums\PairStatus;
use App\Models\Bird;
use App\Models\Pair;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pair>
 */
class PairFactory extends Factory
{
    protected $model = Pair::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::factory();

        return [
            'user_id' => $user,
            'name' => fake()->optional()->words(2, true),
            'male_bird_id' => Bird::factory()->state(['sex' => BirdSex::Male])->for($user, 'owner'),
            'female_bird_id' => Bird::factory()->state(['sex' => BirdSex::Female])->for($user, 'owner'),
            'status' => PairStatus::Active,
            'started_on' => fake()->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'),
            'ended_on' => null,
            'notes' => null,
        ];
    }

    public function disbanded(): static
    {
        return $this->state(fn () => [
            'status' => PairStatus::Disbanded,
            'ended_on' => now()->subDays(7)->toDateString(),
        ]);
    }
}
