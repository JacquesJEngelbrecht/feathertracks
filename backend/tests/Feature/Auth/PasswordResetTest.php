<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('sends a password reset link for a known user', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email' => 'forgot@example.com']);

    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'forgot@example.com',
    ]);

    $response->assertOk();
    Notification::assertSentTo($user, ResetPassword::class);
});

it('silently handles unknown email on forgot-password without revealing existence', function (): void {
    Notification::fake();

    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'ghost@example.com',
    ]);

    $response->assertOk();
    Notification::assertNothingSent();
});

it('rejects forgot-password with invalid email', function (): void {
    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'not-an-email',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('resets the password with a valid token', function (): void {
    $user = User::factory()->create(['email' => 'reset@example.com']);
    $token = Password::createToken($user);

    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ]);

    $response->assertOk();

    $user->refresh();
    expect(Hash::check('N3wPassword!', $user->password))->toBeTrue();
});

it('rejects reset with invalid token', function (): void {
    User::factory()->create(['email' => 'reset@example.com']);

    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => 'reset@example.com',
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('rejects reset with mismatched password confirmation', function (): void {
    $user = User::factory()->create(['email' => 'reset@example.com']);
    $token = Password::createToken($user);

    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'N3wPassword!',
        'password_confirmation' => 'different',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});
