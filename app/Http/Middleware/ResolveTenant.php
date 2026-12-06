<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\BusinessSetting;
use App\Services\Security\SecurityActivityService;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Prevent any stale tenant leakage across requests in long-lived workers
        TenantContext::clear();

        $business = null;

        // 1. Resolve from route parameter if present ({business_slug} or {business})
        $routeParam = $request->route('business_slug') ?? $request->route('business');

        if ($routeParam instanceof Business) {
            $business = $routeParam;
        } elseif (is_string($routeParam) && $routeParam !== '') {
            if (Str::isUuid($routeParam)) {
                $business = Business::find($routeParam);
            } else {
                $decoded = urldecode($routeParam);
                $business = Business::where('slug', $decoded)->orWhere('slug', $routeParam)->first();
            }

            if (!$business) {
                abort(404, 'Business not found.');
            }
        }

        // 2. Resolve from authenticated session (or authorized deep-link ?business= selector) for /app routes
        $user = $request->user();
        if (!$business && $user) {
            $requestedBusinessId = $request->is('app*') ? $request->query('business') : null;
            if (is_string($requestedBusinessId) && Str::isUuid($requestedBusinessId)) {
                $requestedCandidate = Business::find($requestedBusinessId);
                if ($requestedCandidate && $user->belongsToBusiness($requestedCandidate)) {
                    $business = $requestedCandidate;
                    session(['active_business_id' => $business->id]);
                }
            }

            $activeBusinessId = session('active_business_id');

            if (!$business && $activeBusinessId && is_string($activeBusinessId) && Str::isUuid($activeBusinessId)) {
                $candidate = Business::find($activeBusinessId);
                if ($candidate && $user->belongsToBusiness($candidate)) {
                    $business = $candidate;
                } else {
                    session()->forget('active_business_id');
                }
            }

            // Fallback to first active business owned or joined by the user (or suspended owned business so clear 403 renders)
            if (!$business) {
                $business = $user->ownedBusinesses()->where('status', '!=', 'suspended')->first()
                    ?? $user->businesses()->where('businesses.status', '!=', 'suspended')->first()
                    ?? $user->ownedBusinesses()->first()
                    ?? $user->businesses()->first();
                if ($business) {
                    session(['active_business_id' => $business->id]);
                }
            }

            // If user has no business and is trying to access dashboard, redirect to create business
            if (!$business && $request->is('app*') && !$request->routeIs('business.create', 'business.store', 'logout')) {
                return redirect()->route('business.create');
            }
        }

        // 3. Authorization & suspension check if business is resolved
        if ($business) {
            $isPublicRoute = $request->is('menu*') || $request->routeIs('public.*');

            if ($isPublicRoute && $business->status === 'suspended') {
                abort(404, 'Business not found.');
            }

            if ($user && !$user->belongsToBusiness($business) && !$isPublicRoute) {
                abort(403, 'Unauthorized access to this business workspace.');
            }

            if (
                !$isPublicRoute
                && $business->status === 'suspended'
                && (!$user || !$user->isSuperAdmin())
                && !$request->routeIs('business.create', 'business.store', 'business.switch', 'logout')
            ) {
                abort(403, 'This business workspace has been suspended by platform administration.');
            }

            TenantContext::set($business);
            View::share('currentBusiness', $business);

            if ($user && $request->is('app*') && ! $request->routeIs('logout')) {
                $timeoutMinutes = (int) BusinessSetting::getValue($business->id, 'security.session_timeout_minutes', 0);

                if ($timeoutMinutes > 0 && $request->hasSession()) {
                    $lastSeenAt = (int) $request->session()->get('sabayra_last_seen_at', 0);

                    if ($lastSeenAt > 0 && (now()->timestamp - $lastSeenAt) > ($timeoutMinutes * 60)) {
                        app(SecurityActivityService::class)->record($user, 'logout', $request, [
                            'reason' => 'idle_timeout',
                            'timeout_minutes' => $timeoutMinutes,
                        ], $business->id);

                        Auth::guard('web')->logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();

                        if ($request->expectsJson()) {
                            return response()->json(['message' => 'Session expired due to inactivity.'], 401);
                        }

                        return redirect()->route('login')
                            ->with('status', 'Your session timed out due to inactivity. Please sign in again.');
                    }

                    $request->session()->put('sabayra_last_seen_at', now()->timestamp);
                }
            }
        }

        return $next($request);
    }

    /**
     * Clear static tenant state after response dispatch in non-test worker runtimes.
     */
    public function terminate(Request $request, Response $response): void
    {
        if (! app()->runningUnitTests()) {
            TenantContext::clear();
        }
    }
}
