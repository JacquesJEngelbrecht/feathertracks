<?php

declare(strict_types=1);

use App\Filament\Resources\SpeciesResource;
use App\Models\Species;
use App\Models\User;

it('allows admins to view the species list page', function (): void {
    $admin = User::factory()->admin()->create();
    Species::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(SpeciesResource::getUrl('index'))
        ->assertOk();
});

it('allows admins to view the create species page', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(SpeciesResource::getUrl('create'))
        ->assertOk();
});

it('allows admins to view the edit species page', function (): void {
    $admin = User::factory()->admin()->create();
    $species = Species::factory()->create();

    $this->actingAs($admin)
        ->get(SpeciesResource::getUrl('edit', ['record' => $species]))
        ->assertOk();
});

it('forbids non-admins from the species list page', function (): void {
    $breeder = User::factory()->create();

    $this->actingAs($breeder)
        ->get(SpeciesResource::getUrl('index'))
        ->assertForbidden();
});
