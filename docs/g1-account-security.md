# G1 account security

SEC-01: `/forgot-password` returns the same neutral envelope for registered and unknown addresses. It queues only an email address and locale; the worker creates a broker token and sends the email. Tokens are hashed, expire after 60 minutes, are throttled for 60 seconds, and are deleted after successful use. The action URL uses `FRONTEND_URL/reset-password#token=…&email=…`; the browser removes the fragment and keeps credentials in memory.

SEC-02: login, registration, forgot and reset have independent per-email and per-IP minute limits (10/30, 5/10, 3/10, 5/20 respectively). Responses use the API envelope, status 429 and Retry-After. Password changes and resets increment `users.auth_version`; every bearer request checks the current database version and member status. Refresh preserves the version. JWTs issued before this migration have implicit version 0 and remain usable until a password change. Query/body JWT authentication is disabled. Database role changes take effect on the next request.

SEC-03: order and booking requests prohibit client-supplied `member_id`. The service derives ownership from the authenticated user. Guest orders have no member. Existing profile, equipment, social and media ownership/audience restrictions remain covered by the full backend suite. Order history/admin workflows and pricing/stock rules are tracked in G2; booking administration/concurrency are G4.

## Deployment sequence

1. Back up the database. Run `php artisan migrate --force` before switching backend traffic (adds `auth_version`, default 0). Keep this column during a code rollback until all processes use the old code.
2. Set `FRONTEND_URL` to the actual HTTPS frontend origin, independent of the inbound Host header. Configure a real SMTP/provider mailer and MAIL_FROM_ADDRESS. Log and any failover containing log are rejected. Array is allowed only for local/testing. MAIL_TIMEOUT defaults to 10 seconds.
3. Use an asynchronous queue (`QUEUE_CONNECTION=redis` or database with its jobs table) and a running default-queue worker, e.g. `php artisan queue:work --tries=3 --timeout=30`. Production refuses the synchronous queue uniformly. Failed delivery rolls back token creation before a worker retry. Monitor failed jobs/queue health; HTTP acceptance is not a delivery receipt.
4. Use a shared persistent `CACHE_DRIVER=redis` for rate limiting and JWT blacklisting across web workers. Configure trusted proxies correctly so IP limits use the client IP. CORS uses bearer headers without credential cookies; verify the configured frontend can preflight and call the API through the deployment proxy.
5. Deploy frontend and restart long-running queue workers after refreshing configuration. Smoke-test with a controlled mailbox: request link, reset, login, verify old sessions fail on `/me`, `/refresh`, and checkout. Never log reset request bodies or tokens in observability/proxy tools.

No production SMTP, external delivery, reverse proxy or production worker was exercised by the local acceptance suite. A local Mailpit SMTP inbox (without relay) was used instead.

## Repeat local acceptance

Run `php vendor/bin/phpunit` (isolated SQLite configured by tests/bootstrap.php). Run `docker compose -p jbam-g1 -f docker-compose.g0.yml run --rm check` for a disposable MySQL migration + Redis probe; stop with the same project/file using `down`.

For browser tests, start Mailpit on loopback ports 11025 (SMTP), 18025 (HTTP); seed with `php scripts/g0/fixture.php`; serve `php -S 127.0.0.1:18080 scripts/g1/router.php`. Start frontend Vite on 127.0.0.1:15173 with `VITE_API_URL=http://127.0.0.1:18080/api`, `VITE_REVERB_APP_KEY` empty. Run frontend `npm run smoke:g1`; `PLAYWRIGHT_CHROMIUM_EXECUTABLE` may select an installed Chromium. The runner requires `/__g1`, blocks external browser hosts, uses only synthetic accounts, and writes redacted results/screenshots into the sibling `reports/g1` folder. Then run the G0 smoke/layout suites and `npm run build`.
