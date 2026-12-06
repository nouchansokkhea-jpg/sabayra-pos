<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSuperAdmin() || ($user->status !== null && $user->status !== 'active')) {
            abort(403, 'Platform Super Admin access required.');
        }

        if (
            config('security.require_super_admin_mfa', false)
            && ! $user->hasEnabledTwoFactorAuthentication()
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Multi-factor authentication is required for Super Administrator access.',
                ], 403);
            }

            return redirect()->route('account.security.index')
                ->with('error', 'Multi-factor authentication (TOTP) must be enabled before accessing Super Admin controls.');
        }

        return $next($request);
    }
}
