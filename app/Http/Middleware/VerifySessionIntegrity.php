<?php

namespace App\Http\Middleware;

use App\Services\Security\SecurityActivityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifySessionIntegrity
{
    /**
     * Enforce session password-hash integrity across devices, restrict Super Admin
     * persistent remember-me bypasses, and enforce Super Admin / absolute session timeouts.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! $request->user()) {
            return $next($request);
        }

        $user = $request->user();
        $session = $request->session();

        // 1. Disallow persistent remember-me auto-login for Super Admins or 2FA-enabled users without fresh challenge
        if (Auth::guard('web')->viaRemember() && ($user->isSuperAdmin() || $user->hasEnabledTwoFactorAuthentication())) {
            return $this->terminateSession($request, $user, 'remember_reauth_required', 'Please sign in again to verify your session.');
        }

        // 2. Verify password hash has not changed since this session was authenticated
        $currentPasswordHash = (string) $user->getAuthPassword();
        if ($currentPasswordHash !== '') {
            $hashKey = 'sabayra_pw_hash_' . $user->getAuthIdentifier();
            $storedHash = $session->get($hashKey);

            if (is_string($storedHash) && $storedHash !== '' && ! hash_equals($storedHash, $currentPasswordHash)) {
                return $this->terminateSession($request, $user, 'password_changed_invalidation', 'Your password was changed. Please sign in again.');
            }

            if ($storedHash === null) {
                $session->put($hashKey, $currentPasswordHash);
            }
        }

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $nowTimestamp = now()->timestamp;

        // 3. Enforce absolute session lifetime cap
        $absoluteMinutes = (int) config('security.absolute_session_lifetime_minutes', 480);
        if ($absoluteMinutes > 0) {
            $authStartedAtKey = 'sabayra_auth_started_at_' . $user->getAuthIdentifier();
            $startedAt = (int) $session->get($authStartedAtKey, 0);

            if ($startedAt > 0 && ($nowTimestamp - $startedAt) > ($absoluteMinutes * 60)) {
                return $this->terminateSession($request, $user, 'absolute_timeout', 'Your session expired. Please sign in again.');
            }

            if ($startedAt === 0) {
                $session->put($authStartedAtKey, $nowTimestamp);
            }
        }

        // 4. Enforce idle timeout on Super Admin routes (/admin/*)
        if ($request->is('admin*')) {
            $adminIdleMinutes = (int) config('security.admin_idle_timeout_minutes', 30);
            if ($adminIdleMinutes > 0) {
                $adminSeenKey = 'sabayra_admin_last_seen_' . $user->getAuthIdentifier();
                $lastAdminSeen = (int) $session->get($adminSeenKey, 0);

                if ($lastAdminSeen > 0 && ($nowTimestamp - $lastAdminSeen) > ($adminIdleMinutes * 60)) {
                    return $this->terminateSession($request, $user, 'admin_idle_timeout', 'Your administrator session timed out due to inactivity.');
                }

                $session->put($adminSeenKey, $nowTimestamp);
            }
        }

        $response = $next($request);

        // Keep stored password hash synchronized if the current request rotated the user's own password
        $freshUser = Auth::guard('web')->user();
        if ($freshUser && $request->hasSession()) {
            $freshHash = (string) $freshUser->getAuthPassword();
            if ($freshHash !== '') {
                $request->session()->put('sabayra_pw_hash_' . $freshUser->getAuthIdentifier(), $freshHash);
            }
        }

        return $response;
    }

    /**
     * Log out and invalidate a compromised or expired session safely.
     */
    private function terminateSession(Request $request, mixed $user, string $reason, string $message): Response
    {
        if ($user instanceof \App\Models\User) {
            app(SecurityActivityService::class)->record($user, 'logout', $request, [
                'reason' => $reason,
            ]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->with('status', $message);
    }
}
