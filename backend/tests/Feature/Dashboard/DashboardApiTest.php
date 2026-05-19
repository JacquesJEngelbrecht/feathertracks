<?php

declare(strict_types=1);

use App\Enums\BirdStatus;
use App\Enums\ClutchStatus;
use App\Enums\PairStatus;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Bird;
use App\Models\Clutch;
use App\Models\HealthEvent;
use App\Models\Pair;
use App\Models\Transfer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires authentication', function (): void {
    $this->getJson('/api/v1/dashboard')->assertUnauthorized();
});

it('returns zeroed stats for a new user', function (): void {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.birds.total', 0)
        ->assertJsonPath('data.pairs.total', 0)
        ->assertJsonPath('data.clutches.total', 0)
        ->assertJsonPath('data.clutches.eggs_laid', 0)
        ->assertJsonPath('data.clutches.eggs_hatched', 0)
        ->assertJsonPath('data.clutches.hatch_rate', 0)
        ->assertJsonPath('data.transfers.pending_incoming', 0)
        ->assertJsonPath('data.transfers.pending_outgoing', 0);
});

it('counts birds by status only for the authenticated user', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Bird::factory()->count(3)->for($user, 'owner')->create(['status' => BirdStatus::Alive]);
    Bird::factory()->for($user, 'owner')->create(['status' => BirdStatus::Sold]);
    Bird::factory()->for($user, 'owner')->create(['status' => BirdStatus::Deceased]);
    Bird::factory()->count(5)->for($other, 'owner')->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.birds.alive', 3)
        ->assertJsonPath('data.birds.sold', 1)
        ->assertJsonPath('data.birds.deceased', 1)
        ->assertJsonPath('data.birds.lost', 0)
        ->assertJsonPath('data.birds.total', 5);
});

it('counts pairs by status only for the authenticated user', function (): void {
    $user = User::factory()->create();

    Pair::factory()->count(2)->for($user, 'owner')->create(['status' => PairStatus::Active]);
    Pair::factory()->for($user, 'owner')->create(['status' => PairStatus::Disbanded]);
    Pair::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.pairs.active', 2)
        ->assertJsonPath('data.pairs.disbanded', 1)
        ->assertJsonPath('data.pairs.total', 3);
});

it('computes hatch rate across the users clutches', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();

    Clutch::factory()->for($pair)->create([
        'egg_count' => 4,
        'hatched_count' => 3,
        'status' => ClutchStatus::Hatched,
    ]);
    Clutch::factory()->for($pair)->create([
        'egg_count' => 6,
        'hatched_count' => 3,
        'status' => ClutchStatus::Hatched,
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.clutches.total', 2)
        ->assertJsonPath('data.clutches.eggs_laid', 10)
        ->assertJsonPath('data.clutches.eggs_hatched', 6)
        ->assertJsonPath('data.clutches.hatch_rate', 60);
});

it('counts pending transfers in both directions', function (): void {
    $user = User::factory()->create();

    Transfer::factory()->count(2)->create([
        'to_user_id' => $user->id,
        'status' => TransferStatus::Pending,
    ]);
    Transfer::factory()->count(3)->create([
        'from_user_id' => $user->id,
        'status' => TransferStatus::Pending,
    ]);
    Transfer::factory()->completed()->create(['from_user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.transfers.pending_incoming', 2)
        ->assertJsonPath('data.transfers.pending_outgoing', 3);
});

it('returns recent health events for the users birds', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    HealthEvent::factory()->for($bird)->count(7)->create();

    $strangerBird = Bird::factory()->create();
    HealthEvent::factory()->for($strangerBird)->count(3)->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonCount(5, 'data.recent.health_events');
});

it('returns recent transfers the user is a participant in', function (): void {
    $user = User::factory()->create();
    Transfer::factory()->count(2)->create(['from_user_id' => $user->id, 'type' => TransferType::Gift]);
    Transfer::factory()->create(['to_user_id' => $user->id, 'type' => TransferType::Sale]);
    Transfer::factory()->count(3)->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonCount(3, 'data.recent.transfers');
});
