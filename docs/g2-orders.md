# G2 — COD order lifecycle

G2 implements ORD-01 through ORD-06 and depends on the G1 auth/session changes. Payment providers, bank confirmation, online reconciliation and refunds remain G3; only COD is accepted. No production deployment is included.

## Agreed rules

- VND integers throughout. Shipping is 30,000 VND; free from 500,000 VND subtotal before discounts. All settings are in `config/orders.php`.
- Quote lives five minutes. Creation validates the signed server quote again under inventory/promotion/wallet locks. A changed price or expired quote returns 409 and requires the customer's confirmation of a fresh quote. The signature binds the account, pricing lines and totals. Guest quote does not attach an account by customer email.
- Hold physical inventory for 24 hours while pending. Confirmation removes that deadline. `stock` remains physical on hand; `reserved_stock` is held; `available_stock` is their difference. Cancellation/expiry releases holds once. Delivery decrements physical and held stock once and increments `sold_count` once.
- Points are an independent shopping wallet, initially zero, with no import from ranking `members.points`. One point is worth 10 VND. Points are reserved when creating, spent on delivery, released on cancellation/expiry. Delivery earns one point per 10,000 VND of final total, rounded down. Ledger rows preserve every balance/reservation movement.
- Voucher reservations count against global/per-account limits. A per-account limit requires login. No voucher/points stacking unless the promotion explicitly permits it. Cancelled/expired orders release voucher use; delivery consumes it. Percentage discounts round down to integer VND and are bounded by eligible amounts.

## API and screens

`POST /orders/quote` takes items `{product_id, qty}`, optional `voucher_code` and `points_to_use`. `POST /orders` additionally requires shipping/customer fields, `payment_method=cod`, UUID `idempotency_key`, `quote_hash`, and `quote_expires_at` from the quote. Client price/status/total/member_id are prohibited. The same key + same normalized request returns the original order, including after a lost response or expired quote; a different body with the same key returns 409. The browser keeps its key across network retries.

`GET /orders` lists only the account's member orders. `GET /orders/{public_id}` permits owner/admin; guests need `X-Order-Access` with the secret issued only at creation or in the email. UUID alone, numeric IDs, customer email, and tokens in the query string do not grant access. Guest links use `/orders/{uuid}#access=...`; the UI strips the fragment, keeps access in session storage for refresh, and excludes the credential from router anchor resolution. The capability grants read/cancel for that single guest order: treat it as private, avoid telemetry capture, and do not share it publicly.

Customer cancellation is immediate in pending/confirmed. In packing it records a request, retaining inventory until an admin approves. Shipping/delivered orders cannot be cancelled in G2. `POST /orders/{uuid}/cancel` requires a reason and owner/admin or guest capability. Expired bearer tokens cannot perform mutations.

`/orders`, `/orders/:id`, `/admin/orders`, `/admin/promotions` are implemented. Admin list filters dates, customer, fulfillment and payment, with pagination. Promotions can be created/edited/disabled. Dates round-trip in the operator's local time.

Admin transition: `pending → confirmed → packing → shipped → delivered`. Cancellation is allowed before shipping. `PATCH /admin/orders/{uuid}` requires a reason for each action, tracking for shipping, and `cod_collected=true` on delivery (the operator must verify actual collection). Delivery marks payment paid; cancelled/expired orders are void. Fulfillment and payment fields are independent; the legacy enum field is a compatibility projection only. Duplicate transitions do not repeat inventory/points/audit/mail effects. Reversals and refunds need G3.

## Migration, reconciliation, notification operations

Run the migration before deploying the new API and frontend together. The new quote/idempotency contract intentionally rejects old checkout payloads. Back up the DB and use a maintenance window/coordinated rollout. Do not roll back schema after G2 orders exist without exporting/reconciling the new inventory and wallet ledgers.

Existing orders remain `lifecycle_version=0`, fulfillment `legacy`, payment `unverified`; no historical stock, points or paid state is inferred. They remain read only for authorized owners/admins and require manual reconciliation before any later migration. Existing physical stock/sold counts are captured in inventory baselines without modification. New reservations, sales and catalog stock adjustments are auditable. `php artisan orders:inventory-audit` is read only and exits nonzero on drift. Never blindly overwrite held stock; product updates below reserved quantity and deletion with holds are blocked.

Order events and notification outbox rows are inserted inside the transaction. Dispatch happens after commit; a queue outage never rolls back a committed order. Default Redis worker processes `SendOrderNotification`; failed SMTP rolls back sent status and is retried by queue. `orders:process` runs every minute in the general/social scheduler scope (never the Content Studio-only scheduler), expires pending holds and recovers pending notifications older than five minutes. Shared Redis is required for schedule locks; use a running default worker and scheduler. Sent outbox rows suppress duplicate jobs. SMTP delivery itself is at least once: a process crash after sending but before recording sent can repeat an email, never an order or financial movement.

Configure `FRONTEND_URL`, a real mail provider/from address, async queue, worker and persistent Redis. Log/failover-to-log mailers are refused so guest capabilities cannot be logged. Provider exception details are redacted. Admin order detail shows notification status. Inspect failed jobs and pending outbox rows, retry/recover after correcting infrastructure. Production reverse proxy, DNS and provider delivery have not been exercised locally.

## Validation and repeatable fixtures

Members with shopping wallet records cannot be hard-deleted through the member admin API; deactivate them instead to retain ownership and financial history. Order revenue on the dashboard counts payment_status=paid only, excluding COD in transit and unverified legacy orders; broader dashboard accounting remains DAT-02.

Full PHPUnit runs on disposable SQLite, including `OrderLifecycleTest` and G1 security regressions. The G2 MySQL race harness uses independent PHP processes, not sequential mocks. Start isolated services with `docker compose -p jbam-g2 -f docker-compose.g0.yml up -d mysql redis`; connect only a task-owned Mailpit container named `jbam-g2-mailpit` to that network, then run `docker compose -p jbam-g2 -f docker-compose.g0.yml run --rm -e G2_SMTP_SMOKE=true check scripts/g2/mysql-concurrency.php`. It tests last stock, same idempotency key, last voucher usage, shared points, Redis worker→SMTP and reconciliation. The MySQL volume is tmpfs, distinct from application data; stop with the same project/file `down`.

Browser fixture: Mailpit loopback SMTP11025/HTTP18025; `php scripts/g2/fixture.php`; `php -S 127.0.0.1:18080 scripts/g2/router.php`; Vite127.0.0.1:15173 with `VITE_API_URL=http://127.0.0.1:18080/api` and empty Reverb key. Frontend `npm run smoke:g2` requires the synthetic marker and blocks external hosts. It creates only synthetic orders, simulates losing the creation response, and saves redacted JSON/screenshots in the sibling reports/g2 folder. Follow with G1/G0 smoke, responsive regression and build. Private guest tokens are not serialized into test results.

Run frontend `npm run smoke:header` before rendering the report. This checks viewport PNG dimensions and live sticky header / fixed bottom navigation bounds on checkout and shop, at six widths before/after scroll and checkout interaction. G2 screenshots now use `captureEvidence`: scroll to top for overview and capture the viewport, with separate scrolled totals views. Full-page screenshots taken while scrolled can draw sticky/fixed controls in the middle of a long document image; those are not accepted as screen evidence. The original faulty images and red regression results are retained under the local report's header-before folder.
