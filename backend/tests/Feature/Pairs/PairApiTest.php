<?php

declare(strict_types=1);

use App\Enums\BirdSex;
use App\Enums\PairStatus;
use App\Models\Bird;
use App\Models\Pair;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the pairs index', function (): void {
    $this->getJson('/api/v1/pairs')->assertUnauthorized();
});

it('lists only pairs owned by the authenticated user', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    Pair::factory()->for($owner, 'owner')->count(2)->create();
    Pair::factory()->for($stranger, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->getJson('/api/v1/pairs')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('creates a pair from a male and female bird owned by the user', function (): void {
    $user = User::factory()->create();
    $male = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $female = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'name' => 'Sky Pair',
        'male_bird_id' => $male->id,
        'female_bird_id' => $female->id,
        'status' => PairStatus::Active->value,
    ])->assertCreated()
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.name', 'Sky Pair');
});

it('rejects a pair where the male bird is actually female', function (): void {
    $user = User::factory()->create();
    $female1 = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);
    $female2 = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'male_bird_id' => $female1->id,
        'female_bird_id' => $female2->id,
        'status' => PairStatus::Active->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['male_bird_id']);
});

it('rejects a pair using birds owned by another user', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $male = Bird::factory()->for($stranger, 'owner')->create(['sex' => BirdSex::Male]);
    $female = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'male_bird_id' => $male->id,
        'female_bird_id' => $female->id,
        'status' => PairStatus::Active->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['male_bird_id']);
});

it('rejects a pair using the same bird twice', function (): void {
    $user = User::factory()->create();
    $male = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'male_bird_id' => $male->id,
        'female_bird_id' => $male->id,
        'status' => PairStatus::Active->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['female_bird_id']);
});

it('updates a pair status to disbanded', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/pairs/{$pair->id}", [
        'status' => PairStatus::Disbanded->value,
        'ended_on' => now()->toDateString(),
    ])->assertOk()->assertJsonPath('data.status', 'disbanded');
});

it('forbids viewing another users pair', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $pair = Pair::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/pairs/{$pair->id}")->assertForbidden();
});

it('soft-deletes a pair on destroy', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/v1/pairs/{$pair->id}")->assertNoContent();

    expect(Pair::query()->find($pair->id))->toBeNull()
        ->and(Pair::withTrashed()->find($pair->id))->not->toBeNull();
});

it('rejects ended_on before started_on', function (): void {
    $user = User::factory()->create();
    $male = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $female = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'male_bird_id' => $male->id,
        'female_bird_id' => $female->id,
        'status' => PairStatus::Disbanded->value,
        'started_on' => '2025-01-10',
        'ended_on' => '2025-01-01',
    ])->assertUnprocessable()->assertJsonValidationErrors(['ended_on']);
});
