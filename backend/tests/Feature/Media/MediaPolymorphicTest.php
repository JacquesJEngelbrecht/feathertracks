<?php

declare(strict_types=1);

use App\Models\Bird;
use App\Models\Clutch;
use App\Models\HealthEvent;
use App\Models\Pair;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake(config('media.disk'));
});

it('uploads a photo to a clutch the user owns', function (): void {
    $user = User::factory()->create();
    $pair = Pair::factory()->for($user, 'owner')->create();
    $clutch = Clutch::factory()->for($pair)->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/clutches/{$clutch->id}/media", [
        'file' => UploadedFile::fake()->image('clutch.jpg'),
    ])->assertCreated()->assertJsonPath('data.model_type', Clutch::class);

    expect($clutch->fresh()->media()->count())->toBe(1);
});

it('uploads a photo to a health event the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();
    $event = HealthEvent::factory()->for($bird)->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/health-events/{$event->id}/media", [
        'file' => UploadedFile::fake()->image('vet.jpg'),
    ])->assertCreated()->assertJsonPath('data.model_type', HealthEvent::class);

    expect($event->fresh()->media()->count())->toBe(1);
});

it('forbids uploading to another users clutch', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $pair = Pair::factory()->for($owner, 'owner')->create();
    $clutch = Clutch::factory()->for($pair)->create();

    Sanctum::actingAs($stranger);

    $this->postJson("/api/v1/clutches/{$clutch->id}/media", [
        'file' => UploadedFile::fake()->image('a.jpg'),
    ])->assertForbidden();
});

it('enforces the per-parent max items limit', function (): void {
    config(['media.max_per_parent' => 2]);

    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('a.jpg')])->assertCreated();
    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('b.jpg')])->assertCreated();
    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('c.jpg')])->assertUnprocessable();
});
