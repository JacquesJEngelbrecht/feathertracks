<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

it('sends a verification email to the authenticated, unverified user', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/auth/email/verification-notification');

    $response->assertOk()
        ->assertJsonPath('message', 'Verification link sent.');

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does not resend if the user is already verified', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/auth/email/verification-notification');

    $response->assertOk()
        ->assertJsonPath('message', 'Email already verified.');

    Notification::assertNothingSent();
});

it('rejects verification-notification for guests', function (): void {
    $response = $this->postJson('/api/v1/auth/email/verification-notification');

    $response->assertUnauthorized();
});

it('verifies a user via a valid signed URL', function (): void {
    Event::fake();

    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute(
        'verification.verify',
        Carbon::now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->getJson($url);

    $response->assertOk()
        ->assertJsonPath('message', 'Email verified.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

it('rejects verification with a bad hash', function (): void {
    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute(
        'verification.verify',
        Carbon::now()->addMinutes(60),
        ['id' => $user->id, 'hash' => 'not-the-right-hash'],
    );

    $response = $this->getJson($url);

    $response->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects verification when the signature is missing or invalid', function (): void {
    $user = User::factory()->unverified()->create();

    $response = $this->getJson('/api/v1/auth/email/verify/'.$user->id.'/'.sha1($user->email));

    $response->assertForbidden();
});
