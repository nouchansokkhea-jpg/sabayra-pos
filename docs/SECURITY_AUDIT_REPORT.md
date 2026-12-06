# SABAYRA — Phase 1 Enterprise Security Audit Report

**Audit Date:** 2026-12-04  
**Scope:** Full source-code, configuration, multi-tenant architecture, authentication/MFA, RBAC, payment/financial workflows, public QR storefront, AI Center, PostgreSQL/Supabase integration, and Docker/Render deployment configuration in `sabayra-pos`.  
**Standards Referenced:** OWASP Top 10 (2021), OWASP ASVS v4.0.3, OWASP API Security Top 10 (2023), OWASP Top 10 for LLM Applications (2025), CIS Docker & NGINX Benchmarks.  
**Secret Handling:** All sensitive literals discovered during source inspection are redacted (`[REDACTED]`). Environment secret files (`.env`) were never read or logged.

---

## 1. Executive Summary

SABAYRA already implements several strong security foundations, including:
- Application-layer AES-256-CBC encryption at rest (`encrypted` casts / `Crypt::encryptString`) for `User.two_factor_secret`, `User.two_factor_recovery_codes`, `BusinessPaymentConfig.aba_api_key`, `TelegramConnection.bot_token`/`chat_id`, and `PlatformSetting` keys (`payments.bakong_api_token`, `ai.gemini_api_key`, `ai.openai_api_key`).
- Parameterized Eloquent/Query Builder SQL queries across the codebase (0 SQL injection sinks found) and JSON session serialization (`config/session.php:231`, `serializable_classes => false` in `config/cache.php:134`).
- Constant-time HMAC verification (`hash_equals`) on Telegram webhooks (`TelegramWebhookController.php:23`) and TOTP/recovery codes (`TwoFactorAuthenticationService.php:119, 290`), plus private storage and `nosniff` streaming for payment proof images (`PaymentProofService.php`, `OrderManagementController.php:288-304`).
- Read-only, business-scoped AI metrics tools (`BusinessMetricsQueryService.php`) and atomic `lockForUpdate()` AI credit ledger reservations (`AIUsageService.php`).

However, the audit identified **9 Critical**, **14 High**, **12 Medium**, and **5 Low** findings that require prioritized remediation across five strategic pillars:
1. **Multi-Tenant Isolation & RBAC (Critical)**
2. **Authentication, Session & Super Admin Protection (Critical)**
3. **API, Payment, File Upload & Database/Supabase Protection (Critical)**
4. **Web Security, Headers, Rate Limiting & WAF/Proxy Hardening (High)**
5. **Security Logging, Backup/Recovery & CI/CD Supply-Chain Controls (High)**

---

## 2. Critical Vulnerabilities

### SEC-CRIT-01: Middleware Ordering Disables `TenantScope` During Route Model Binding (Cross-Tenant BOLA / IDOR)
- **Affected Components:**
  - `bootstrap/app.php:19-22, 28-44`
  - `app/Http/Middleware/ResolveTenant.php:23-75`
  - `app/Scopes/TenantScope.php:15-20`
  - Controllers lacking manual `business_id` checks on bound models: `ProductController` (`edit`, `update`, `toggleAvailability`, `destroy`), `CategoryController` (`edit`, `update`, `toggleStatus`, `destroy`), `InventoryController` (`update`, `adjustStock`, `destroy`), `KitchenController` (`bump`), `TableController` (`update`, `destroy`, `downloadTableQrPng`, `tableStandee`), `BranchController` (`update`, `destroy`).
