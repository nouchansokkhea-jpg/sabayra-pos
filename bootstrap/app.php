<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            \Illuminate\Support\Facades\Route::middleware(['web', 'auth', 'super_admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            \Illuminate\Support\Facades\Route::middleware(['web', 'auth', 'tenant'])
                ->prefix('app')
                ->name('business.')
                ->group(base_path('routes/business.php'));

            \Illuminate\Support\Facades\Route::middleware(['web', 'tenant'])
                ->group(base_path('routes/public_menu.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $rawProxies = trim((string) env('TRUSTED_PROXIES', ''));
        if ($rawProxies !== '') {
            $at = $rawProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $rawProxies))));
            $middleware->trustProxies(
                at: $at,
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_PROTO
                    | Request::HEADER_X_FORWARDED_PORT
            );
        }

        $middleware->validateCsrfTokens(except: [
            'webhooks/telegram',
            'webhooks/aba-payway/*',
        ]);

        // Ensure ResolveTenant always runs after StartSession/Authenticate and strictly BEFORE SubstituteBindings
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ResolveTenant::class,
        );

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\EnsureAccountIsActive::class,
            \App\Http\Middleware\VerifySessionIntegrity::class,
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->alias([
            'tenant' => \App\Http\Middleware\ResolveTenant::class,
            'super_admin' => \App\Http\Middleware\RequireSuperAdmin::class,
            'business.permission' => \App\Http\Middleware\RequireBusinessPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
