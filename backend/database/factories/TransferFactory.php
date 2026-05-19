<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Bird;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    protected $model = Transfer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fromUser = User::factory();

        return [
            'bird_id' => Bird::factory(),
            'from_user_id' => $fromUser,
            'to_user_id' => User::factory(),
            'type' => TransferType::Gift,
            'status' => TransferStatus::Pending,
            'occurred_on' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'price_cents' => null,
            'currency' => null,
            'notes' => null,
            'completed_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function sale(): static
    {
        return $this->state(fn () => [
            'type' => TransferType::Sale,
            'price_cents' => fake()->numberBetween(2000, 50000),
            'currency' => 'USD',
        ]);
    }

    public function loss(): static
    {
        return $this->state(fn () => [
            'type' => TransferType::Loss,
            'to_user_id' => null,
        ]);
    }

    public function death(): static
    {
        return $this->state(fn () => [
            'type' => TransferType::Death,
            'to_user_id' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => TransferStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => TransferStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
