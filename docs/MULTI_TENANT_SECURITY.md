# SABAYRA Multi-Tenant Isolation & Authorization Documentation

## 1. Tenant Resolution & Middleware Execution Order

### Root Cause Previously Remediated
Laravel's `SubstituteBindings` middleware executes implicit route-model binding. Previously, `SubstituteBindings` ran *before* `ResolveTenant` in the `web` middleware priority list, allowing route parameters like `/app/products/{product}` to resolve cross-tenant records before `TenantContext` and `TenantScope` were initialized.

### Current Enforcement Architecture (`bootstrap/app.php` & `ResolveTenant`)
1. `$middleware->prependToPriorityList(SubstituteBindings::class, ResolveTenant::class)` guarantees `ResolveTenant` always executes *before* route-model binding resolves any `/app/*` model.
2. `ResolveTenant` clears any residual `TenantContext` state upon request entry (`TenantContext::clear()`) and clears `TenantContext` in `terminate()` after every HTTP request (as well as before/after queued jobs in `AppServiceProvider`), preventing cross-request tenant bleed in persistent workers/Octane/queues.
3. Membership validation verifies `active_business_id` against active `BusinessMember` rows (`is_active = true`) or `owner_id`. If invalid, the controller/middleware clears the invalid session key and falls back to an authorized active business or redirects safely.
4. Suspended businesses (`status === 'suspended'`) are blocked from both tenant dashboard access (`403` for non-super-admins) and public storefronts/checkouts (`404`). Merchants cannot self-unsuspend via `SettingController`.

## 2. Database-Layer & Model-Layer Tenant Scoping

- Every tenant-owned Eloquent model uses `App\Traits\BelongsToTenant`, including previously uncovered models added during remediation:
  `ArAsset`, `Coupon`, `CustomerReview`, `CustomerWaitlist`, `DeliveryZone`, `HappyHour`, `Printer`, `Referral`, `Reservation`.
- `BelongsToTenant` attaches `TenantScope`, automatically adding `WHERE business_id = <active_tenant_id>` to ORM queries whenever `TenantContext::id()` is set, and sets `business_id` automatically on `creating`.
- `User::businesses()` enforces `->wherePivot('is_active', true)` so deactivated staff lose workspace access immediately.
- `User::businessMemberships()` uses `withoutGlobalScopes()` intentionally so a user's valid membership list can be queried safely prior to active tenant selection.

## 3. Defense-in-Depth Ownership & Foreign-Key Validation

In addition to `TenantScope`, every `/app/*` resource controller enforces explicit ownership and tenant-scoped validation:

- **Controller Assertions**: Explicit `abort_if($model->business_id !== $business->id, 403)` checks guard `ProductController`, `CategoryController`, `InventoryController`, `KitchenController`, `TableController`, `BranchController`, `RecipeController`, `StaffController`, `ReservationController`, `SupplierController`, `PrinterController`, `WaitlistController`, `DeliveryZoneController`, `ArAssistantController`, `HappyHourController`, `CouponController`, `CustomerController`, `PosController`, and `HelpCenterController`.
- **Cross-Tenant Foreign Key Prevention**: Form inputs referencing foreign keys (`category_id`, `branch_id`, `addons.*`, `inventory_item_id`, `product_id`, `table_id`, `customer_id`, `waitlist_id`) validate against `Rule::exists(...)->where('business_id', $business->id)`.
- **Public Route Tenant Scoping**: `OrderCheckoutController` validates `items.*.product_id` and `items.*.addons.*` against the active storefront's `business_id` and resolves `variant_id` solely via `ProductVariant::where('product_id', $product->id)`. `PublicBookingController` scopes `service_product_id` and `staff_member_id` to `$business->id`.

## 4. Per-Business RBAC Isolation (`BusinessPermissionService` & `RequireBusinessPermission`)

Previously, permission helpers fell back to global Spatie permissions (`checkPermissionTo`), allowing a user who owned Business A to bypass role restrictions when invited as a `waiter` or `cashier` in Business B.

- **Workspace-Scoped Matrix**: `App\Services\Security\BusinessPermissionService` maps each workspace membership role (`owner`, `manager`, `cashier`, `waiter`, `kitchen`, `inventory`) to explicit per-business permissions (`manage_settings`, `manage_staff`, `manage_branches`, `manage_billing`, `manage_products`, `manage_inventory`, `manage_tables`, `use_pos`, `view_orders`, `manage_orders`, `approve_payments`, `view_kitchen`, `view_reports`, `use_ai`, `manage_marketing`, `view_customers`).
- **Middleware Enforcement**: Routes in `routes/business.php` enforce `business.permission:...` across all operational modules.
- **Role Escalation Prevention**: `StaffController` prevents a `manager` from creating, promoting to, modifying, or removing `owner` or peer `manager` accounts, and rejects self-role changes.
- **Shift Ownership**: `PosController::closeSession()` allows closing a register session only by the cashier who opened it or a user holding `manage_staff`.
