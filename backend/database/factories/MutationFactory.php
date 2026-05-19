<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MutationInheritance;
use App\Models\Mutation;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Mutation>
 */
class MutationFactory extends Factory
{
    protected $model = Mutation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word());

        return [
            'species_id' => Species::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'inheritance' => fake()->randomElement(MutationInheritance::cases()),
            'description' => null,
        ];
    }
}
