# SABAYRA Authentication, Session & MFA Security Documentation

## 1. Password Policy & Credential Hashing

- Configured in `App\Providers\AppServiceProvider` via `Password::defaults()`:
  - **Production**: minimum 12 characters (`max:128`), mixed case, letters, numbers, and compromised-password breach check (`uncompromised()`).
  - **Non-production / local / automated tests**: minimum 8 characters (`max:128`).
- Passwords use Laravel's configured driver (`BCRYPT_ROUNDS=12` in `.env.example`, automatic `Hash::needsRehash` upgrades on login via `Auth::rehashPasswordIfRequired`).
- Mass assignment is blocked on privileged fields in `App\Models\User` (`is_super_admin`, `status`, `two_factor_enabled`, `two_factor_secret`, `two_factor_recovery_codes`, `last_login_at`, `failed_login_attempts`, `locked_until` are excluded from `$fillable`).

## 2. Login Protection & Enumeration Defense

Implemented in `App\Http\Requests\Auth\LoginRequest`:

1. **Constant-Time Authentication (`Timebox`)**: Wraps credential validation in Laravel's `Timebox(200ms)` and performs a dummy `Hash::check` when an email does not exist so timing analysis cannot enumerate valid accounts.
2. **Account Status Enforcement**: Suspended users (`status !== 'active'`) are rejected before session creation and logged (`login_blocked_suspended`). Active sessions for newly suspended users are terminated on the next request by `EnsureAccountIsActive`.
3. **Multi-Dimensional Rate Limiting**:
   - Per `email|ip`: 5 failed attempts / minute
   - Per `email` account key: 10 attempts / 15 minutes
   - Per IP address: 25 attempts / minute
   - Failed attempts increment `failed_login_attempts` (via `forceFill`), write `SecurityLog` (`login_failed` / `login_locked`), and trigger security alert notifications after 3 failures or lockout.
4. **Password Reset Hardening** (`PasswordResetLinkController` & `NewPasswordController`):
   - Returns identical generic status responses regardless of whether an email exists.
   - Never renders reset tokens, reset URLs, or raw exception messages in HTTP responses or Blade templates.
   - Successful password reset or password update rotates `remember_token`, updates the authenticated session hash (`sabayra_pw_hash_{user_id}`), and purges all other active database sessions for the user.

## 3. Multi-Factor Authentication (TOTP & Recovery Codes)

Implemented in `TwoFactorAuthenticationService`, `TwoFactorChallengeController`, and `AccountSecurityController`:

- **Accessible to All Users**: Available via `/account/security` (personal workspace-independent security page) as well as `/app/settings?section=security` for business users.
- **Super Admin Enforcement**: `RequireSuperAdmin` middleware redirects Super Admins without confirmed 2FA to `/account/security` when `config('security.require_super_admin_mfa')` is enabled (default `true` in production).
- **OTP Validation & Replay Prevention**:
  - TOTP verified across a +/- 1 30-second window using constant-time string comparison.
  - Accepted 6-digit OTPs are atomically recorded in `Cache::add("2fa_otp_used:{user_id}:{slice}", true, 120)` so a captured code cannot be replayed within the validity window.
- **Challenge Throttling & Binding**:
  - `TwoFactorChallengeController` tracks attempts per `user_id` (IP-independent `2fa_challenge:{user_id}` cache counter). Five failed attempts invalidate the pending `auth.two_factor` session state and force re-authentication with username and password.
  - Re-validates `user->status === 'active'` at challenge completion before calling `Auth::login()`.
- **Session Revocation on 2FA State Change**: Confirming or disabling 2FA revokes other database sessions and rotates `remember_token`. Disabling 2FA and regenerating recovery codes require `current_password`.

## 4. Session & Cookie Security

- `config/session.php`:
  - `SESSION_ENCRYPT=true` by default
  - `SESSION_HTTP_ONLY=true`
  - `SESSION_SAME_SITE=lax`
  - `SESSION_SECURE_COOKIE` defaults to `true` when `APP_ENV=production`
  - `serialization => 'json'` (prevents PHP object deserialization gadget chains)
- `VerifySessionIntegrity` middleware:
  - Stores a per-user password-hash HMAC fingerprint (`sabayra_pw_hash_{id}`) in the session so changing a user's password or revoking other sessions terminates stolen sessions on other devices without breaking multi-user test fixtures.
  - Enforces an absolute maximum session lifetime (`config('security.absolute_session_lifetime_minutes')`, default 480 minutes / 8 hours).
  - Enforces a 30-minute idle timeout (`config('security.admin_idle_timeout_minutes')`) and rejects `viaRemember()` persistent cookie auto-logins for Super Admins and 2FA-enabled accounts, requiring fresh authentication.
- **No-Cache Headers**: `SecurityHeaders` emits `Cache-Control: no-store, no-cache, must-revalidate, private` on `/admin*`, `/account/security*`, `/app/security*`, and `/two-factor-challenge*`.

## 5. Emergency Super Admin Break-Glass & Recovery

- Hardcoded passwords were removed from `CreateSuperAdminCommand` (`app:create-super-admin`) and `SuperAdminSeeder`.
- Provisioning requires explicitly supplied CLI options, interactive prompt, or environment configuration with non-trivial password length (12+ chars), and refuses silent overwrites of an existing account's password.
- If a Super Admin loses their authenticator device and recovery codes, a hosting operator with CLI access must run a logged maintenance break-glass reset, immediately re-enroll TOTP on next login, and verify `SecurityLog` events (see `docs/INCIDENT_RESPONSE_PROCEDURE.md`).
