<?php

namespace App\Http\Middleware;

use App\Services\Security\BusinessPermissionService;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireBusinessPermission
{
    public function __construct(public BusinessPermissionService $permissionService)
    {
    }

    /**
     * Enforce tenant-scoped role permissions for /app/* routes.
     * Supports OR-matching via pipe or variadic parameters (e.g. business.permission:manage_products|manage_inventory).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $business = TenantContext::get();

        if (! $user || ! $business) {
            abort(403, 'Active business workspace context is required.');
        }

        $expanded = [];
        foreach ($permissions as $entry) {
            foreach (explode('|', $entry) as $perm) {
                $trimmed = trim($perm);
                if ($trimmed !== '') {
                    $expanded[] = $trimmed;
                }
            }
        }

        if ($expanded !== [] && ! $this->permissionService->hasPermission($user, $business, $expanded)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You do not have permission to perform this action in this business workspace.',
                ], 403);
            }

            abort(403, 'You do not have permission to perform this action in this business workspace.');
        }

        return $next($request);
    }
}
