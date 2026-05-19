<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\BirdController;
use App\Http\Controllers\Api\V1\ClutchController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\HealthEventController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PairController;
use App\Http\Controllers\Api\V1\SpeciesController;
use App\Http\Controllers\Api\V1\TransferController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:auth-register');

        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:auth-login');

        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])
            ->middleware('throttle:auth-forgot')
            ->name('password.email');

        Route::post('reset-password', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:auth-reset')
            ->name('password.reset');

        Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware('signed')
            ->name('verification.verify');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);

            Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
                ->middleware('throttle:auth-verify-send');
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('dashboard', DashboardController::class);
        Route::get('activity', [ActivityController::class, 'index']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead']);

        Route::get('birds/{bird}/pedigree', [BirdController::class, 'pedigree']);
        Route::apiResource('birds', BirdController::class);
        Route::apiResource('birds.health-events', HealthEventController::class)
            ->shallow()
            ->parameters(['health-events' => 'healthEvent']);
        Route::apiResource('pairs', PairController::class);
        Route::apiResource('pairs.clutches', ClutchController::class)->shallow();

        Route::get('transfers', [TransferController::class, 'index']);
        Route::get('birds/{bird}/transfers', [TransferController::class, 'indexForBird']);
        Route::post('birds/{bird}/transfers', [TransferController::class, 'store']);
        Route::get('transfers/{transfer}', [TransferController::class, 'show']);
        Route::post('transfers/{transfer}/complete', [TransferController::class, 'complete']);
        Route::post('transfers/{transfer}/cancel', [TransferController::class, 'cancel']);

        Route::get('birds/{bird}/media', [MediaController::class, 'indexForBird']);
        Route::post('birds/{bird}/media', [MediaController::class, 'storeForBird']);
        Route::get('clutches/{clutch}/media', [MediaController::class, 'indexForClutch']);
        Route::post('clutches/{clutch}/media', [MediaController::class, 'storeForClutch']);
        Route::get('health-events/{healthEvent}/media', [MediaController::class, 'indexForHealthEvent']);
        Route::post('health-events/{healthEvent}/media', [MediaController::class, 'storeForHealthEvent']);
        Route::delete('media/{media}', [MediaController::class, 'destroy']);
        Route::post('media/{media}/primary', [MediaController::class, 'setPrimary']);
    });

    // Public reference data.
    Route::get('species', [SpeciesController::class, 'index']);
    Route::get('species/{species:slug}', [SpeciesController::class, 'show']);
    Route::get('species/{species:slug}/mutations', [SpeciesController::class, 'mutations']);
});
