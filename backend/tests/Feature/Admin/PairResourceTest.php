<?php

declare(strict_types=1);

use App\Filament\Resources\PairResource;
use App\Models\Pair;
use App\Models\User;

it('allows admins to view the pair list page', function (): void {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    Pair::factory()->for($owner, 'owner')->count(2)->create();

    $this->actingAs($admin)
        ->get(PairResource::getUrl('index'))
        ->assertOk();
});

it('allows admins to view the create pair page', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(PairResource::getUrl('create'))
        ->assertOk();
});

it('allows admins to view the edit pair page', function (): void {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $pair = Pair::factory()->for($owner, 'owner')->create();

    $this->actingAs($admin)
        ->get(PairResource::getUrl('edit', ['record' => $pair]))
        ->assertOk();
});

it('forbids non-admins from the pair list page', function (): void {
    $breeder = User::factory()->create();

    $this->actingAs($breeder)
        ->get(PairResource::getUrl('index'))
        ->assertForbidden();
});
