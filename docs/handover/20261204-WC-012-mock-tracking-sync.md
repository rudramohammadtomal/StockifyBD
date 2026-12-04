# WC-012 mock tracking updates

Branch `feat/WC-012-mock-tracking-sync` starts at main `c094b75`. The v4 schema applies to the existing MariaDB mock courier ledger. Shipment updates have no write path to Woo order status, payment, stock or booking.

## Operation in a private mock store

Use the StockifyBD Courier and Commerce plugins with WooCommerce and the project theme. Run `wp stockifybd courier install` on the backed-up local/staging mock database. This installs v4 and registers one five-minute Action Scheduler sweep in group `stockifybd-tracking-mock`. The worker reads up to five due parcels for at most ten seconds per batch. At most one worker holds the store account lock, and successive batches respect a one-minute minimum interval. A read started just before a hard exit leaves a five-minute cooldown. Live mode and production are disabled by the existing environment guard. For a local store with cron disabled, run `wp stockifybd tracking poll` to process due work, or run the dedicated Action Scheduler hook. Representative-host cron remains a release task.

Use `wp stockifybd tracking sample SHIPMENT_ID in_transit` to select a fixed history example, or choose `hold`, `delivered`, `unknown`, `late`, `outage`, `throttled` or `baseline`. The sample changes the mock's next response. It leaves the scheduled deadline intact. In **Mock courier bookings**, staff can open **Mock tracking health** to see due, stale and retry counts, failed reads, cases needing review, last success, the next sweep and any queued wake. **Refresh due mock tracking** coalesces work and respects the same budgets. An authorized visit to stale tracking also wakes due work. The customer request renders the cached page.

Active mocked parcels refresh after approximately 12 minutes plus short jitter. The project filter `stockifybd_mock_poll_seconds` adjusts the active interval. Held parcels and parcels over seven days old use an hourly interval. Delivered, partially delivered, cancelled and returned statuses stay terminal. Reconciliation checks continue up to a 24-hour window. Transient errors use exponential backoff capped at six hours plus jitter. A mock Retry-After pauses the whole store account. These are development defaults and do not establish any Steadfast merchant rate.

## Facts and recovery

Full history uses the provider event ID or a fingerprint of normalized immutable facts when the ID is absent. Reorder and replay are safe. Conflicting facts for a saved ID roll back the snapshot. An older history response may backfill an earlier scan while the current status stays protected. Unknown raw codes stay in the private ledger and appear to customers as needing review. Status-only profiles record only observed changes, at merchant receipt time, with separate labels. Only explicitly supplied mock hubs appear on the page. Limits are 100 incoming events per snapshot and 500 per parcel. On overflow the prior evidence remains and the parcel shows a review condition. The customer view displays up to 50 recent entries chronologically.

Existing history watermarks come from saved carrier events. Existing verified status-only snapshots seed a single observation using the original recorded time. Reinstalling preserves those observations and the previous access and receipt ledgers. On a retained fixture, pause workers and take a consistent database backup before upgrading. To rehearse rollback, restore the pre-upgrade backup to a separate mock copy and run the matching v3 code there. Do not run old workers on the v4 database or replace later orders with an older backup.

## Reproduce

Run `./scripts/test-hpos.ps1 -Polling` for the archived v3 migration, Action Scheduler path, duplicate and out-of-order reads, concurrency, terminal protection and failure budgets. Run `./scripts/test-hpos.ps1 -Courier`, `./scripts/test-hpos.ps1 -Tracking` and `./scripts/test-hpos.ps1 -Bookings` for regressions. Run the latter two separately because they share loopback ports. WC-013 requires a verified merchant contract and separate permission for external access.

Implementation c0d20d1 passed self-review and the polling, private HTTP and staff regression suites. The courier regression also passed. See TEST-20261204-009. The [private branch](https://github.com/rudramohammadtomal/StockifyBD/tree/feat/WC-012-mock-tracking-sync) is ready for review.
