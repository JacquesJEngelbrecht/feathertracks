<?php

declare(strict_types=1);

use App\Enums\BirdStatus;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Bird;
use App\Models\Transfer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication for the transfers index', function (): void {
    $this->getJson('/api/v1/transfers')->assertUnauthorized();
});

it('lists transfers the user is a participant in', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    Transfer::factory()->create(['from_user_id' => $user->id, 'to_user_id' => $stranger->id]);
    Transfer::factory()->create(['from_user_id' => $stranger->id, 'to_user_id' => $user->id]);
    Transfer::factory()->create(['from_user_id' => $stranger->id, 'to_user_id' => User::factory()]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/transfers')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('initiates a gift transfer on a bird the user owns', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => $recipient->id,
        'occurred_on' => now()->toDateString(),
    ])->assertCreated()
        ->assertJsonPath('data.bird_id', $bird->id)
        ->assertJsonPath('data.type', 'gift')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.from_user_id', $owner->id)
        ->assertJsonPath('data.to_user_id', $recipient->id);
});

it('requires price_cents and currency on sale transfers', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Sale->value,
        'to_user_id' => $recipient->id,
        'occurred_on' => now()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['price_cents', 'currency']);
});

it('rejects a recipient for loss/death transfers', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Death->value,
        'to_user_id' => User::factory()->create()->id,
        'occurred_on' => now()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['to_user_id']);
});

it('rejects transferring a bird to yourself', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => $owner->id,
        'occurred_on' => now()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['to_user_id']);
});

it('forbids initiating a transfer on a bird the user does not own', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => User::factory()->create()->id,
        'occurred_on' => now()->toDateString(),
    ])->assertForbidden();
});

it('atomically transfers ownership on complete', function (): void {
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

    $this->postJson("/api/v1/transfers/{$transfer->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect($bird->fresh()->user_id)->toBe($recipient->id)
        ->and($transfer->fresh()->completed_at)->not->toBeNull();
});

it('marks a bird as deceased on death transfer completion', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create(['status' => BirdStatus::Alive]);
    $transfer = Transfer::factory()->death()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
    ]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/transfers/{$transfer->id}/complete")->assertOk();

    expect($bird->fresh()->status)->toBe(BirdStatus::Deceased)
        ->and($bird->fresh()->user_id)->toBe($owner->id);
});

it('forbids the recipient from completing a transfer', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $transfer = Transfer::factory()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => $recipient->id,
    ]);

    Sanctum::actingAs($recipient);

    $this->postJson("/api/v1/transfers/{$transfer->id}/complete")->assertForbidden();
});

it('cancels a pending transfer', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $transfer = Transfer::factory()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => User::factory(),
    ]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/transfers/{$transfer->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($bird->fresh()->user_id)->toBe($owner->id);
});

it('refuses to complete an already-completed transfer', function (): void {
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $transfer = Transfer::factory()->completed()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => User::factory(),
    ]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/transfers/{$transfer->id}/complete")->assertForbidden();
});

it('allows the recipient to view but not show another users transfer', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $transfer = Transfer::factory()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => $recipient->id,
    ]);

    Sanctum::actingAs($recipient);
    $this->getJson("/api/v1/transfers/{$transfer->id}")->assertOk();

    Sanctum::actingAs($stranger);
    $this->getJson("/api/v1/transfers/{$transfer->id}")->assertForbidden();
});
