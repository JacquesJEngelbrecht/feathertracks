<?php

declare(strict_types=1);

use App\Enums\MutationInheritance;
use App\Models\Mutation;
use App\Models\Species;
use Illuminate\Database\QueryException;

it('uses slug as the route key', function (): void {
    $species = Species::factory()->create(['slug' => 'budgerigar']);

    expect($species->getRouteKeyName())->toBe('slug');
});

it('enforces unique species slugs', function (): void {
    Species::factory()->create(['slug' => 'budgerigar']);

    expect(fn () => Species::factory()->create(['slug' => 'budgerigar']))
        ->toThrow(QueryException::class);
});

it('cascades mutation deletion when a species is removed', function (): void {
    $species = Species::factory()->create();
    Mutation::factory()->for($species)->count(3)->create();

    $species->delete();

    expect(Mutation::query()->where('species_id', $species->id)->count())->toBe(0);
});

it('casts inheritance to the MutationInheritance enum', function (): void {
    $species = Species::factory()->create();
    $mutation = Mutation::factory()->for($species)->create([
        'inheritance' => MutationInheritance::SexLinkedRecessive,
    ]);

    expect($mutation->fresh()?->inheritance)->toBe(MutationInheritance::SexLinkedRecessive);
});

it('enforces unique mutation slug per species', function (): void {
    $species = Species::factory()->create();
    Mutation::factory()->for($species)->create(['slug' => 'opaline']);

    expect(fn () => Mutation::factory()->for($species)->create(['slug' => 'opaline']))
        ->toThrow(QueryException::class);
});

it('allows the same mutation slug across different species', function (): void {
    $budgie = Species::factory()->create(['slug' => 'budgerigar']);
    $tiel = Species::factory()->create(['slug' => 'cockatiel']);

    Mutation::factory()->for($budgie)->create(['slug' => 'lutino']);
    $second = Mutation::factory()->for($tiel)->create(['slug' => 'lutino']);

    expect($second->species_id)->toBe($tiel->id);
});