- **Standards:** OWASP A01:2021 (Broken Access Control), API1:2023 (Broken Object Level Authorization), ASVS V4.1.3 / V4.2.1.
- **Description & Root Cause:** `/app/*` routes attach `['web', 'auth', 'tenant']`. In Laravel's `Kernel::$middlewarePriority`, `SubstituteBindings` (part of `web`) is prioritized before non-prioritized route middleware (`ResolveTenant`). Consequently, implicit Eloquent route model bindings execute while `TenantContext::check()` is still `false`, bypassing `TenantScope` completely.
- **Business Impact:** An authenticated member of Business A can view, modify, toggle, adjust stock on, bump kitchen orders for, or delete Business B's products, categories, inventory items, tables, branches, and kitchen orders by UUID.
- **Authorized Test Verification:** PHPUnit cross-tenant test authenticating as Business A owner and issuing `GET/PUT/POST/DELETE` requests against Business B resource UUIDs on `/app/products/{product}`, `/app/categories/{category}`, `/app/inventory/{inventory}`, `/app/kitchen/orders/{order}/bump`, `/app/tables/{table}`, and `/app/branches/{branch}`.
- **Recommended Remediation:**
  1. Register `ResolveTenant` before `SubstituteBindings` via `$middleware->prependToPriorityList(SubstituteBindings::class, ResolveTenant::class)` in `bootstrap/app.php` (after `AuthenticatesRequests` / `StartSession`).
  2. Add explicit tenant ownership assertions (`abort_unless($model->business_id === $business->id, 403)`) across all route-bound controller actions as defense-in-depth, and clear `TenantContext` after each request (`try/finally`).

---

### SEC-CRIT-02: Unauthenticated Password-Reset Fallback Reflects Live Reset Token URL (`direct_reset_url`)
- **Affected Components:**
  - `app/Http/Controllers/Auth/PasswordResetLinkController.php:37-71`
  - `resources/views/auth/forgot-password.blade.php:28-40`
  - `render.yaml:27-30` (`MAIL_MAILER=log`)
- **Standards:** OWASP A07:2021 (Identification & Authentication Failures), ASVS V2.5.1 / V2.5.2 / V2.5.4.
- **Description & Root Cause:** When `Password::sendResetLink()` throws any `\Throwable` (e.g., unreachable SMTP server or transport error), the `catch` block calls `Password::createToken($user)` and flashes `direct_reset_url` back into the session, which `forgot-password.blade.php` renders as a clickable reset link directly to the unauthenticated caller. Additionally, lines 39–41 disclose whether an email exists and line 70 reflects raw `$e->getMessage()`.
- **Business Impact:** Full unauthenticated account takeover of any user or Super Admin account whenever mail delivery fails.
- **Authorized Test Verification:** PHPUnit test mocking mailer transport failure on `POST /forgot-password` and asserting the response never contains `reset-password/` token URLs, session `direct_reset_url`, or raw exception details, and returns identical responses for existing and non-existing emails.
- **Recommended Remediation:** Remove `direct_reset_url` generation and view rendering completely; return uniform non-enumerating status messages; log mail transport failures server-side only; add strict rate limiting on `POST /forgot-password` and `POST /reset-password`.

---

### SEC-CRIT-03: Hardcoded Privileged Credentials & Production Container Entrypoint Password Overwrite
- **Affected Components:**
  - `app/Console/Commands/CreateSuperAdminCommand.php:17-20, 40-49`
  - `database/seeders/SuperAdminSeeder.php:19-29`
  - `database/seeders/DemoBusinessSeeder.php:34-59`
  - `docker/entrypoint.sh:57-61`
- **Standards:** OWASP A07:2021, ASVS V2.10.4 / V14.1.4.
- **Description & Root Cause:** Default Super Admin and demo passwords (`[REDACTED]`) are hardcoded in `CreateSuperAdminCommand`, `SuperAdminSeeder`, and `DemoBusinessSeeder`. Worse, `docker/entrypoint.sh:60-61` runs `DemoBusinessSeeder` and `app:create-super-admin` (`User::updateOrCreate`) on every container boot when `RUN_MIGRATIONS=true`, resetting Super Admin credentials to hardcoded values in production.
- **Business Impact:** Unauthorized Super Admin platform takeover across all tenants, configurations, and encrypted payment/AI keys.
- **Authorized Test Verification:** Automated command & config test verifying `app:create-super-admin` fails closed without explicit credentials/env vars, never overwrites existing passwords unless `--reset-password` is explicitly passed interactively in CLI, and `docker/entrypoint.sh` never seeds demo accounts in production.
- **Recommended Remediation:** Remove all hardcoded passwords from commands/seeders; read bootstrap credentials from secret env vars (`SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`) with `firstOrCreate` (never silently resetting existing passwords); restrict `DemoBusinessSeeder` strictly to `local`/`testing` environments; remove automatic demo/admin seeding from `docker/entrypoint.sh`.

