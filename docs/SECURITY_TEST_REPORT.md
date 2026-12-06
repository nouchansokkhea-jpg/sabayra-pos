# SABAYRA — Security Verification & Test Report

**Date:** 2026-12-05  
**Scope:** Authorized local/CI defensive verification on SABAYRA repository (`e:\menuhub`). Zero tests were executed against production (`https://sabayra-pos.onrender.com`) or external third-party APIs.

---

## 1. Automated Verification Summary

| Check | Command | Scope & Conditions | Observed Result |
|---|---|---|---|
| **Full PHPUnit Suite** | `php artisan test` | All unit & feature suites on SQLite `:memory:` with mocked external HTTP/Mail | **Passed:** `201 / 201` tests (`1,606` assertions) in `44,869 ms` |
| **Security Hardening Suite** | `php artisan test tests/Feature/EnterpriseSecurityHardeningTest.php` | 8 targeted security tests | **Passed:** `8 / 8` tests (`77` assertions) in `5,682 ms` |
| **Payment & Multi-Tenant Regression** | `php artisan test tests/Feature/PaymentAndTaxUpgradeTest.php tests/Feature/OrderFlowAndPrinterTest.php tests/Feature/SabayraAiInsightsAndSecurityTest.php tests/Feature/SabayraAiMarketingStudioTest.php` | Cross-tenant binding (`404`) & payment security | **Passed:** `16 / 16` tests (`207` assertions) in `7,329 ms` |
| **2FA & AI Provider Suites** | `TwoFactorAuthenticationTest` + `SabayraAiProviderTest` | Auth 2FA throttling & Admin plan audit | **Passed:** `5 / 5` (`104` assertions) & `8 / 8` (`48` assertions) |
| **PHP Syntax Lint** | `php -l` across modified/added PHP files | All `122` modified/created PHP files | **Passed:** `0` syntax errors |
| **Route & Blade Compilation** | `php artisan route:cache; php artisan view:cache; php artisan route:clear; php artisan view:clear` | Full router & Blade view compiler | **Passed:** Cached and cleared cleanly |
| **Frontend Asset Bundle** | `npm run build` | Vite `v8.3.8` production build | **Passed:** `public/build/manifest.json`, CSS (`143.44 kB`), JS (`258.41 kB`) |
| **Advisory Audit (`composer` / `npm`)** | `composer audit --locked` / `npm audit --omit=dev` | Sandbox blocks outbound DNS (`getaddrinfo`) | **Not runnable offline in sandbox** — scheduled automatically in `.github/workflows/security-ci.yml` |
| **PostgreSQL RLS Migration Branch** | `2026_12_04_000001_security_hardening_rls_indexes_and_audit_constraints` | SQLite index branch executed cleanly in tests; `pgsql` RLS/FK block gated by `DB::getDriverName() === 'pgsql'` | **Pending live/staging PostgreSQL execution** on deploy (`php artisan migrate --force`) |

---

## 2. Security Controls Covered by `EnterpriseSecurityHardeningTest`

1. **Cross-Tenant Route-Model Binding & FK Injection (`test_cross_tenant_route_binding_and_foreign_key_injection_are_blocked`)**
   - Verified `ResolveTenant` running prior to `SubstituteBindings` causes cross-tenant `/app/products/{product}`, `/app/categories/{category}`, `/app/inventory/{inventory}/adjust`, `/app/kitchen/orders/{order}/bump`, `/app/tables/{table}`, and `/app/branches/{branch}` requests to return `404` without modifying target tenant records.
   - Verified tenant-scoped `Rule::exists` rejects cross-tenant `category_id`, `addons`, `product_id`, and `inventory_item_id` with `422` validation errors.
   - Verified public checkout ignores injected cross-tenant `variant_id` (billing full tenant price and storing `variant_id = null`).
2. **Global Spatie Role Bleed & Per-Business RBAC (`test_cross_tenant_global_spatie_role_bleed_is_blocked_and_per_business_rbac_enforced`)**
   - Verified a user holding an `owner` role (including a global Spatie `owner` role) in Business A who is a `waiter` in Business B receives `403 Forbidden` on Business B's payment settings, reports, CSV export, payment proof approval, staff management, and AI overview while retaining `owner` access in Business A.
3. **POS Shift & Cash Integrity (`test_pos_shift_close_ownership_and_under_tendered_cash_controls`)**
   - Verified `cashier2` receives `403` attempting to close `cashier1`'s POS shift.
   - Verified cash POS checkout with `amount_tendered < total_amount` is rejected with `422`.
4. **Password Reset Enumeration & Token Leakage (`test_password_reset_never_leaks_tokens_and_avoids_account_enumeration`)**
   - Verified existing and unknown email reset requests return identical status (`'If an active account exists for that email address, a password reset link has been sent.'`) with no `direct_reset_url`, even when mailer dispatch throws an exception.
5. **Account & Tenant Suspension Controls (`test_suspended_user_and_suspended_business_are_blocked_and_cannot_self_unsuspend`)**
   - Verified suspended users fail login and mid-session suspension terminates authenticated requests on next access.
   - Verified suspended businesses receive `403` on `/app/*`, `404` on public storefronts, and cannot self-unsuspend via general settings.
6. **Session Invalidation & Super Admin MFA (`test_password_change_invalidates_other_sessions_and_super_admin_mfa_gate_enforced`)**
   - Verified stale `sabayra_pw_hash_{id}` session fingerprint triggers logout after password rotation.
   - Verified `security.require_super_admin_mfa = true` redirects un-enrolled Super Admins from `/admin` to `/account/security`, unlocks `/admin` after TOTP confirmation, and renders `Admin > Activity Logs > Security Audit Trail`.
7. **HTTP Headers, `/debug-db` Removal, Storefront XSS & CSV Injection (`test_security_headers_debug_db_removed_xss_sinks_csv_injection_and_storefront_secrets_fixed`)**
   - Verified `/debug-db` returns `404`.
   - Verified `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy` headers on responses.
   - Verified malicious `primary_color` and `font` payloads do not render injected CSS/XSS in `/{slug}` HTML and `Product.cost_price` is excluded from public JSON payloads.
   - Verified `=HYPERLINK(...)` cell values are prefixed with `'` in `business.reports.export` CSV streams.
8. **Webhook Signature, Idempotent Recipe Deduction & Audit Immutability (`test_aba_webhook_rejects_partial_signature_and_amount_mismatch_recipe_deduction_idempotent_and_security_logs_immutable`)**
   - Verified partial HMAC signatures over `reference . status` are rejected (`403`) and full-body signed webhooks with tampered `amount` are rejected (`422`).
   - Verified calling `RecipeDeductionService::deductOrderIngredients()` twice deducts inventory and writes `InventoryMovement` exactly once.
   - Verified `SecurityLog::update()` throws `\LogicException`.
