<?php

declare(strict_types=1);

use App\Enums\BirdStatus;
use App\Models\Bird;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns 403 when viewing another users bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/birds/{$bird->id}")->assertForbidden();
});

it('returns 200 when an admin views another users bird', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/birds/{$bird->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $bird->id);
});

it('returns 403 when updating another users bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->patchJson("/api/v1/birds/{$bird->id}", [
        'status' => BirdStatus::Sold->value,
    ])->assertForbidden();
});

it('lets the owner update their bird', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create([
        'status' => BirdStatus::Alive,
    ]);

    Sanctum::actingAs($owner);

    $this->patchJson("/api/v1/birds/{$bird->id}", [
        'status' => BirdStatus::Sold->value,
    ])->assertOk()->assertJsonPath('data.status', 'sold');

    expect($bird->fresh()?->status)->toBe(BirdStatus::Sold);
});

it('soft-deletes a bird when the owner destroys it', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->deleteJson("/api/v1/birds/{$bird->id}")->assertNoContent();

    expect(Bird::query()->find($bird->id))->toBeNull()
        ->and(Bird::withTrashed()->find($bird->id))->not->toBeNull();
});

it('returns 403 when a stranger tries to destroy a bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->deleteJson("/api/v1/birds/{$bird->id}")->assertForbidden();
    expect(Bird::query()->find($bird->id))->not->toBeNull();
});

it('does not return soft-deleted birds in the index', function (): void {
    $owner = User::factory()->create();
    Bird::factory()->for($owner, 'owner')->count(2)->create();
    Bird::factory()->for($owner, 'owner')->create()->delete();

    Sanctum::actingAs($owner);

    $this->getJson('/api/v1/birds')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