---

### SEC-CRIT-04: Global Spatie Role Bleed & Missing Role-Based Access Control (RBAC) Across `/app/*`
- **Affected Components:**
  - `config/permission.php:151` (`teams => false`)
  - `app/Models/User.php:176-187` (`canManageBusinessSettings`)
  - `app/Services/AI/AiAccessService.php:40-44`
  - `app/Http/Controllers/Business/StaffController.php:118-208`
  - `app/Services/Business/OwnershipTransferService.php:95-98`
  - `routes/business.php:59-293` and 35+ `Business\*` controllers (`OrderManagementController`, `PosController`, `ReportController`, `ProductController`, `InventoryController`, `BranchController`, `CouponController`, `HappyHourController`, `SupplierController`, etc.)
- **Standards:** OWASP A01:2021, API5:2023 (Broken Function Level Authorization), ASVS V4.1.2 / V4.2.2.
- **Description & Root Cause:**
  1. Spatie roles are global (`teams => false`). A user who owns Business A (receiving global Spatie role `owner` with `manage_settings`) and joins Business B as a `waiter` passes `$user->canManageBusinessSettings($businessB)` (`User.php:186`) and `AiAccessService::canAccess()`, gaining full payment/tax/Telegram/storefront settings control in Business B. Demoted or removed staff also retain stale global Spatie roles.
  2. `routes/business.php` defines zero role middleware, allowing low-privilege roles (`waiter`, `kitchen`, `inventory`, `cashier`) to approve payment proofs, mark orders paid/refunded, export full customer/financial CSVs, close other cashiers' POS shifts (`PosController::closeSession`), and mutate products, branches, inventory, coupons, and storefront templates.
- **Business Impact:** Privilege escalation across tenants and unauthorized financial, catalog, and PII operations by low-privilege staff.
- **Authorized Test Verification:** PHPUnit RBAC matrix tests verifying: (a) Owner of Business A invited as `waiter` in Business B gets `403` on Business B settings/payments/reports/staff; (b) `waiter`, `kitchen`, `cashier`, and `inventory` roles are restricted strictly to their permitted business operations.
- **Recommended Remediation:** Implement centralized per-tenant capability authorization (`BusinessPermissionService` + `EnsureBusinessRole` middleware + `User::hasBusinessPermission($business, $ability)`) derived strictly from `BusinessMember.role` (and `isOwnerOf` / `isSuperAdmin`), removing global Spatie permission fallbacks on tenant resources. Enforce role middleware across all `/app/*` routes and restrict `PosController::closeSession` to the shift owner or `owner`/`manager`.

---

### SEC-CRIT-05: Cross-Tenant Recipe Overwrite & Unscoped Foreign Key Binding
- **Affected Components:**
  - `app/Http/Controllers/Business/RecipeController.php:38-88`
  - `app/Http/Controllers/Public/OrderCheckoutController.php:73-76, 187`
  - `app/Http/Controllers/Business/PosController.php:194, 266-278, 382`
  - `ProductController`, `ReservationController`, `SupplierController`, `StaffController`, `TableController`, `PrinterController`, `WaitlistController`, `DeliveryZoneController`, `ArAssistantController`, `HappyHourController`
  - 9 business models missing `BelongsToTenant` (`ArAsset`, `Coupon`, `CustomerReview`, `CustomerWaitlist`, `DeliveryZone`, `HappyHour`, `Printer`, `Referral`, `Reservation`)
