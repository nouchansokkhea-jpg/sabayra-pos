# SABAYRA API, Payment & Integration Security Documentation

## 1. Public API & Storefront Rate Limiting

Named rate limiters registered in `AppServiceProvider` and enforced via `throttle:` middleware in `routes/public_menu.php`, `routes/business.php`, `routes/auth.php`, `routes/web.php`, and `routes/admin.php`:

| Limiter / Route | Limit Strategy |
|---|---|
| `auth-sensitive` | 10 requests / minute per actor or IP (2FA, profile/password security actions) |
| `password-reset` | 5 / minute per IP and 3 / 5 minutes per normalized email+IP |
| `public-checkout` | 15 / minute per IP+slug and 150 / minute per storefront slug |
| `public-booking` | 12 / minute per IP+slug |
| `public-tracking` | 30 / minute per IP (`order-status`, `booking-status`, `booking-slots`) |
| `ai-requests` | 20 / minute per user+tenant and 120 / hour per tenant |
| `external-api` | 12 / minute per user (gateway tests, Telegram bot test/connect, AI ping) |
| `pos-polling` | 120 / minute per user |

## 2. Public Checkout Integrity & PII Protection

- **Authoritative Server Pricing (`OrderCheckoutController` & `PosController`)**:
  - Product prices, discounts, variants, add-ons, taxes, service charges, and KHR conversions are calculated exclusively from database records.
  - Line unit prices are clamped to `>= 0.00`, add-on IDs are deduplicated (`array_unique`), variants are verified to belong to the ordered product, and inventory availability is checked under `lockForUpdate()` when `track_inventory` is active.
  - Maximum limits (`items` max 100 lines, `quantity` max 100, `addons` max 20) mitigate cart inflation and lock exhaustion.
- **Public Product Catalog Exposure (`Product::toPublicStorefrontPayload()`)**:
  - Storefront templates serialize only public storefront attributes (`id`, `name_en`, `name_km`, `primary_image_url`, `base_price`, `discount_price`, `variants`, `addons`), withholding `cost_price`, internal stock thresholds, and margin data.
- **Order & Booking Tracking**:
  - `order-status` requires an active business and hides payment reference numbers and uploaded payment proof details unless the caller presents the valid HMAC-signed `proofToken`.
  - `PublicBookingController` uses 10-character CSPRNG `booking_code` values (`~49` bits of entropy) with uniqueness verification, and masks customer phone numbers on `booking-status`.

## 3. Payment Gateway & Proof Security

### ABA PayWay (`AbaPayWayService`)
- `aba_api_key` is encrypted at rest (`'encrypted'` cast), hidden via `$hidden`, and scrubbed from stored `gateway_payload` and error messages (`redactSecretsFromArray`, `sanitizeError`).
- `handleWebhookCallback` rejects payloads over 64 KB or empty bodies, verifies HMAC-SHA512 strictly against the full raw request body (disallowing partial-field signatures that leave `amount` or `payment_status` unsigned), validates `tran_id`, validates `amount` within `0.01` and exact `currency` match when supplied, marks orders paid atomically inside `DB::transaction() + lockForUpdate()`, and refuses to mark `cancelled` orders `paid`.
- `verifyTransactionStatus` validates both `amount` and `currency`.

### NBC Bakong KHQR (`BakongKhqrService` & `KHQRService`)
- `KHQRService::generate()` fails closed (`InvalidArgumentException`) if a business has no configured merchant `bakong_account_id`, eliminating any shared fallback account.
- `BakongKhqrService` enforces an HTTPS host allowlist (`config('security.allowed_bakong_hosts')`) before transmitting the platform Bearer token, disables auto-redirects (`allow_redirects => false`), forces TLS verification in production, verifies `toAccountId` matches the merchant's `bakong_account_id` when returned by NBC, checks duplicate `external_transaction_id` inside the `lockForUpdate()` transaction, and redacts any leaked Bearer tokens in error messages.

### Manual Payment Proofs (`PaymentProofService`)
- Validates uploaded files using PHP `finfo(FILEINFO_MIME_TYPE)` magic bytes and `getimagesizefromstring()` (accepting genuine PNG, JPG, or WebP only).
- Enforces `MAX_PROOFS_PER_ORDER = 5` and blocks concurrent pending proof uploads under order row locking, cleaning up private local disk files on transaction failure.
- Approving payment settles only the approved proof's transaction (`PaymentTransaction`) and marks other open unverified transactions `superseded`.

## 4. File Uploads, CSV Import/Export, SSRF & Telegram Webhooks

- `SupabaseStorageService` reads config values instead of raw `env()`, enforces TLS in production, validates magic image MIME types, maps to canonical UUID filenames (never trusting `getClientOriginalExtension()`), and sanitizes object paths against directory traversal (`..`).
- `ProductImportController` caps CSV imports at 2,000 rows, rejects negative/non-finite prices/costs/stock, strips HTML tags, and executes atomically in a transaction.
- `ReportController::exportCsv()` streams orders in chunks (`500`) and neutralizes spreadsheet formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`, `|`, `%`) via `sanitizeCsvCell()`.
- `TelegramWebhookController` fails closed whenever `TELEGRAM_WEBHOOK_SECRET` is missing and verifies `X-Telegram-Bot-Api-Secret-Token` with `hash_equals()`. `TelegramSettingsController` enforces strict token and `chat_id` regex validation.

## 5. AI Security (`AIManager` & `BusinessAssistantService`)

- Super Admin AI connection tests validate model names against the provider allowlist (`config('ai.providers')`).
- Tool-calling loops are bounded (`maxRounds <= 4`, max 3 tool calls per round, max 8 tool calls total per turn).
- System prompts include explicit untrusted-data framing instructing the model never to execute instructions inside business records, customer reviews, or order notes.
