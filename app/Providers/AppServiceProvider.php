<?php

namespace App\Providers;

use App\Services\Tenant\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Enforce strong password policy in production while keeping offline test fixtures fast
        Password::defaults(function () {
            $rule = Password::min(8)->max(128);

            return $this->app->isProduction()
                ? $rule->min(12)->letters()->mixedCase()->numbers()->uncompromised()
                : $rule;
        });

        // Guarantee queued jobs never inherit or leak static TenantContext across worker jobs
        Queue::before(static fn () => TenantContext::clear());
        Queue::after(static fn () => TenantContext::clear());
        Queue::failing(static fn () => TenantContext::clear());

        $this->configureRateLimiters();
    }

    /**
     * Register layered application rate limiters for authentication, public checkout, AI, and APIs.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('auth-sensitive', function (Request $request): array {
            $actor = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return [
                Limit::perMinute(10)->by('auth-sensitive:' . $actor),
                Limit::perMinute(25)->by('auth-sensitive-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(5)->by('pw-reset-ip:' . $request->ip()),
                Limit::perHour(10)->by('pw-reset-email:' . ($email !== '' ? $email : $request->ip())),
            ];
        });

        RateLimiter::for('public-checkout', function (Request $request): array {
            $slug = (string) $request->route('business_slug', 'global');

            return [
                Limit::perMinute(15)->by('checkout-ip:' . $request->ip() . '|' . $slug),
                Limit::perMinute(120)->by('checkout-store:' . $slug),
            ];
        });

        RateLimiter::for('public-booking', function (Request $request): array {
            $slug = (string) $request->route('business_slug', 'global');

            return [
                Limit::perMinute(12)->by('booking-ip:' . $request->ip() . '|' . $slug),
                Limit::perMinute(60)->by('booking-store:' . $slug),
            ];
        });

        RateLimiter::for('public-tracking', function (Request $request): Limit {
            return Limit::perMinute(30)->by('tracking-ip:' . $request->ip());
        });

        RateLimiter::for('ai-requests', function (Request $request): array {
            $userId = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());
            $tenantId = (string) (TenantContext::id() ?? 'platform');

            return [
                Limit::perMinute(20)->by('ai-user:' . $userId),
                Limit::perMinute(60)->by('ai-tenant:' . $tenantId),
            ];
        });

        RateLimiter::for('external-api', function (Request $request): Limit {
            $userId = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

            return Limit::perMinute(12)->by('ext-api:' . $userId);
        });

        RateLimiter::for('pos-polling', function (Request $request): Limit {
            $userId = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

            return Limit::perMinute(120)->by('pos-poll:' . $userId);
        });
    }
}