- **Standards:** OWASP A01:2021, API1:2023 / API3:2023, ASVS V4.2.1 / V5.1.3.
- **Description & Root Cause:** `RecipeController::store` validates `exists:products,id` and `exists:inventory_items,id` without `where('business_id', $business->id)` and executes `Recipe::updateOrCreate(['product_id' => ...])`, allowing Tenant A to overwrite Tenant B's recipes. Similarly, 11 controllers use unscoped `exists:` rules (allowing Tenant A to link Tenant B's `category_id`, `addons`, `branch_id`, or `variant_id` — notably `PosController:382` and `OrderCheckoutController:187` persist raw `$itemData['variant_id']` even when tenant-scoped variant lookup returns `null`). Nine tenant-owned models also lack `BelongsToTenant`.
- **Business Impact:** Cross-tenant data corruption, recipe destruction, and cross-tenant metadata disclosure on orders/menus.
- **Authorized Test Verification:** PHPUnit tests submitting Business B's `product_id`, `category_id`, `variant_id`, `addon_id`, `inventory_item_id`, and `branch_id` into Business A mutations and asserting `422` / `null` safe handling.
- **Recommended Remediation:** Add `BelongsToTenant` to all 9 tenant models; scope all `Rule::exists(...)` validations with `->where('business_id', $business->id)`; persist `$variant?->id` instead of raw request `variant_id`; harden `BelongsToTenant::creating` to always enforce `TenantContext::id()` when active.

---

### SEC-CRIT-06: Stored XSS on Shared-Origin Public Storefront (`{!! $fontFamily !!}`) & Inline JS Event Handlers
- **Affected Components:**
  - `resources/views/public/menu.blade.php:48-57, 867`
  - `app/Http/Controllers/Business/SettingController.php:329-331, 380-382`
  - `app/Http/Controllers/Business/StorefrontTemplateController.php:118-119`
  - `resources/views/business/inventory/index.blade.php:148`
  - `resources/views/business/printers/index.blade.php:191`
  - `resources/views/business/tables/index.blade.php:249`
  - `resources/views/business/settings/partials/payment-tax.blade.php:566, 569`
  - `resources/views/business/dashboard.blade.php:30`, `guides/order_flow.blade.php:72`, `qr/index.blade.php:55-56`, `business-info.blade.php:27`
- **Standards:** OWASP A03:2021 (Injection / XSS), ASVS V5.3.3 / V5.3.6.
- **Description & Root Cause:** `public/menu.blade.php:56` outputs `theme_settings['font']` via unescaped `{!! $fontFamily !!}` inside `<style>`. Because public storefronts (`/{slug}`), merchant workspaces (`/app/*`), and Super Admin (`/admin/*`) share the same origin, breaking out of `<style>` executes arbitrary JS in the context of any merchant or Super Admin viewing the menu. Additionally, several Blade views interpolate `{{ $name }}` inside single-quoted `onsubmit="return confirm('...')"` attributes (where HTML entity decoding precedes JS parsing) or render unquoted `old('tax_percent')` inside `<script>`.
- **Business Impact:** Cross-tenant and Super Admin session/CSRF compromise and storefront payment page tampering.
- **Authorized Test Verification:** PHPUnit test attempting to save unapproved font/color strings (asserting `422`) and verifying rendered storefront HTML escapes/maps fonts strictly from an allowlist.
- **Recommended Remediation:** Map `font` strictly through a hardcoded server-side allowlist; enforce hex color regex `/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/` on theme colors; replace inline JS string interpolations with `@js(...)` / `(float)` casts.

---

### SEC-CRIT-07: ABA PayWay Webhook Signature Scope Bypass & Missing Amount/Currency Validation
- **Affected Components:**
  - `app/Services/Payment/AbaPayWayService.php:170, 364-378, 418-488, 541-576`
- **Standards:** OWASP A08:2021 (Software & Data Integrity Failures), API6:2023, ASVS V13.2.2.
- **Description & Root Cause:** `handleWebhookCallback()` accepts a fallback signature `$expectedTranSig = base64_encode(hash_hmac('sha512', $reference . $request->input('status', ''), $apiKey, true))` that does not sign `payment_status`, `amount`, or `currency`, yet line 471 settles the order if `payment_status === 'APPROVED'`. Webhook settlement also skips verifying `amount` and `currency` against the `PaymentTransaction` record and allows settling `cancelled` orders.
- **Business Impact:** Fraudulent order settlement without actual payment or via underpaid/mismatched-currency transactions.
- **Authorized Test Verification:** PHPUnit webhook security tests verifying: (a) full raw-body HMAC is required; (b) mismatched `amount` or `currency` is rejected; (c) cancelled orders are not marked active/paid silently.
- **Recommended Remediation:** Remove the partial-field `$expectedTranSig` fallback so only full raw-body HMAC-SHA512 signatures validate; enforce exact currency match and amount comparison (`abs($paid - $expected) <= 0.01`) in both webhook and polling verification; guard against settling cancelled orders; fix KHR amount handling in `createOrderTransaction`.

