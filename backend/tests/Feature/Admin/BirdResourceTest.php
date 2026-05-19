<?php

declare(strict_types=1);

use App\Filament\Resources\BirdResource;
use App\Models\Bird;
use App\Models\User;

it('allows admins to view the bird list page', function (): void {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    Bird::factory()->for($owner, 'owner')->count(3)->create();

    $this->actingAs($admin)
        ->get(BirdResource::getUrl('index'))
        ->assertOk();
});

it('allows admins to view the create bird page', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(BirdResource::getUrl('create'))
        ->assertOk();
});

it('allows admins to view the edit bird page', function (): void {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    $this->actingAs($admin)
        ->get(BirdResource::getUrl('edit', ['record' => $bird]))
        ->assertOk();
});

it('forbids non-admins from the bird list page', function (): void {
    $breeder = User::factory()->create();

    $this->actingAs($breeder)
        ->get(BirdResource::getUrl('index'))
        ->assertForbidden();
});
