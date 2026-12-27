# ARKTECH Payment Integration Lab

A Laravel sandbox that demonstrates the backend engineering patterns behind payment initialization, signed notifications, idempotent posting and ledger reconciliation. It uses a fictional provider — no Paystack/Flutterwave calls, actual transfers or live secrets.

## Engineering focus

- Integer minor-unit amounts and server-generated payment references.
- HMAC-SHA256 verification of the timestamp and exact raw JSON, with a five-minute freshness window.
- Exact reference, amount and currency validation.
- Unique event IDs plus payload hashes; identical replay is acknowledged without posting again.
- Atomic payment transition, event recording and one ledger entry per payment.
- Reconciliation dashboard highlighting missing, unexpected or mismatched ledger records.

```mermaid
flowchart LR
 I[Initialize pending] --> P[(Payment)]
 S[Local synthetic provider] --> W[Signed webhook]
 W --> V[Signature and field validation]
 V --> T[DB transaction]
 T --> P
 T --> E[(Event record)]
 T --> L[(Ledger entry)]
 L --> R[Reconciliation]
```

## Run locally

Requires PHP 8.3+, Composer 2 and PHP SQLite/PDO, mbstring, XML and standard Laravel extensions. Use an isolated loopback environment, not a real gateway or production server.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
# Set a distinct random DEMO_WEBHOOK_SECRET in the LOCAL .env file; keep it private.
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8082
```

For a fresh local .env, generate 32 random bytes with PowerShell, then paste the hex directly into its DEMO_WEBHOOK_SECRET field (never commit that file):

```powershell
$bytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes); $rng.Dispose()
[BitConverter]::ToString($bytes).Replace('-','').ToLowerInvariant()
```

Visit http://127.0.0.1:8082. Initialize 125000 kobo (₦1,250), click **Simulate paid**, then **Replay event**. Confirm that paid and ledger totals match, with one ledger entry and one accepted event.

## Webhook contract

`POST /webhooks/demo` with `Content-Type: application/json`, `X-Demo-Timestamp` (Unix seconds) and `X-Demo-Signature` (lowercase hex HMAC-SHA256 of `timestamp + "." + exact raw body`). The signing secret is generated locally.

Example JSON (replace the example reference with a local initialized reference):

```json
{"event_id":"evt-demo-1","reference":"DEMO-EXAMPLE","amount_minor":125000,"currency":"NGN","status":"paid"}
```

The first valid event returns `applied`; an identical re-delivery returns `duplicate`. A distinct valid event for an already paid transaction returns `already_paid`. Invalid signature/time returns 401, invalid fields 422, unknown reference 404, and conflict 409.

## Verification

`composer test` runs feature tests in SQLite memory: initialization, validation, signature, freshness, duplicate and altered events, amount/currency mismatch, reconciliation and local simulation. GitHub Actions adds syntax checks. Validated on Windows using PHP 8.3.38, Composer 2.11.4 and Laravel Herd. All 11 automated tests and 41 assertions passed. Manual browser validation confirmed payment initialization, signed notification processing, duplicate-event handling and matching paid and ledger totals of NGN 1,250.00, with zero reconciliation exceptions. Composer audit reported no vulnerability advisories at validation time.

## Scope and trade-offs

The browser's Simulate paid action invokes the same service used by the HTTP webhook; HTTP contract tests exercise the actual webhook route. No refund, chargeback, payout, external verification, real gateway SDK or multi-currency support is claimed. SQLite serializes local writes; the database constraints protect uniqueness, but concurrent delivery/load and production retry behavior need separate testing with a production database and real provider. Routes are loopback/local-only by design. No open-source license is granted.


## Laravel Herd alternative

On Windows with Herd running, execute `herd link arktech-career-payments` from the repository root. Visit http://arktech-career-payments.test. Keep this sandbox local-only.
