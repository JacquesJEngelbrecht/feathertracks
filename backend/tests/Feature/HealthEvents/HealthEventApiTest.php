<?php

declare(strict_types=1);

use App\Enums\HealthEventType;
use App\Models\Bird;
use App\Models\HealthEvent;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the health events index', function (): void {
    $bird = Bird::factory()->create();

    $this->getJson("/api/v1/birds/{$bird->id}/health-events")->assertUnauthorized();
});

it('lists health events for a bird the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    HealthEvent::factory()->for($bird)->count(3)->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/birds/{$bird->id}/health-events")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('forbids listing health events on another users bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    HealthEvent::factory()->for($bird)->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/birds/{$bird->id}/health-events")->assertForbidden();
});

it('creates a health event under a bird the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/health-events", [
        'type' => HealthEventType::Vaccination->value,
        'occurred_on' => now()->subDay()->toDateString(),
        'title' => 'Polyomavirus shot',
        'vet_name' => 'Dr. Avian',
        'medication' => 'Polyomavirus vaccine',
    ])->assertCreated()
        ->assertJsonPath('data.bird_id', $bird->id)
        ->assertJsonPath('data.type', 'vaccination')
        ->assertJsonPath('data.title', 'Polyomavirus shot');
});

it('rejects a future occurred_on date', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/health-events", [
        'type' => HealthEventType::Observation->value,
        'occurred_on' => now()->addDay()->toDateString(),
        'title' => 'Future check',
    ])->assertUnprocessable()->assertJsonValidationErrors(['occurred_on']);
});

it('rejects an invalid type', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/health-events", [
        'type' => 'banana',
        'occurred_on' => now()->toDateString(),
        'title' => 'Bad type',
    ])->assertUnprocessable()->assertJsonValidationErrors(['type']);
});

it('forbids creating a health event under another users bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->postJson("/api/v1/birds/{$bird->id}/health-events", [
        'type' => HealthEventType::Observation->value,
        'occurred_on' => now()->toDateString(),
        'title' => 'Sneaky',
    ])->assertForbidden();
});

it('shows a health event the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    $event = HealthEvent::factory()->for($bird)->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/health-events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id);
});

it('forbids showing another users health event', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $event = HealthEvent::factory()->for($bird)->create();

    Sanctum::actingAs($stranger);

    $this->getJson("/api/v1/health-events/{$event->id}")->assertForbidden();
});

it('updates a health event the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    $event = HealthEvent::factory()->for($bird)->create(['title' => 'Old']);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/health-events/{$event->id}", [
        'title' => 'Updated title',
    ])->assertOk()->assertJsonPath('data.title', 'Updated title');
});

it('soft-deletes a health event on destroy', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    $event = HealthEvent::factory()->for($bird)->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/v1/health-events/{$event->id}")->assertNoContent();

    expect(HealthEvent::query()->find($event->id))->toBeNull()
        ->and(HealthEvent::withTrashed()->find($event->id))->not->toBeNull();
});

it('cascades health event deletion when the bird is force-deleted', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    HealthEvent::factory()->for($bird)->count(2)->create();

    $bird->forceDelete();

    expect(HealthEvent::query()->where('bird_id', $bird->id)->count())->toBe(0);
});
