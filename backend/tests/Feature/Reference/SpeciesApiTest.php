<?php

declare(strict_types=1);

use App\Enums\MutationInheritance;
use App\Models\Mutation;
use App\Models\Species;

it('lists species ordered by common name', function (): void {
    Species::factory()->create(['common_name' => 'Zebra Finch', 'slug' => 'zebra-finch']);
    Species::factory()->create(['common_name' => 'Budgerigar', 'slug' => 'budgerigar']);

    $response = $this->getJson('/api/v1/species');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.common_name', 'Budgerigar')
        ->assertJsonPath('data.1.common_name', 'Zebra Finch');
});

it('returns a species by slug with mutations', function (): void {
    $species = Species::factory()->create([
        'common_name' => 'Budgerigar',
        'slug' => 'budgerigar',
        'incubation_days' => 18,
    ]);
    Mutation::factory()->for($species)->create([
        'name' => 'Opaline',
        'slug' => 'opaline',
        'inheritance' => MutationInheritance::SexLinkedRecessive,
    ]);

    $response = $this->getJson('/api/v1/species/budgerigar');

    $response->assertOk()
        ->assertJsonPath('data.slug', 'budgerigar')
        ->assertJsonPath('data.incubation_days', 18)
        ->assertJsonPath('data.mutations.0.name', 'Opaline')
        ->assertJsonPath('data.mutations.0.inheritance', 'sex_linked_recessive');
});

it('returns 404 for an unknown species slug', function (): void {
    $this->getJson('/api/v1/species/does-not-exist')->assertNotFound();
});

it('lists mutations for a given species ordered by name', function (): void {
    $species = Species::factory()->create(['slug' => 'cockatiel']);
    Mutation::factory()->for($species)->create(['name' => 'Pearl', 'slug' => 'pearl']);
    Mutation::factory()->for($species)->create(['name' => 'Lutino', 'slug' => 'lutino']);

    $response = $this->getJson('/api/v1/species/cockatiel/mutations');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Lutino')
        ->assertJsonPath('data.1.name', 'Pearl');
});

it('exposes the inheritance label on the mutation payload', function (): void {
    $species = Species::factory()->create(['slug' => 'budgerigar']);
    Mutation::factory()->for($species)->create([
        'name' => 'Spangle',
        'slug' => 'spangle',
        'inheritance' => MutationInheritance::AutosomalDominant,
    ]);

    $this->getJson('/api/v1/species/budgerigar/mutations')
        ->assertOk()
        ->assertJsonPath('data.0.inheritance_label', 'Autosomal dominant');
});
