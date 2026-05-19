<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;

it('registers a new user and returns a token', function (): void {
    Event::fake();

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Jane Breeder',
        'email' => 'jane@example.com',
        'password' => 'Sup3rSecret!',
        'password_confirmation' => 'Sup3rSecret!',
        'device_name' => 'iPhone 17',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'token'])
        ->assertJsonPath('user.email', 'jane@example.com')
        ->assertJsonPath('user.role', UserRole::Breeder->value);

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();
    expect($user->role)->toBe(UserRole::Breeder)
        ->and($user->tokens()->count())->toBe(1);

    Event::assertDispatched(Registered::class);
});

it('rejects registration with invalid payload', function (array $payload, array $invalidFields): void {
    $response = $this->postJson('/api/v1/auth/register', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors($invalidFields);
})->with([
    'missing name' => [
        ['email' => 'a@b.com', 'password' => 'Sup3rSecret!', 'password_confirmation' => 'Sup3rSecret!', 'device_name' => 'd'],
        ['name'],
    ],
    'invalid email' => [
        ['name' => 'X', 'email' => 'not-an-email', 'password' => 'Sup3rSecret!', 'password_confirmation' => 'Sup3rSecret!', 'device_name' => 'd'],
        ['email'],
    ],
    'password mismatch' => [
        ['name' => 'X', 'email' => 'a@b.com', 'password' => 'Sup3rSecret!', 'password_confirmation' => 'wrong', 'device_name' => 'd'],
        ['password'],
    ],
    'missing device_name' => [
        ['name' => 'X', 'email' => 'a@b.com', 'password' => 'Sup3rSecret!', 'password_confirmation' => 'Sup3rSecret!'],
        ['device_name'],
    ],
]);

it('rejects registration with a duplicate email', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'X',
        'email' => 'taken@example.com',
        'password' => 'Sup3rSecret!',
        'password_confirmation' => 'Sup3rSecret!',
        'device_name' => 'd',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});