---

### SEC-CRIT-08: Unauthenticated `/debug-db` Endpoint Exposing Database Metadata & Schema
- **Affected Components:** `routes/web.php:13-28`
- **Standards:** OWASP A05:2021 (Security Misconfiguration), API9:2023, ASVS V14.3.2 / V14.3.3.
- **Description & Root Cause:** `GET /debug-db` is publicly accessible without authentication and returns the active database driver, database name, every table name in `public`, and raw PDO exception messages on failure.
- **Business Impact:** Reconnaissance disclosure of internal schema and database connection error strings.
- **Authorized Test Verification:** PHPUnit test asserting `GET /debug-db` does not expose schema metadata (`404`).
- **Recommended Remediation:** Delete `/debug-db` from `routes/web.php` (relying on `/up` for platform health checks).

---

### SEC-CRIT-09: Missing PostgreSQL / Supabase Row-Level Security (RLS) on `public` Schema Tables & `.dockerignore` Absence
- **Affected Components:**
  - `database/migrations/*` (all tables in `public` schema without RLS)
  - `config/database.php:94-111`
  - `Dockerfile:10, 41` (missing `.dockerignore`)
- **Standards:** OWASP A01:2021 / A05:2021, CIS PostgreSQL & Docker Benchmarks, ASVS V4.1.5 / V14.1.4.
- **Description & Root Cause:**
  1. When deployed against Supabase PostgreSQL (`public` schema), PostgREST exposes tables without RLS to callers holding the public `SUPABASE_ANON_KEY`. Zero migrations enable RLS or revoke `anon`/`authenticated` privileges.
  2. Absence of `.dockerignore` causes `COPY . .` in `Dockerfile` to copy `.env*`, `.git/`, local SQLite files, and build artifacts into Docker image layers if present in build context.
