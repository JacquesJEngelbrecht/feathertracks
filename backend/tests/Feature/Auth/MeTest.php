<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns the authenticated user', function (): void {
    $user = User::factory()->create([
        'email' => 'me@example.com',
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/me');

    $response->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', 'me@example.com')
        ->assertJsonPath('data.role', UserRole::Breeder->value);
});

it('rejects unauthenticated requests to me', function (): void {
    $response = $this->getJson('/api/v1/me');

    $response->assertUnauthorized();
});
