<?php

namespace App\Services\Security;

use App\Models\Business;
use App\Models\User;

class BusinessPermissionService
{
    /**
     * Authoritative per-tenant role-to-permission matrix.
     * Permissions are evaluated strictly against the user's membership role in the target business,
     * preventing cross-tenant global Spatie role bleed.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'owner' => [
            'manage_settings',
            'manage_staff',
            'manage_branches',
            'manage_products',
            'manage_categories',
            'manage_marketing',
            'view_business_reports',
            'view_customers',
            'manage_customers',
            'manage_inventory',
            'manage_recipes',
            'manage_suppliers',
            'use_pos',
            'manage_payments',
            'manage_orders',
            'manage_floor',
        ],
        'manager' => [
            'manage_staff',
            'manage_branches',
            'manage_products',
            'manage_categories',
            'manage_marketing',
            'view_business_reports',
            'view_customers',
            'manage_customers',
            'manage_inventory',
            'manage_recipes',
            'manage_suppliers',
            'use_pos',
            'manage_payments',
            'manage_orders',
            'manage_floor',
        ],
        'cashier' => [
            'view_customers',
            'use_pos',
            'manage_payments',
            'manage_orders',
            'manage_floor',
        ],
        'waiter' => [
            'manage_orders',
            'manage_floor',
        ],
        'kitchen' => [
            'manage_orders',
        ],
        'inventory' => [
            'manage_inventory',
            'manage_recipes',
            'manage_suppliers',
        ],
    ];

    /**
     * Determine whether the user holds at least one of the requested permissions in the given business.
     *
     * @param  string|list<string>  $permissions
     */
    public function hasPermission(User $user, Business|string $business, string|array $permissions): bool
    {
        if ($user->status !== null && $user->status !== 'active') {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isOwnerOf($business)) {
            return true;
        }

        $role = $user->roleInBusiness($business);
        if ($role === null) {
            return false;
        }

        $granted = self::ROLE_PERMISSIONS[$role] ?? [];
        $requiredList = is_array($permissions) ? $permissions : [$permissions];

        foreach ($requiredList as $permission) {
            if (in_array($permission, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Abort with HTTP 403 if the user lacks the required permission(s) in the target business.
     *
     * @param  string|list<string>  $permissions
     */
    public function authorize(User $user, Business|string $business, string|array $permissions): void
    {
        if (! $this->hasPermission($user, $business, $permissions)) {
            abort(403, 'You do not have permission to perform this action in this business workspace.');
        }
    }
}