- **Business Impact:** Direct PostgREST data exposure if Supabase Data API is enabled on `public`; secret leakage inside container image layers.
- **Authorized Test Verification:** Migration inspection / PostgreSQL schema check verifying RLS enablement + `anon`/`authenticated` privilege revocation on `pgsql`, and verification of `.dockerignore` coverage.
- **Recommended Remediation:** Add an idempotent PostgreSQL migration enabling RLS (`ENABLE ROW LEVEL SECURITY`) across all `public` tables and revoking `ALL` privileges from `anon` and `authenticated` roles (while Laravel's backend DB role continues operating); create a strict `.dockerignore`.

---

## 3. High Vulnerabilities

| ID | Vulnerability | Affected Components | Standards | Remediation Summary |
|---|---|---|---|---|
| **SEC-HIGH-01** | **Suspended Users & Businesses Not Blocked + Business Self-Unsuspension** | `LoginRequest.php:55-84`, `TwoFactorChallengeController.php:130`, `ResolveTenant.php:69-104`, `BusinessWorkspaceController.php:190`, `Business\SettingController.php:319,376,391`, `Admin\UserController.php:71,86` | OWASP A01/A07, ASVS V3.3.3, V4.1.3 | Enforce `user->status === 'active'` at login, 2FA, and via `EnsureAccountIsActive` middleware (revoking sessions on suspension); block suspended businesses in `ResolveTenant` and prevent `SettingController` from overwriting `suspended` status. |
| **SEC-HIGH-02** | **No Mandatory MFA for Super Admins, No Admin 2FA Route Access & 400-Day Remember-Me Bypass** | `RequireSuperAdmin.php`, `TwoFactorAuthenticationService.php:206`, `TwoFactorChallengeController.php:91`, `routes/business.php:284-292`, `layouts/admin.blade.php` | OWASP A07, ASVS V2.7.1, V2.8.6, V3.3.2 | Expose user-level `/account/security` routes (2FA & sessions) outside tenant middleware for Super Admins; enforce Super Admin MFA policy (configurable enforcement gate); revoke other sessions & rotate `remember_token` when enabling/disabling 2FA; disallow persistent remember-me bypass for Super Admins. |
| **SEC-HIGH-03** | **Active Sessions Persist After Password Change / Reset** | `Auth\PasswordController.php:17`, `Business\SettingController.php:565`, `NewPasswordController.php:44`, `Admin\UserController.php:74`, `bootstrap/app.php` | OWASP A07, ASVS V3.3.3 | Enable `AuthenticateSession` middleware on `web` routes; revoke other/all database sessions and rotate `remember_token` on every password update or reset. |
| **SEC-HIGH-04** | **Email Verification Non-Functional (`MustVerifyEmail` Missing) & Unauthenticated Re-Auth Gaps** | `app/Models/User.php:13`, `ProfileController.php:28`, `Business\SettingController.php:524`, `TwoFactorController.php:21`, `Admin\UserController.php:57`, `Admin\SettingController.php:50` | OWASP A07, ASVS V2.1.11, V2.2.3 | Implement `MustVerifyEmail` on `User`; require `current_password` when changing account email or initiating 2FA setup; require `password.confirm` on sensitive Super Admin user/platform mutations. |
| **SEC-HIGH-05** | **Supabase Storage Disables SSL Verification (`SUPABASE_VERIFY_SSL=false`) & Trusts Client Extensions** | `config/services.php:26`, `SupabaseStorageService.php:19-68,95-115`, `.env.example:40`, `render.yaml` | OWASP A02/A04, ASVS V9.2.1, V12.1.1 | Default `SUPABASE_VERIFY_SSL=true` (force `true` in production); remove direct `env()` calls in `SupabaseStorageService`; derive file extension from verified `finfo` MIME bytes; add HTTP timeouts and path-traversal guards. |
| **SEC-HIGH-06** | **`APP_DEBUG` Defaults to `true` & `DB_SSLMODE=prefer` Downgrade Risk** | `config/app.php:42`, `config/database.php:95`, `render.yaml:63-64`, `.env.example:32` | OWASP A02/A05, ASVS V9.2.1, V14.3.3 | Default `APP_DEBUG` to `false` in `config/app.php`; default production `DB_SSLMODE` to `require` in `render.yaml` and `config/database.php`. |
| **SEC-HIGH-07** | **Missing HTTP Security Headers & Hardened Nginx/PHP Limits** | `bootstrap/app.php`, `docker/nginx.conf`, `docker/php.ini`, `docker/entrypoint.sh` | OWASP A05, ASVS V14.4.1–14.4.7, CIS NGINX | Add `SecurityHeaders` middleware (`CSP` with `frame-ancestors 'self'`, `HSTS` over HTTPS, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `X-Frame-Options`); harden `nginx.conf` (`server_tokens off`, `try_files $uri =404`, block `/storage/*.php`, dotfile deny, sensible body size) and `php.ini` (`expose_php = Off`, `cgi.fix_pathinfo = 0`, `display_errors = Off`). |
| **SEC-HIGH-08** | **Container Queue Worker Runs as `root` & Silent Ephemeral SQLite Failover** | `docker/supervisord.conf:27-38`, `docker/entrypoint.sh:23-55` | OWASP A05, CIS Docker 4.1 | Run `laravel-worker` as `user=www-data`; remove world-writable `chmod 666 database.sqlite` and remove silent production SQLite failover so DB outages fail closed rather than creating split-brain ephemeral data. |
| **SEC-HIGH-09** | **Wildcard `trustProxies(at: '*')` & Missing Rate Limiters Across Auth, Checkout, Booking & AI** | `bootstrap/app.php:29`, `AppServiceProvider.php`, `routes/auth.php`, `routes/public_menu.php`, `routes/business.php`, `LoginRequest.php`, `TwoFactorChallengeController.php` | OWASP A04/A07, API4:2023, ASVS V2.2.1, V13.2.5 | Make `TRUSTED_PROXIES` configurable via env (restricting trusted headers to `X_FORWARDED_FOR \| X_FORWARDED_PROTO \| X_FORWARDED_PORT`); register named `RateLimiter` policies covering login (IP + account), 2FA (per user + challenge invalidation after 5 failures), password/register, public checkout/booking/order-status, and AI/payment-test endpoints. |
| **SEC-HIGH-10** | **Unauthenticated Order & Booking Enumeration Exposing Customer PII** | `PublicMenuController.php:182-219`, `PublicBookingController.php:188,237-248`, `booking-status.blade.php:36` | OWASP A01, API1:2023, ASVS V4.2.1 | Enforce valid HMAC `?token=` on `/{slug}/order/{order_number}` (and `business->status === 'active'`); increase `booking_code` entropy (`>= 10` CSPRNG chars with uniqueness check) + mask phone number on public booking status views. |
| **SEC-HIGH-11** | **CSV Formula Injection & Unbounded Memory Export** | `ReportController.php:287-356` | OWASP A03, ASVS V5.2.1, V12.3.5 | Sanitize CSV cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` (prefixing `'`), stream via `chunk()`/`cursor()`, and sanitize download filenames. |
| **SEC-HIGH-12** | **Payment Proof Flooding & Multi-Transaction Settlement Inflation + Bakong Replay Race** | `CustomerOrderPaymentController.php:53`, `PaymentProofService.php:56-182`, `BakongKhqrService.php:211-318`, `KHQRService.php:27` | OWASP A04, API4/API6:2023, ASVS V11.1.4 | Cap active pending proofs (1 active pending, max 5 total per order), reuse existing pending `PaymentTransaction` instead of inflating paid rows, check Bakong duplicate `external_transaction_id` inside `DB::transaction` + unique DB index + recipient `toAccountId` match, and remove hardcoded `menuhub_cambodia@nbc` fallback. |
| **SEC-HIGH-13** | **POS Zero-Tender Cash Bypass, Double Recipe Stock Deduction & Negative Price/Stock Controls** | `PosController.php:271,405-412`, `OrderCheckoutController.php:137,205,280`, `OrderManagementController.php:124`, `KitchenController.php:147`, `RecipeDeductionService.php`, `ProductController.php:116`, `ProductImportController.php:113` | OWASP A04, API6:2023, ASVS V11.1.4 | Enforce `amount_tendered >= total_amount` on cash POS sales; audit/cap POS discounts; make `RecipeDeductionService` idempotent per `(order_id)` with `lockForUpdate()`; require `is_available = true` and sufficient stock when `track_inventory` is active; enforce non-negative prices/adjustments and row caps in CSV imports. |
| **SEC-HIGH-14** | **SSRF / Bearer Token Exfiltration via `bakong_api_base_url` & AI `model` Path Injection** | `Admin\SettingController.php:55,212`, `BakongKhqrService.php:71,200,330`, `AIManager.php:337`, `GeminiProvider.php:43` | OWASP A10:2021 (SSRF), ASVS V12.6.1 | Restrict `bakong_api_base_url` strictly to official NBC Bakong hostnames (`api-bakong.nbc.gov.kh`, `sit-api-bakong.nbc.gov.kh`); validate AI `model` against configured provider allowlists and `/^[A-Za-z0-9._-]+$/`. |

---

## 4. Medium & Low Findings Summary

### Medium Findings
- **SEC-MED-01 (Supply Chain / CI):** Missing `.github/workflows` CI security pipeline & `.github/dependabot.yml`; Windows backslash in `phpunit.xml:4` (`vendor\autoload.php`); `npm install` instead of `npm ci` in `Dockerfile`.
- **SEC-MED-02 (Audit Log Integrity):** `security_logs.business_id` uses `ON DELETE CASCADE` (destroying audit trails on business deletion) and `SecurityLog` lacks model-level update/delete immutability guards.
- **SEC-MED-03 (Unlogged Super Admin Actions):** `Admin\UserController`, `Admin\BusinessController`, `Admin\PlanController`, `Admin\SubscriptionController`, `Admin\PaymentController`, and `Admin\SettingController` do not write `SecurityLog` audit trails, and `/admin/activity-logs` queries unused `spatie/laravel-activitylog` instead of unified security/admin audit logs.
- **SEC-MED-04 (Production Logging & Session Config):** `render.yaml` omits `LOG_CHANNEL=stderr`, `LOG_LEVEL=info`, `SESSION_SECURE_COOKIE=true`, and `SESSION_ENCRYPT=true`; `config/session.php` defaults `encrypt => false` and `secure => null`.
- **SEC-MED-05 (Account Enumeration & Timing):** `LoginRequest::validateCredentials()` skips `Timebox` / dummy hash check when user is absent; `StaffController::store()` silently attaches existing users without consent and discloses their full name.
- **SEC-MED-06 (TOTP Replay Window & TOCTOU):** `TwoFactorAuthenticationService::verifyCode()` uses `Cache::has` + `Cache::put` (`60s` TTL for a `90s` window) instead of atomic `Cache::add` with `>= 120s` TTL.
- **SEC-MED-07 (Password Policy & Mass Assignment):** No `Password::defaults()` policy in `AppServiceProvider`; privileged fields (`is_super_admin`, `status`, `two_factor_*`) included in `User::$fillable`.
- **SEC-MED-08 (Storefront `cost_price` Exposure & Checkout 500 Error Leak):** `public/menu.blade.php` serializes full `$product` Eloquent model (exposing `cost_price`, `stock_quantity`, `batch_number`); `OrderCheckoutController:322` returns raw `$e->getMessage()` in HTTP 500 JSON; `BakongKhqrService` logs/stores unsanitized exception text.
- **SEC-MED-09 (Input Validation Hardening):** Unconstrained `url` rule accepts non-HTTP schemes (`ArAssistantController`, `ProductController`, `SettingController`, `CategoryController`); Telegram `bot_token` lacks format regex; `items.*.options` and `pos_metadata` lack key/size caps; `TableController` QR download filename unsanitized; `CouponController` percentage discount lacks `max:100`; `SupplierController::updatePoStatus` lacks idempotency on `received`.
- **SEC-MED-10 (AI Hardening):** Missing RBAC on `AiInsightController` (`menuAudit`, `sentimentRadar`, `upsellPairings`) and `AiMenuBuilderController` (plus missing input validation on `items`); unbounded tool calls per round in `AIManager`; `ai_timeout_seconds` allows `120s` multiplying past PHP timeout; prompt-injection untrusted-data framing needed in `BusinessAssistantService`.
- **SEC-MED-11 (Tenant Edge Cases & Branch Isolation):** `User::businesses()` missing `wherePivot('is_active', true)`; `User::businessMemberships()` subject to `TenantScope` when checking cross-business membership; `BusinessMember.branch_id` not enforced on branch operational queries; `CustomerController::show` null-phone `orWhere` bug; `HelpCenterController` missing `business_id` on `SupportTicket`.
- **SEC-MED-12 (PostgreSQL Foreign Key Indexes & Hardcoded Host Defaults):** Missing `business_id` / FK indexes on 11+ multi-tenant tables in PostgreSQL; hardcoded Supabase hostname default in `config/database.php:101` and `render.yaml:70`.

### Low Findings
- **SEC-LOW-01:** Hardcoded unused `secret_pin_word` in `config/subscription.php`.
- **SEC-LOW-02:** 40-bit recovery code entropy (`random_bytes(5)`) & unsalted SHA-256 digest in `TwoFactorAuthenticationService`, plus missing `Cache-Control: no-store` on 2FA views.
- **SEC-LOW-03:** Missing reserved-slug denylist (`admin`, `app`, `login`, `webhooks`, `up`, etc.) when creating/updating business slugs.
- **SEC-LOW-04:** Unescaped `$business->name` in HTML-mode Telegram daily summary (`BusinessNotificationService.php:385`) & third-party `api.qrserver.com` leak in QR views.
- **SEC-LOW-05:** `Admin\SettingController::index` renders raw `database_host` in UI; Super Admin accounts without an owned business do not receive email/log alerts on suspicious logins.
