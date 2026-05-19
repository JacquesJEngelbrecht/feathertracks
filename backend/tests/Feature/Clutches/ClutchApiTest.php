<?php

declare(strict_types=1);

use App\Enums\ClutchStatus;
use App\Models\Clutch;
use App\Models\Pair;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the clutches index', function (): void {
    $pair = Pair::factory()->create();

    $this->getJson("/api/v1/pairs/{$pair->id}/clutches")->assertUnauthorized();
});

it('lists clutches for a pair the user owns', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    Clutch::factory()->for($pair)->count(3)->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/pairs/{$pair->id}/clutches")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('forbids listing clutches on another users pair', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $pair = Pair::factory()->for($owner, 'owner')->create();
    Clutch::factory()->for($pair)->count(2)->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/pairs/{$pair->id}/clutches")->assertForbidden();
});

it('creates a clutch under a pair the user owns', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/pairs/{$pair->id}/clutches", [
        'laid_on' => now()->subDays(10)->toDateString(),
        'egg_count' => 5,
        'hatched_count' => 0,
        'status' => ClutchStatus::Incubating->value,
    ])->assertCreated()
        ->assertJsonPath('data.pair_id', $pair->id)
        ->assertJsonPath('data.egg_count', 5);
});

it('rejects hatched_count greater than egg_count', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/pairs/{$pair->id}/clutches", [
        'laid_on' => now()->subDays(10)->toDateString(),
        'egg_count' => 3,
        'hatched_count' => 5,
        'status' => ClutchStatus::Hatched->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['hatched_count']);
});

it('rejects a future laid_on date', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/pairs/{$pair->id}/clutches", [
        'laid_on' => now()->addDay()->toDateString(),
        'egg_count' => 3,
        'status' => ClutchStatus::Incubating->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['laid_on']);
});

it('rejects hatched_on before laid_on', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/pairs/{$pair->id}/clutches", [
        'laid_on' => now()->subDays(5)->toDateString(),
        'egg_count' => 4,
        'hatched_count' => 3,
        'status' => ClutchStatus::Hatched->value,
        'hatched_on' => now()->subDays(10)->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['hatched_on']);
});

it('forbids creating a clutch under another users pair', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $pair = Pair::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->postJson("/api/v1/pairs/{$pair->id}/clutches", [
        'laid_on' => now()->subDay()->toDateString(),
        'egg_count' => 3,
        'status' => ClutchStatus::Incubating->value,
    ])->assertForbidden();
});

it('updates a clutch the user owns', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    $clutch = Clutch::factory()->for($pair)->create([
        'egg_count' => 4,
        'hatched_count' => 0,
        'status' => ClutchStatus::Incubating,
    ]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/clutches/{$clutch->id}", [
        'status' => ClutchStatus::Hatched->value,
        'hatched_count' => 3,
        'hatched_on' => now()->toDateString(),
    ])->assertOk()
        ->assertJsonPath('data.status', 'hatched')
        ->assertJsonPath('data.hatched_count', 3);
});

it('soft-deletes a clutch on destroy', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    $clutch = Clutch::factory()->for($pair)->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/v1/clutches/{$clutch->id}")->assertNoContent();

    expect(Clutch::query()->find($clutch->id))->toBeNull()
        ->and(Clutch::withTrashed()->find($clutch->id))->not->toBeNull();
});

it('cascades clutch deletion when the parent pair is force-deleted', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    Clutch::factory()->for($pair)->count(2)->create();

    $pair->forceDelete();

    expect(Clutch::query()->where('pair_id', $pair->id)->count())->toBe(0);
});
