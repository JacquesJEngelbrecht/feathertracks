<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MutationInheritance;
use App\Models\Species;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SpeciesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'common_name' => 'Budgerigar',
                'scientific_name' => 'Melopsittacus undulatus',
                'slug' => 'budgerigar',
                'incubation_days' => 18,
                'fledging_days' => 30,
                'notes' => null,
                'mutations' => [
                    ['name' => 'Opaline', 'inheritance' => MutationInheritance::SexLinkedRecessive],
                    ['name' => 'Lutino', 'inheritance' => MutationInheritance::SexLinkedRecessive],
                    ['name' => 'Spangle', 'inheritance' => MutationInheritance::AutosomalDominant],
                    ['name' => 'Recessive Pied', 'inheritance' => MutationInheritance::AutosomalRecessive],
                ],
            ],
            [
                'common_name' => 'Cockatiel',
                'scientific_name' => 'Nymphicus hollandicus',
                'slug' => 'cockatiel',
                'incubation_days' => 19,
                'fledging_days' => 35,
                'notes' => null,
                'mutations' => [
                    ['name' => 'Lutino', 'inheritance' => MutationInheritance::SexLinkedRecessive],
                    ['name' => 'Pearl', 'inheritance' => MutationInheritance::SexLinkedRecessive],
                ],
            ],
        ];

        foreach ($data as $row) {
            $mutations = $row['mutations'];
            unset($row['mutations']);

            $species = Species::updateOrCreate(
                ['slug' => $row['slug']],
                $row,
            );

            foreach ($mutations as $mutation) {
                $species->mutations()->updateOrCreate(
                    ['slug' => Str::slug($mutation['name'])],
                    [
                        'name' => $mutation['name'],
                        'inheritance' => $mutation['inheritance'],
                    ],
                );
            }
        }
    }
}
