# SABAYRA Deployment Hardening & Cloudflare WAF Checklist

Use this checklist before every production deployment and after environment or infrastructure changes.

## 1. Environment & Secret Configuration (Render / Hosting Provider)

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` generated cleanly (32-byte random base64 key stored solely in hosting secret manager; never committed)
- [ ] `APP_URL` and `QR_BASE_URL` set to exact `https://` canonical domain (e.g. `https://sabayra-pos.onrender.com` or custom production domain)
- [ ] `TRUSTED_PROXIES` restricted to your reverse proxy CIDR(s) (or `*` *only* when Render/Cloudflare edge strips client-supplied `X-Forwarded-*` headers)
- [ ] `SECURITY_REQUIRE_SUPER_ADMIN_MFA=true`
- [ ] `SESSION_DRIVER=database` (or Redis), `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- [ ] `DB_SSLMODE=require` for PostgreSQL / Supabase connections
- [ ] `SUPABASE_VERIFY_SSL=true`, `BAKONG_VERIFY_SSL=true`, `ABA_PAYWAY_VERIFY_SSL=true`, `TELEGRAM_VERIFY_SSL=true`
- [ ] `TELEGRAM_WEBHOOK_SECRET` set to a high-entropy random secret matching the registered webhook (`php artisan sabayra:telegram-webhook --set --url=https://...`)
- [ ] `LOG_CHANNEL=stderr` and `LOG_LEVEL=info` (or `warning`) so logs flow to hosting log collector without leaking PII or stack traces to clients

## 2. Database & Migration Verification

- [ ] Run `php artisan migrate --force` and verify `2026_12_04_000001_security_hardening_rls_indexes_and_audit_constraints` succeeded.
- [ ] On Supabase/PostgreSQL, verify via SQL check: `SELECT tablename, rowsecurity FROM pg_tables WHERE schemaname = 'public';` returns `rowsecurity = true` for every table.
- [ ] Verify `anon` and `authenticated` roles have zero privileges on `public` schema tables.
- [ ] Do **not** run `DemoBusinessSeeder` in production; verify `ALLOW_DEMO_SEED_IN_PRODUCTION` is unset or `false`.
- [ ] Ensure every Super Admin account is provisioned securely via CLI (`php artisan app:create-super-admin`) and enrolls TOTP 2FA on `/account/security` immediately.

## 3. Container, Nginx & PHP Runtime Hardening

- [ ] Verify `.dockerignore` excludes `.env*`, `.git`, `tests`, `docs`, `database/*.sqlite`, and developer tools (`cloudflared.exe`).
- [ ] Verify `docker/nginx.conf` sets `server_tokens off`, `client_max_body_size 12M`, `try_files $uri =404` for PHP scripts, and denies access to `/storage/*.php` and hidden dotfiles.
- [ ] Verify `docker/php.ini` sets `expose_php = Off`, `display_errors = Off`, `cgi.fix_pathinfo = 0`, `allow_url_include = Off`, `upload_max_filesize = 10M`, `post_max_size = 12M`.
- [ ] Verify `docker/supervisord.conf` runs `laravel-worker` as non-root `user=www-data`.
- [ ] Confirm scheduled cron/worker executes `php artisan schedule:run` every minute (driving `sabayra:cleanup-stale-ai-reservations` every 15 minutes and daily sales summaries).

## 4. Cloudflare Edge WAF, TLS & DDoS Configuration

Configure Cloudflare in front of your custom domain before directing merchant traffic:

### SSL/TLS & Origin Protection
1. **SSL/TLS Encryption Mode**: Set to **Full (strict)** with valid origin TLS certificate or Cloudflare Origin CA certificate.
2. **Minimum TLS Version**: **TLS 1.2** (enable TLS 1.3).
3. **Always Use HTTPS & Automatic HTTPS Rewrites**: Enabled.
4. **Edge HSTS**: Enable `max-age=31536000; includeSubDomains` once HTTPS is confirmed end-to-end.
5. **Origin Lock-Down**: Restrict direct origin IP traffic (if supported by hosting tier) so attackers cannot bypass Cloudflare WAF by hitting the origin IP directly.

### WAF Custom Rules & Managed Rulesets
1. Enable **Cloudflare Managed Ruleset** and **Cloudflare OWASP Core Ruleset**.
2. Create dedicated Cloudflare Rate Limiting Rules complementing Laravel middleware throttles:
   - **Rule 1 (Auth Brute-Force)**: `(http.request.uri.path in {"/login" "/forgot-password" "/reset-password" "/two-factor-challenge"} and http.request.method eq "POST")` -> Block / Managed Challenge above 10 req / 1 min per IP.
   - **Rule 2 (Admin Protection)**: `(starts_with(http.request.uri.path, "/admin"))` -> Managed Challenge or IP Allowlist for known operator VPN/static IPs + Managed Challenge for high Threat Score.
   - **Rule 3 (Public Checkout / Booking Flood)**: `(http.request.uri.path contains "/checkout" or http.request.uri.path contains "/book")` and `http.request.method eq "POST"` -> Block above 30 req / 1 min per IP.
   - **Rule 4 (Bot & Probe Blocking)**: Block `/.env`, `/.git`, `/wp-login.php`, `/xmlrpc.php`, `/vendor/`, and `/phpmyadmin`.
3. Enable **Bot Fight Mode** / **Super Bot Fight Mode** on `/login`, `/register`, and `/checkout` while excluding verified payment gateway webhook paths (`/webhooks/aba-payway/*`, `/webhooks/telegram`).

### Gateway Webhook Allowlisting
- Ensure `/webhooks/aba-payway/*` and `/webhooks/telegram` are **exempt from interactive JS/CAPTCHA challenges** (requests fail signature checks cleanly at the application layer if unauthenticated).

## 5. CI/CD Supply Chain Checks

- [ ] `.github/workflows/security-ci.yml` passes on `main` (`php artisan test`, `composer audit --locked`, `npm audit --omit=dev`, PHP lint, debug-route & `.env` tracking scan).
- [ ] Dependabot PRs reviewed and merged weekly.
