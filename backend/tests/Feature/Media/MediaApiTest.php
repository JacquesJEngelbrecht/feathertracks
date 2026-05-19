<?php

declare(strict_types=1);

use App\Models\Bird;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake(config('media.disk'));
});

it('requires authentication for media endpoints', function (): void {
    $bird = Bird::factory()->create();
    $this->getJson("/api/v1/birds/{$bird->id}/media")->assertUnauthorized();
    $this->postJson("/api/v1/birds/{$bird->id}/media")->assertUnauthorized();
});

it('uploads a photo to a bird the user owns', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $response = $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
    ])->assertCreated();

    $response->assertJsonPath('data.mime_type', 'image/jpeg')
        ->assertJsonPath('data.is_primary', true)
        ->assertJsonPath('data.model_type', Bird::class);

    expect($bird->fresh()->media()->count())->toBe(1);
    Storage::disk(config('media.disk'))->assertExists(Media::query()->firstOrFail()->path);
});

it('forbids uploading to another users bird', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();

    Sanctum::actingAs($stranger);

    $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertForbidden();
});

it('rejects non-image mime types', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
});

it('rejects gif and video mime types', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);

    $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->image('animation.gif'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
});

it('rejects files larger than the configured limit', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $oversize = (int) config('media.max_size_kb') + 100;

    $this->postJson("/api/v1/birds/{$bird->id}/media", [
        'file' => UploadedFile::fake()->image('huge.jpg')->size($oversize),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
});

it('lists media for a bird ordered by position', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('a.jpg')]);
    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('b.jpg')]);
    $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('c.jpg')]);

    $this->getJson("/api/v1/birds/{$bird->id}/media")
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.position', 0)
        ->assertJsonPath('data.2.position', 2);
});

it('sets the first upload as primary and reassigns primary on toggle', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $first = $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('a.jpg')])->json('data.id');
    $second = $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('b.jpg')])->json('data.id');

    $this->postJson("/api/v1/media/{$second}/primary")->assertOk()->assertJsonPath('data.is_primary', true);

    expect(Media::query()->find($first)->is_primary)->toBeFalse()
        ->and(Media::query()->find($second)->is_primary)->toBeTrue();
});

it('soft-deletes a media item and removes the underlying file', function (): void {
    $user = User::factory()->create();
    $bird = Bird::factory()->for($user, 'owner')->create();

    Sanctum::actingAs($user);

    $id = $this->postJson("/api/v1/birds/{$bird->id}/media", ['file' => UploadedFile::fake()->image('a.jpg')])->json('data.id');
    $path = Media::query()->find($id)->path;

    $this->deleteJson("/api/v1/media/{$id}")->assertNoContent();

    Storage::disk(config('media.disk'))->assertMissing($path);
    expect(Media::withTrashed()->find($id)->trashed())->toBeTrue();
});

it('forbids deleting another users media', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $bird = Bird::factory()->for($owner, 'owner')->create();
    $media = Media::factory()->create(['model_type' => Bird::class, 'model_id' => $bird->id]);

    Sanctum::actingAs($stranger);

    $this->deleteJson("/api/v1/media/{$media->id}")->assertForbidden();
});
