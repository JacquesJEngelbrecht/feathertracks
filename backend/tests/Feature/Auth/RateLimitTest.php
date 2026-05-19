<?php

declare(strict_types=1);

use App\Models\User;

it('throttles repeated failed login attempts from the same source', function (): void {
    User::factory()->create([
        'email' => 'rl@example.com',
        'password' => 'Sup3rSecret!',
    ]);

    $payload = [
        'email' => 'rl@example.com',
        'password' => 'wrong-password',
        'device_name' => 'iPhone 17',
    ];

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', $payload)
            ->assertUnprocessable();
    }

    $response = $this->postJson('/api/v1/auth/login', $payload);

    $response->assertStatus(429);
});

it('throttles repeated forgot-password requests for the same email', function (): void {
    $payload = ['email' => 'rl-forgot@example.com'];

    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/api/v1/auth/forgot-password', $payload)
            ->assertOk();
    }

    $response = $this->postJson('/api/v1/auth/forgot-password', $payload);

    $response->assertStatus(429);
});
