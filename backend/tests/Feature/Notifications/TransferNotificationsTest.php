<?php

declare(strict_types=1);

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Bird;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\Transfers\TransferCancelled;
use App\Notifications\Transfers\TransferCompleted;
use App\Notifications\Transfers\TransferRequested;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

it('notifies the recipient when a transfer is initiated', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => $recipient->id,
        'occurred_on' => now()->toDateString(),
    ])->assertCreated();

    Notification::assertSentTo($recipient, TransferRequested::class);
    Notification::assertNotSentTo($owner, TransferRequested::class);
});

it('does not send a recipient notification for loss transfers', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Loss->value,
        'occurred_on' => now()->toDateString(),
    ])->assertCreated();

    Notification::assertNothingSent();
});

it('notifies both participants when a transfer is completed', function (): void {
    Notification::fake();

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

    Notification::assertSentTo($owner, TransferCompleted::class);
    Notification::assertSentTo($recipient, TransferCompleted::class);
});

it('notifies both participants when a transfer is cancelled', function (): void {
    Notification::fake();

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

    $this->postJson("/api/v1/transfers/{$transfer->id}/cancel")->assertOk();

    Notification::assertSentTo($owner, TransferCancelled::class);
    Notification::assertSentTo($recipient, TransferCancelled::class);
});

it('writes notifications to the database channel', function (): void {
    $owner = User::factory()->create();
    $recipient = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/birds/{$bird->id}/transfers", [
        'type' => TransferType::Gift->value,
        'to_user_id' => $recipient->id,
        'occurred_on' => now()->toDateString(),
    ])->assertCreated();

    expect($recipient->fresh()->notifications()->count())->toBe(1);
    expect($recipient->fresh()->unreadNotifications()->count())->toBe(1);
});
