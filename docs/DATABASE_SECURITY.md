# SABAYRA Database Security Documentation

## 1. Engine, Connections & Transport Security

- **Primary Production Database**: PostgreSQL (`pgsql` / Supabase managed PostgreSQL).
- **TLS / SSL Mode**:
  - `DB_SSLMODE=require` in `.env.example`, `render.yaml`, and the `supabase` connection profile (`config/database.php`).
  - Hardcoded external Supabase hostnames were removed from `config/database.php` and `render.yaml` and replaced with environment variable resolution.
- **Fail-Closed Startup (`docker/entrypoint.sh`)**:
  - Removed the legacy automatic SQLite fallback in production containers (`chmod 666 database.sqlite` + silent switch to ephemeral local file) so an unreachable PostgreSQL primary halts boot cleanly instead of splitting data silently.

## 2. Parameterized Queries & Schema Constraints

- All application queries use Eloquent ORM or Query Builder parameter bindings; raw SQL expressions inside reports/analytics avoid user-input concatenation.
- `database/migrations/2026_12_04_000001_security_hardening_rls_indexes_and_audit_constraints.php` adds:
  - Missing tenant/foreign-key indexes on `business_branches`, `subscriptions`, `subscription_payments`, `product_addons`, `qr_codes`, `qr_scan_events`, `pos_sessions`, `order_items`, `inventory_movements`, `suppliers`, `expense_categories`, and `support_tickets`.
  - Unique partial index on PostgreSQL (`payment_tx_unique_paid_ext_idx`) preventing two paid `payment_transactions` rows from sharing the same `(gateway, external_transaction_id)`.
  - Preserved audit lineage: modifies `security_logs_business_id_foreign` on PostgreSQL to `ON DELETE SET NULL` instead of `ON DELETE CASCADE` so deleting a tenant business retains forensic audit events.

## 3. PostgreSQL Row Level Security (RLS) & Least Privilege

For deployments hosted on Supabase or multi-role PostgreSQL instances, the hardening migration runs on `pgsql`:

1. Enables `ROW LEVEL SECURITY` (`ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY`) on every table in schema `public`.
2. Revokes `ALL` privileges on all tables, sequences, and functions in schema `public` from `PUBLIC`.
3. Explicitly revokes `ALL` privileges from `anon` and `authenticated` roles whenever those Supabase PostgREST roles exist.

This blocks direct external PostgREST API reads or mutations across all application tables while permitting Laravel's authenticated backend database role (`postgres` / table owner / `BYPASSRLS`) to execute server-side queries strictly governed by application middleware and `TenantScope`.

## 4. Sensitive Data Protection at Rest

- **Users**: Password hashes (`Hash::make`), encrypted TOTP secret and recovery codes (`'encrypted'` / JSON encryption). Excluded from `$fillable` and `$hidden`.
- **Gateways**: `BusinessPaymentConfig::aba_api_key` encrypted at rest and hidden from array/JSON serialization; `PlatformSetting` secret keys (`payments.bakong_api_token`, `ai.gemini_api_key`, `ai.openai_api_key`) stored with `is_encrypted = true` and `Crypt::encryptString()`.
- **Telegram**: `TelegramConnection::bot_token` and `chat_id` encrypted at rest and masked in UI/JSON responses; linking codes stored only as SHA-256 hashes (`code_hash`).
- **Audit Redaction**: `config/activitylog.php` defines `default_except_attributes` to prevent Spatie Activitylog from recording password/secret attributes in log payloads. `SecurityLog` enforces model-level immutability (`updating` and `deleting` hooks throw `\LogicException`).

## 5. Locking & Race-Condition Controls

Financial and inventory state transitions execute inside `DB::transaction()` with row-level `lockForUpdate()`:
- `AbaPayWayService::markTransactionPaidAtomically()`
- `BakongKhqrService::markTransactionPaidAtomically()`
- `PaymentProofService::storeCustomerProof()` and `approveOrderPayment()` / `rejectOrderPayment()` / `collectCodPayment()`
- `OrderCheckoutController::checkout()` (product stock check & decrement)
- `RecipeDeductionService::deductOrderIngredients()` (idempotent per `order_number` + locked `InventoryItem`)
- `AIUsageService::reserveCredit()` / `finalizeUsage()` / `refundReservation()`
