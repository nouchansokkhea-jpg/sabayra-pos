# SABAYRA Backup, Recovery & Business Continuity Procedure

## 1. Recovery Objectives

| Metric | Target | Scope |
|---|---|---|
| **RPO (Recovery Point Objective)** | <= 24 hours (daily automated snapshots) / <= 15 minutes with PITR on managed Supabase Pro/Render Postgres | Core PostgreSQL database (businesses, orders, ledgers, payment configs, users) |
| **RTO (Recovery Time Objective)** | <= 2 hours | Full service restoration onto clean container + restored database |
| **Payment Proof & Asset Storage** | Replicated via Supabase Object Storage + PostgreSQL `payment_proofs.encoded_content` backup column | Product images, static QR images, customer payment receipts |

## 2. Backup Scope & Encryption

### Database Backups
1. **Managed Provider Snapshots**: Enable automated daily encrypted backups (and Point-In-Time Recovery where available on your database tier) on Render PostgreSQL / Supabase.
2. **Automated Logical Encrypted Off-Site Export** (recommended daily cron from a secured operations runner):
   - Dump schema + data using `pg_dump --format=custom --no-owner --no-privileges`.
   - Encrypt backup archive immediately using AES-256 (`age` or `gpg --symmetric --cipher-algo AES256`) using an asymmetric public key or hardware-stored passphrase separate from `APP_KEY`.
   - Retain encrypted backups in access-restricted object storage with lifecycle retention: 7 daily, 4 weekly, 3 monthly.
3. **Note on Application Secrets (`APP_KEY`)**:
   - Encrypted columns (`business_payment_configs.aba_api_key`, `telegram_connections.bot_token/chat_id`, `platform_settings` secrets, user 2FA secrets) depend on `APP_KEY`.
   - Store `APP_KEY` and `APP_PREVIOUS_KEYS` in a dedicated offline password vault / secret manager **outside** the database backup archive so compromised backups alone cannot decrypt merchant API keys.

### Ephemeral Container Resilience
- Uploaded customer payment proofs (`payment_proofs`) store both a private local file and an application backup (`encoded_content` in PostgreSQL) with automatic re-hydration in `PaymentController` / `OrderController`, protecting against Render container restarts.
- Storefront logos, covers, product images, and static QR images persist on Supabase Storage when `SUPABASE_URL` and `SUPABASE_SERVICE_ROLE_KEY` are configured.

## 3. Restoration Procedure

1. **Provision Clean Target Database**: Create a fresh PostgreSQL database instance with `sslmode=require`.
2. **Verify Backup Integrity & Decrypt**:
   ```sh
   gpg --decrypt backup-YYYY-MM-DD.dump.gpg > restore.dump
   pg_restore --list restore.dump | head -n 40
   ```
3. **Restore Schema & Data**:
   ```sh
   pg_restore --clean --if-exists --no-owner --no-privileges --dbname="$TARGET_DATABASE_URL" restore.dump
   rm -f restore.dump
   ```
4. **Apply Pending Migrations & Verify RLS**:
   ```sh
   php artisan migrate --force
   ```
   Verify `rowsecurity = true` across all `public` schema tables.
5. **Re-Verify `APP_KEY` & Health Checks**:
   - Ensure `APP_KEY` (or `APP_PREVIOUS_KEYS`) matches the backup's encryption key.
   - Verify `/up` returns HTTP 200 and smoke-test a read-only storefront, merchant login, and Super Admin 2FA login in staging before cutover.

## 4. Restoration Drill Cadence

- Perform a quarterly non-production restoration drill into a disposable staging database:
  1. Restore latest encrypted dump.
  2. Verify row counts for `businesses`, `orders`, `payment_transactions`, `security_logs`, and `ai_credit_ledgers`.
  3. Confirm encrypted payment settings (`BusinessPaymentConfig::resolveForBusiness`) decrypt cleanly with `APP_KEY`.
  4. Record actual duration against the <= 2-hour RTO target and rotate temporary staging credentials immediately afterward.
