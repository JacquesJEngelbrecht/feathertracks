<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiters();
        $this->configurePasswordResetUrl();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('auth-register', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip() ?? 'unknown'),
        ]);

        RateLimiter::for('auth-login', fn (Request $request) => [
            Limit::perMinute(5)->by(((string) $request->input('email')).'|'.($request->ip() ?? 'unknown')),
        ]);

        RateLimiter::for('auth-forgot', fn (Request $request) => [
            Limit::perMinute(3)->by(((string) $request->input('email')).'|'.($request->ip() ?? 'unknown')),
        ]);

        RateLimiter::for('auth-reset', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip() ?? 'unknown'),
        ]);

        RateLimiter::for('auth-verify-send', fn (Request $request) => [
            Limit::perMinute(6)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip() ?? 'unknown')),
        ]);
    }

    private function configurePasswordResetUrl(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            /** @var User $notifiable */
            $base = rtrim((string) config('app.url'), '/');

            return $base.'/auth/reset-password?token='.$token.'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });
    }
}
