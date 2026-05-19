<?php

declare(strict_types=1);

use App\Enums\MutationInheritance;
use App\Models\Mutation;
use App\Models\Species;
use Database\Seeders\SpeciesSeeder;

it('seeds Budgerigar and Cockatiel with mutations', function (): void {
    $this->seed(SpeciesSeeder::class);

    $budgie = Species::query()->where('slug', 'budgerigar')->firstOrFail();
    $tiel = Species::query()->where('slug', 'cockatiel')->firstOrFail();

    expect($budgie->common_name)->toBe('Budgerigar')
        ->and($budgie->scientific_name)->toBe('Melopsittacus undulatus')
        ->and($budgie->incubation_days)->toBe(18)
        ->and($tiel->common_name)->toBe('Cockatiel')
        ->and($tiel->scientific_name)->toBe('Nymphicus hollandicus');

    expect($budgie->mutations()->count())->toBe(4)
        ->and($tiel->mutations()->count())->toBe(2);

    $opaline = Mutation::query()->where('species_id', $budgie->id)->where('slug', 'opaline')->firstOrFail();
    expect($opaline->inheritance)->toBe(MutationInheritance::SexLinkedRecessive);
});

it('is idempotent when run twice', function (): void {
    $this->seed(SpeciesSeeder::class);
    $this->seed(SpeciesSeeder::class);

    expect(Species::query()->count())->toBe(2)
        ->and(Mutation::query()->count())->toBe(6);
});
