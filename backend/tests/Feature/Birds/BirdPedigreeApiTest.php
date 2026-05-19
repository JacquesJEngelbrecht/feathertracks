<?php

declare(strict_types=1);

use App\Enums\BirdSex;
use App\Models\Bird;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for pedigree', function (): void {
    $bird = Bird::factory()->create();

    $this->getJson("/api/v1/birds/{$bird->id}/pedigree")->assertUnauthorized();
});

it('returns the pedigree with father and mother nodes', function (): void {
    $user = User::factory()->create();
    $grandfather = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $grandmother = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);
    $father = Bird::factory()->for($user, 'owner')->create([
        'sex' => BirdSex::Male,
        'father_id' => $grandfather->id,
        'mother_id' => $grandmother->id,
    ]);
    $mother = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);
    $child = Bird::factory()->for($user, 'owner')->create([
        'father_id' => $father->id,
        'mother_id' => $mother->id,
    ]);

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/birds/{$child->id}/pedigree?generations=2")
        ->assertOk()
        ->assertJsonPath('data.id', $child->id)
        ->assertJsonPath('data.father.id', $father->id)
        ->assertJsonPath('data.mother.id', $mother->id)
        ->assertJsonPath('data.father.father.id', $grandfather->id)
        ->assertJsonPath('data.father.mother.id', $grandmother->id)
        ->assertJsonPath('meta.generations', 2);
});

it('clamps generations between 1 and 5', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/birds/{$bird->id}/pedigree?generations=99")
        ->assertOk()->assertJsonPath('meta.generations', 5);

    $this->getJson("/api/v1/birds/{$bird->id}/pedigree?generations=0")
        ->assertOk()->assertJsonPath('meta.generations', 1);
});

it('truncates ancestors beyond the requested depth', function (): void {
    $user = User::factory()->create();
    $grandfather = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $father = Bird::factory()->for($user, 'owner')->create([
        'sex' => BirdSex::Male,
        'father_id' => $grandfather->id,
    ]);
    $child = Bird::factory()->for($user, 'owner')->create(['father_id' => $father->id]);

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/birds/{$child->id}/pedigree?generations=1")
        ->assertOk()
        ->assertJsonPath('data.father.id', $father->id)
        ->assertJsonPath('data.father.father', null);
});

it('forbids viewing another users pedigree', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/birds/{$bird->id}/pedigree")->assertForbidden();
});

it('rejects assigning a father with female sex', function (): void {
    $user = User::factory()->create();
    $female = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);
    $species = $female->species_id;

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species,
        'sex' => BirdSex::Male->value,
        'status' => 'alive',
        'father_id' => $female->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['father_id']);
});

it('rejects assigning a parent owned by another user', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $strangerMale = Bird::factory()->for($stranger, 'owner')->create(['sex' => BirdSex::Male]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $strangerMale->species_id,
        'sex' => BirdSex::Female->value,
        'status' => 'alive',
        'father_id' => $strangerMale->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['father_id']);
});

it('rejects a bird being its own parent on update', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/birds/{$bird->id}", [
        'father_id' => $bird->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['father_id']);
});

it('prevents lineage cycles on update', function (): void {
    $user = User::factory()->create();
    $grandfather = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $father = Bird::factory()->for($user, 'owner')->create([
        'sex' => BirdSex::Male,
        'father_id' => $grandfather->id,
    ]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/birds/{$grandfather->id}", [
        'father_id' => $father->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['father_id']);
});

it('accepts valid parents on create', function (): void {
    $user = User::factory()->create();
    $father = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $mother = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $father->species_id,
        'sex' => BirdSex::Male->value,
        'status' => 'alive',
        'father_id' => $father->id,
        'mother_id' => $mother->id,
    ])->assertCreated()
        ->assertJsonPath('data.father_id', $father->id)
        ->assertJsonPath('data.mother_id', $mother->id);
});
