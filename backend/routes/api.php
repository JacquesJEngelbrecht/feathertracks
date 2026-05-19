<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\BirdController;
use App\Http\Controllers\Api\V1\ClutchController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PairController;
use App\Http\Controllers\Api\V1\SpeciesController;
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

        Route::get('birds/{bird}/pedigree', [BirdController::class, 'pedigree']);
        Route::apiResource('birds', BirdController::class);
        Route::apiResource('pairs', PairController::class);
        Route::apiResource('pairs.clutches', ClutchController::class)->shallow();
    });

    // Public reference data.
    Route::get('species', [SpeciesController::class, 'index']);
    Route::get('species/{species:slug}', [SpeciesController::class, 'show']);
    Route::get('species/{species:slug}/mutations', [SpeciesController::class, 'mutations']);
});
