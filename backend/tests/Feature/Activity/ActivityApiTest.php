<?php

declare(strict_types=1);

use App\Enums\ActivityEvent;
use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use App\Enums\ClutchStatus;
use App\Enums\PairStatus;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Activity;
use App\Models\Bird;
use App\Models\Clutch;
use App\Models\Pair;
use App\Models\Species;
use App\Models\Transfer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the activity feed', function (): void {
    $this->getJson('/api/v1/activity')->assertUnauthorized();
});

it('returns an empty feed for a fresh user', function (): void {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/activity')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('records an activity when a bird is created', function (): void {
    $user = User::factory()->create();
    $species = Species::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/birds', [
        'species_id' => $species->id,
        'identifier' => 'BIRD-001',
        'sex' => BirdSex::Female->value,
        'status' => BirdStatus::Alive->value,
    ])->assertCreated();

    $activity = Activity::query()->where('event', ActivityEvent::BirdCreated)->firstOrFail();
    expect($activity->actor_id)->toBe($user->id)
        ->and($activity->audience()->whereKey($user->id)->exists())->toBeTrue();
});

it('records an activity when a pair is created', function (): void {
    $user = User::factory()->create();
    $male = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Male]);
    $female = Bird::factory()->for($user, 'owner')->create(['sex' => BirdSex::Female]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/pairs', [
        'male_bird_id' => $male->id,
        'female_bird_id' => $female->id,
        'status' => PairStatus::Active->value,
    ])->assertCreated();

    expect(Activity::query()->where('event', ActivityEvent::PairCreated)->count())->toBe(1);
});

it('records an activity when a health event is recorded', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/health-events", [
        'type' => 'observation',
        'occurred_on' => now()->toDateString(),
        'title' => 'Routine check',
    ])->assertCreated();

    expect(Activity::query()->where('event', ActivityEvent::HealthEventRecorded)->count())->toBe(1);
});

it('records clutch.hatched only when status transitions to hatched', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    $clutch = Clutch::factory()->for($pair)->create(['status' => ClutchStatus::Incubating]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/clutches/{$clutch->id}", [
        'status' => ClutchStatus::Hatched->value,
        'hatched_count' => 3,
    ])->assertOk();

    expect(Activity::query()->where('event', ActivityEvent::ClutchHatched)->count())->toBe(1);

    // Updating again should not re-emit hatched.
    $this->patchJson("/api/v1/clutches/{$clutch->id}", ['hatched_count' => 4])->assertOk();
    expect(Activity::query()->where('event', ActivityEvent::ClutchHatched)->count())->toBe(1);
});

it('delivers transfer.initiated to both sender and recipient', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => $recipient->id,
        'occurred_on' => now()->toDateString(),
    ])->assertCreated();

    $activity = Activity::query()->where('event', ActivityEvent::TransferInitiated)->firstOrFail();
    expect($activity->audience()->whereKey($owner->id)->exists())->toBeTrue()
        ->and($activity->audience()->whereKey($recipient->id)->exists())->toBeTrue();
});

it('only shows activities the user is an audience of', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($stranger, 'owner')->create();

    Activity::log($stranger, $bird, ActivityEvent::BirdCreated);

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/activity')->assertOk()->assertJsonCount(0, 'data');

    Sanctum::actingAs($stranger);
    $this->getJson('/api/v1/activity')->assertOk()->assertJsonCount(1, 'data');
});

it('paginates the activity feed', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    for ($i = 0; $i < 25; $i++) {
        Activity::log($user, $bird, ActivityEvent::BirdCreated, ['i' => $i]);
    }

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/activity?per_page=10')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.per_page', 10);
});

it('records transfer.completed activity for both participants', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $transfer = Transfer::factory()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => $recipient->id,
        'type' => TransferType::Gift,
        'status' => TransferStatus::Pending,
    ]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/transfers/{$transfer->id}/complete")->assertOk();

    $activity = Activity::query()->where('event', ActivityEvent::TransferCompleted)->firstOrFail();
    expect($activity->audience()->whereKey($owner->id)->exists())->toBeTrue()
        ->and($activity->audience()->whereKey($recipient->id)->exists())->toBeTrue();
});
