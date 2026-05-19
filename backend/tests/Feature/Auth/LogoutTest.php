<?php

declare(strict_types=1);

use App\Models\User;

it('logs out an authenticated user and revokes the current token', function (): void {
    $user = User::factory()->create();
    $plainText = $user->createToken('iPhone 17')->plainTextToken;

    expect($user->tokens()->count())->toBe(1);

    $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
        ->postJson('/api/v1/auth/logout');

    $response->assertOk()
        ->assertJsonPath('message', 'Logged out.');

    expect($user->fresh()->tokens()->count())->toBe(0);
});

it('rejects logout for unauthenticated requests', function (): void {
    $response = $this->postJson('/api/v1/auth/logout');

    $response->assertUnauthorized();
});
