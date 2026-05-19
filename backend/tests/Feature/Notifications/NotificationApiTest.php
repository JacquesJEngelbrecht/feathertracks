<?php

declare(strict_types=1);

use App\Enums\TransferType;
use App\Models\Bird;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\Transfers\TransferRequested;
use Illuminate\Notifications\DatabaseNotification;
use Laravel\Sanctum\Sanctum;

function makePendingTransferFor(User $recipient): Transfer
{
    $owner = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    return Transfer::factory()->create([
        'bird_id' => $bird->id,
        'from_user_id' => $owner->id,
        'to_user_id' => $recipient->id,
        'type' => TransferType::Gift,
    ]);
}

it('requires authentication for notifications endpoints', function (): void {
    $this->getJson('/api/v1/notifications')->assertUnauthorized();
    $this->getJson('/api/v1/notifications/unread-count')->assertUnauthorized();
    $this->postJson('/api/v1/notifications/read-all')->assertUnauthorized();
});

it('lists notifications for the authenticated user only', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    $user->notify(new TransferRequested(makePendingTransferFor($user)));
    $stranger->notify(new TransferRequested(makePendingTransferFor($stranger)));

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.unread_count', 1);
});

it('returns the unread count', function (): void {
    $user = User::factory()->create();

    $user->notify(new TransferRequested(makePendingTransferFor($user)));
    $user->notify(new TransferRequested(makePendingTransferFor($user)));

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/notifications/unread-count')
        ->assertOk()
        ->assertJsonPath('unread_count', 2);
});

it('filters to unread notifications when requested', function (): void {
    $user = User::factory()->create();

    $user->notify(new TransferRequested(makePendingTransferFor($user)));
    $user->notify(new TransferRequested(makePendingTransferFor($user)));
    $user->notifications()->latest()->first()->markAsRead();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/notifications?unread=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.unread_count', 1);
});

it('marks a single notification as read', function (): void {
    $user = User::factory()->create();
    $user->notify(new TransferRequested(makePendingTransferFor($user)));

    /** @var DatabaseNotification $notification */
    $notification = $user->notifications()->firstOrFail();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/notifications/{$notification->id}/read")
        ->assertOk()
        ->assertJsonPath('data.id', $notification->id);

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

it('returns 404 when marking another users notification as read', function (): void {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $stranger->notify(new TransferRequested(makePendingTransferFor($stranger)));

    /** @var DatabaseNotification $notification */
    $notification = $stranger->notifications()->firstOrFail();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/notifications/{$notification->id}/read")
        ->assertNotFound();
});

it('marks all notifications as read', function (): void {
    $user = User::factory()->create();
    $user->notify(new TransferRequested(makePendingTransferFor($user)));
    $user->notify(new TransferRequested(makePendingTransferFor($user)));

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/notifications/read-all')
        ->assertOk()
        ->assertJsonPath('data.unread_count', 0);

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

it('paginates notifications', function (): void {
    $user = User::factory()->create();

    for ($i = 0; $i < 25; $i++) {
        $user->notify(new TransferRequested(makePendingTransferFor($user)));
    }

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/notifications?per_page=10')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.per_page', 10);
});
