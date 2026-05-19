<?php

declare(strict_types=1);

use App\Models\User;

it('logs in a user with valid credentials and returns a token', function (): void {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'Sup3rSecret!',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'Sup3rSecret!',
        'device_name' => 'iPhone 17',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['user' => ['id', 'email', 'role'], 'token'])
        ->assertJsonPath('user.email', 'login@example.com');

    expect($user->tokens()->count())->toBe(1);
});

it('rejects login with wrong password', function (): void {
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'Sup3rSecret!',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'wrong-password',
        'device_name' => 'iPhone 17',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('rejects login for unknown email', function (): void {
    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'ghost@example.com',
        'password' => 'whatever',
        'device_name' => 'iPhone 17',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('rejects login with missing fields', function (): void {
    $response = $this->postJson('/api/v1/auth/login', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'device_name']);
});
