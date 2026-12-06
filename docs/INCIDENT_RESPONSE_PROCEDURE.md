# SABAYRA Incident Response & Account Recovery Procedure

## 1. Severity Classification

| Level | Examples | Initial Response SLA |
|---|---|---|
| **SEV-1 (Critical)** | Suspected cross-tenant data leak, unauthorized Super Admin access, payment webhook spoofing/forgery, compromised `APP_KEY` or API token, active DB compromise | Immediate (<= 15 min) |
| **SEV-2 (High)** | Brute-force/credential stuffing wave, targeted DDoS, anomalous merchant account takeover, recurring AI quota abuse | <= 1 hour |
| **SEV-3 (Medium/Low)** | Single locked account, isolated phishing attempt, dependency vulnerability advisory without active exploit | <= 24 hours |

## 2. 10-Step Security Incident Response Runbook

1. **Detect & Triage**: Review alerts from hosting logs, Cloudflare WAF events, failed authentication spikes, or `Admin > Activity Logs > Security Audit Trail`.
2. **Preserve Forensic Evidence**: Do **not** wipe container logs or truncate `security_logs` (`SecurityLog` is immutable via application models). Export relevant logs, Cloudflare Ray IDs, source IPs, affected `business_id`s, and user IDs to a secure incident folder.
3. **Contain Unauthorized Access**:
   - Suspend compromised user accounts immediately (`status = 'suspended'`) via `/admin/users` or CLI; `EnsureAccountIsActive` terminates active requests immediately.
   - If brute force targets login/checkout, tighten Cloudflare WAF rules or enable "Under Attack Mode" on affected paths.
   - If a merchant business is compromised or abused, toggle its status to `suspended` via `/admin/businesses`.
4. **Revoke Active Sessions**: Delete affected rows from the `sessions` table and rotate `remember_token` (changing password or disabling/confirming 2FA automatically purges other sessions).
5. **Rotate Compromised Credentials**:
   - **Platform Secrets**: Rotate `BAKONG_OPEN_API_TOKEN`, `GEMINI_API_KEY`, `OPENAI_API_KEY`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET`, `SUPABASE_SERVICE_ROLE_KEY`, and PostgreSQL password via Render / hosting environment variables.
   - **Merchant Secrets**: Instruct affected merchants to rotate `aba_api_key` or disconnect/reconnect custom Telegram bot tokens.
   - **`APP_KEY` Rotation (if `APP_KEY` leaked)**: Move compromised key to `APP_PREVIOUS_KEYS`, set a new `APP_KEY`, re-encrypt stored secrets (`BusinessPaymentConfig`, `TelegramConnection`, `PlatformSetting`, `User` 2FA secrets) with a one-off maintenance migration script, then remove the old key from `APP_PREVIOUS_KEYS`.
6. **Re-register Webhooks**: After rotating `TELEGRAM_WEBHOOK_SECRET`, run `php artisan sabayra:telegram-webhook --set --url=https://<domain>`.
7. **Assess Financial & Tenant Integrity**: Audit `orders`, `payment_transactions`, `payment_proofs`, and `inventory_movements` created during the incident window; verify Bakong `external_transaction_id` and ABA webhook signatures for any flagged settlement.
8. **Eradicate & Patch**: Identify root cause, reproduce in a local isolated test (`tests/Feature`), apply fix, deploy cleanly through CI (`security-ci.yml`).
9. **Recover & Verify**: Restore from clean backup if integrity is uncertain (`docs/BACKUP_AND_RECOVERY.md`), re-enable suspended legitimate accounts after forced password reset and 2FA re-enrollment.
10. **Post-Incident Review**: Document timeline, root cause, affected records, notification obligations, and preventive controls added.

## 3. Secure Account Recovery Procedures (No Authentication Bypass)

### Merchant Lost Password
- Use standard `/forgot-password` email token workflow (`PasswordResetLinkController` -> `NewPasswordController`). Tokens expire and never appear in web responses. Password reset terminates all active sessions across devices.

### Merchant Lost 2FA Device
1. Verify account ownership out-of-band (registered email + business registration details / KYC match).
2. Instruct user to consume one of their 8 single-use backup recovery codes on `/two-factor-challenge`.
3. If all recovery codes are lost, a Super Admin resets 2FA via `/admin/users/{user}/edit` (`Reset 2FA`), which logs `admin_2fa_reset` in `SecurityLog` with administrator ID, IP, and timestamp. Require user to sign in with password reset and re-enroll TOTP immediately.

### Super Admin Break-Glass Recovery
1. Requires authenticated infrastructure operator shell access (e.g. Render Shell).
2. Create or update emergency admin password without hardcoded defaults:
   `php artisan app:create-super-admin`
3. Verify `SecurityLog` entry, sign in immediately, enroll TOTP 2FA on `/account/security`, store recovery codes offline, and remove any temporary operator access.
