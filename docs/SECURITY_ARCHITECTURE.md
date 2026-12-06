# SABAYRA Security Architecture

## 1. Architecture Overview

SABAYRA is a multi-tenant SaaS Business Management & POS platform built on Laravel 13, PHP 8.4/8.5, Blade, Tailwind CSS, Alpine.js, and PostgreSQL (with SQLite for automated isolated testing), deployed behind TLS-terminating reverse proxies (Cloudflare / Render edge + Nginx).

Security controls are layered across six enforcement boundaries:

1. **Edge & Transport Layer**: Cloudflare / edge WAF, DDoS rate-limiting, TLS 1.2+, HSTS (`max-age=31536000; includeSubDomains`), and trusted proxy header normalization (`TRUSTED_PROXIES`).
2. **Web Server & Runtime Layer**: Hardened Nginx (`server_tokens off`, PHP-in-storage execution blocked, hidden dotfile block, 12 MB request cap), hardened PHP-FPM (`expose_php = Off`, `display_errors = Off`, `cgi.fix_pathinfo = 0`), non-root worker (`www-data`), and fail-closed container boot (`docker/entrypoint.sh`).
3. **HTTP Middleware Layer**:
   - `ResolveTenant` (prioritized *before* `SubstituteBindings` in `bootstrap/app.php`)
   - `EnsureAccountIsActive`
   - `VerifySessionIntegrity`
   - `SecurityHeaders` (CSP, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `no-store` on admin & 2FA routes)
   - `RequireSuperAdmin` (enforces `isSuperAdmin()`, active status, and TOTP MFA requirement in production)
   - `RequireBusinessPermission` (`business.permission:<key>`)
4. **Application & Service Layer**:
   - Server-side price, tax, discount, service charge, and KHR calculation (`OrderCheckoutController`, `PosController`, `OrderPricingCalculator`)
   - Cryptographic webhook verification & atomic gateway settlement (`AbaPayWayService`, `BakongKhqrService`, `PaymentProofService`)
   - SSRF host allowlists (`config/security.php`), MIME magic-byte upload inspection (`finfo` + `getimagesizefromstring`), and CSV formula sanitization (`ReportController::sanitizeCsvCell`)
5. **Data & Tenant Boundary Layer**:
   - `BelongsToTenant` global scope + explicit `business_id` checks on every controller action and validation `Rule::exists(...)->where('business_id', $business->id)`
   - Encrypted at-rest secrets (`aba_api_key`, `bot_token`, `chat_id`, `PlatformSetting` secret keys, TOTP secrets)
   - Immutable append-only `SecurityLog` model + PostgreSQL `ROW LEVEL SECURITY` and revoked `PUBLIC`/`anon`/`authenticated` grants.
6. **Observability & Response Layer**:
   - `SecurityActivityService` with anomaly detection (new IP & failed login bursts)
   - Unified Super Admin Audit & Security Trail viewer (`admin.activity-logs.index`)
   - CI/CD automated testing, dependency advisories (`composer audit --locked`), and Dependabot.

## 2. Trust Boundaries & Data Flows

| Trust Zone | Entry Points | Primary Controls |
|---|---|---|
| **Untrusted Public Internet** | `/{slug}`, `/{slug}/checkout`, `/{slug}/book`, `/{slug}/order/{order_number}`, `/webhooks/*` | Edge WAF, named rate limiters (`public-checkout`, `public-booking`, `public-tracking`), server-side pricing/stock checks, signed HMAC payment proof tokens, HMAC-SHA512 / API-secret webhook verification, masked tracking PII without valid token |
| **Authenticated Tenant Workspace** | `/app/*` (`auth`, `verified`, `tenant`, `business.permission:*`) | Priority `ResolveTenant` before binding, active business & active membership verification, per-business role-to-permission matrix (`BusinessPermissionService`), session integrity checks, explicit controller ownership assertions |
| **Personal Account Security** | `/account/security*`, `/profile`, `/two-factor-challenge` | Current-password verification on sensitive changes, TOTP replay cache lock, IP-independent 2FA throttling, encrypted session cookies, cross-device session revocation on password/2FA changes |
| **Platform Administration** | `/admin/*` (`auth`, `verified`, `super_admin`) | Mandatory 2FA enrollment in production, `viaRemember()` blocking, 30-min idle timeout & 8-hour absolute timeout, `no-store` headers, masked infra details, mandatory audit logging |
| **PostgreSQL / Storage** | App service account | Parameterized Eloquent/Query Builder bindings, TLS `sslmode=require`, PostgreSQL RLS enabled across `public` tables, `PUBLIC`/`anon`/`authenticated` access revoked |

## 3. Security Standards Alignment

- **OWASP Top 10 (2021)** & **OWASP API Security Top 10 (2023)**:
  - **A01 / API1 (BOLA/IDOR) & API5 (BFLA)**: Addressed via middleware ordering (`ResolveTenant` before `SubstituteBindings`), `BelongsToTenant` across all tenant models, tenant-scoped `Rule::exists`, explicit ownership assertions, and `business.permission` per-business RBAC.
  - **A02 (Cryptographic Failures)**: Addressed via Laravel encrypted casts (`aba_api_key`, `bot_token`, `chat_id`, `two_factor_secret`), encrypted sessions, `Hash::make` (Argon2id/Bcrypt-12), CSPRNG `random_int`, and mandatory HTTPS endpoints in production.
  - **A03 (Injection)**: Addressed via Eloquent parameterized queries, eliminated `{!! !!}` style CSS XSS (`Business::resolveSafeFontStack` / `resolveSafeHexColor` + Blade `@switch`), `@js()` JSON escaping in Alpine/JS handlers, and CSV formula prefixing.
  - **A04 (Insecure Design) & API4 (Unrestricted Resource Consumption)**: Addressed via server-computed totals, stock & cash-tender enforcement, CSV 2,000-row cap, AI credit reservation + 8-call loop cap + stale reservation cleanup, and 5-proof cap per order.
  - **A05 (Security Misconfiguration)**: Addressed via `APP_DEBUG=false`, removed `/debug-db` route, removed hardcoded DB host & seeded passwords, fail-closed container boot & webhook secret checks, hardened Nginx/PHP config, and CSP/HSTS headers.
  - **A07 (Auth Failures)**: Addressed via timing-safe `Timebox` login protection, multi-dimensional rate limiters, per-user session hash tracking, cross-device revocation on password/2FA change, Super Admin MFA requirement, and 2FA OTP replay prevention.
  - **A08 (Data Integrity)**: Addressed via strict full-body HMAC-SHA512 ABA PayWay verification, NBC Bakong MD5 + `toAccountId` + atomic duplicate-hash lock, idempotent recipe/PO stock updates, and append-only `SecurityLog`.
  - **A10 (SSRF)**: Addressed via `config('security.allowed_bakong_hosts')` allowlist checks, disabled auto-redirects, forced SSL verification in production, and strict Telegram token regex validation.
