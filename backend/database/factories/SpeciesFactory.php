<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Species>
 */
class SpeciesFactory extends Factory
{
    protected $model = Species::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'common_name' => ucwords($name),
            'scientific_name' => ucfirst(fake()->word()).' '.fake()->word(),
            'slug' => Str::slug($name).'-'.Str::random(4),
            'incubation_days' => fake()->numberBetween(14, 30),
            'fledging_days' => fake()->numberBetween(25, 60),
            'notes' => null,
        ];
    }
}
