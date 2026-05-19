<?php

declare(strict_types=1);

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use App\Models\Bird;
use App\Models\Mutation;
use App\Models\Species;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the bird index', function (): void {
    $this->getJson('/api/v1/birds')->assertUnauthorized();
});

it('lists only birds owned by the authenticated user', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    Bird::factory()->for($owner, 'owner')->count(2)->create();
    Bird::factory()->for($stranger, 'owner')->count(3)->create();

    Sanctum::actingAs($owner);

    $this->getJson('/api/v1/birds')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('creates a bird for the authenticated user', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'identifier' => 'RING-001',
        'sex' => BirdSex::Female->value,
        'status' => BirdStatus::Alive->value,
        'hatched_on' => '2024-03-15',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.identifier', 'RING-001')
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.sex', 'female');

    expect(Bird::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('rejects bird creation with an invalid sex', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'sex' => 'alien',
        'status' => BirdStatus::Alive->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['sex']);
});

it('rejects a duplicate identifier for the same owner', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();
    Bird::factory()->for($user, 'owner')->create([
        'species_id' => $species->id,
        'identifier' => 'DUP-1',
    ]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'identifier' => 'DUP-1',
        'sex' => BirdSex::Male->value,
        'status' => BirdStatus::Alive->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['identifier']);
});

it('allows the same identifier across different owners', function (): void {
    $species = Species::factory()->create();
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    Bird::factory()->for($user1, 'owner')->create([
        'species_id' => $species->id,
        'identifier' => 'SHARED-1',
    ]);

    Sanctum::actingAs($user2);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'identifier' => 'SHARED-1',
        'sex' => BirdSex::Male->value,
        'status' => BirdStatus::Alive->value,
    ])->assertCreated();
});

it('rejects a mutation that does not exist', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'mutation_id' => 9999,
        'sex' => BirdSex::Male->value,
        'status' => BirdStatus::Alive->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['mutation_id']);
});

it('rejects a hatched_on date in the future', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'sex' => BirdSex::Male->value,
        'status' => BirdStatus::Alive->value,
        'hatched_on' => now()->addDay()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['hatched_on']);
});

it('allows linking a mutation that belongs to a species', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();
    $mutation = Mutation::factory()->for($species)->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'mutation_id' => $mutation->id,
        'sex' => BirdSex::Unknown->value,
        'status' => BirdStatus::Alive->value,
    ])->assertCreated()->assertJsonPath('data.mutation_id', $mutation->id);
});

it('rejects a mutation that belongs to a different species', function (): void {
    $user = User::factory()->create();
    $budgie = Species::factory()->create();
    $tiel = Species::factory()->create();
    $tielMutation = Mutation::factory()->for($tiel)->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $budgie->id,
        'mutation_id' => $tielMutation->id,
        'sex' => BirdSex::Male->value,
        'status' => BirdStatus::Alive->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['mutation_id']);
});

it('rejects updating a bird with a mutation from another species', function (): void {
    $user = User::factory()->create();
    $budgie = Species::factory()->create();
    $tiel = Species::factory()->create();
    $tielMutation = Mutation::factory()->for($tiel)->create();
    $bird = Bird::factory()->for($user, 'owner')->create(['species_id' => $budgie->id]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/birds/{$bird->id}", [
        'mutation_id' => $tielMutation->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['mutation_id']);
});
