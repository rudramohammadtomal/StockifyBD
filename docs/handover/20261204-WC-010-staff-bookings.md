# WC-010 staff mock bookings

Branch `feat/WC-010-staff-bookings` starts at the verified WC-009 commit `111470f`. See the [booking and recovery decision](../decisions/ADR-0006-mock-booking-recovery.md) and TEST-20261204-006 in [the test log](../TEST_LOG.md).

## Verified outcome

Codex self-reviewed the implementation and completed the offline staff and migration suite at `5acb11f`. Direct HTTP submissions covered single versus bulk, bulk versus bulk and single versus single using independent workers. The mock ledger recorded exactly one submission for each newly dispatched parcel and zero for requests stopped before dispatch. Both v1 parcels retained their identities after migration. All 11 recorded invoices had the expected final state and every checked COD order remained unpaid. A lost reply with complete independent evidence recovered its original receipt. A status-only reply or missing record stayed under review after repeated checks. Both hard-exit tests used separate PHP processes. The private branch is [feat/WC-010-staff-bookings](https://github.com/rudramohammadtomal/StockifyBD/tree/feat/WC-010-staff-bookings).

## Staff workflow

Use a local or private staging MariaDB mock store with WooCommerce, StockifyBD Commerce and StockifyBD Courier active. Run `wp stockifybd courier install` for v2. On an upgraded installation, an administrator's next wp-admin visit applies the new booking role capability. The normal storefront SQLite database is separate.

Open **Order desk**. On a fixture order, choose **Review mock courier booking**. For bulk, select order checkboxes and choose **Preview selected mock bookings**. Review the address and COD for each order before choosing **Confirm mock bookings**. Only packed, fixture-marked, unpaid on-hold BDT COD orders with valid delivery details may proceed. Normal customer orders are excluded from this mock workflow. An operator can run the existing scoped local worker with `wp action-scheduler run --hooks=stockifybd_process_mock_shipment --batch-size=25 --batches=1`.

Refresh the results or reopen an individual order to see its current state. For an unclear or interrupted attempt, choose **Check mock receipt**. The check reads the original invoice. A result with insufficient evidence stays under review. Repeating a confirmation cannot create a new parcel. The receipt checker never requests a booking.

## Reproduce and roll back

- Run `./scripts/test-hpos.ps1 -Courier` for compatibility with the original courier and COD behaviors.
- Run `./scripts/test-hpos.ps1 -Bookings -Staff` with ports 8896 and 8897 free for the real WordPress staff forms, mixed outcomes and hard worker exits. The migration test reads the historical v1 installer from the checked-out repository's Git history. The script owns a disposable loopback database and synthetic users.
- For a retained mock store, pause the worker and take a consistent backup before migration. Capture Woo orders, WordPress roles/options, Action Scheduler and courier tables together. Keep queued and sending records for inspection. Deactivating Courier hides its screens and preserves its ledger. To inspect a v1 rollback, restore the pre-migration backup in an isolated copy with workers paused and compare invoices and receipts. Do not run old workers on v2 or overwrite later orders with an older snapshot.
- Live Steadfast access, real bookings, provider webhooks, online payments and staging deployment are outside this ticket. WC-011 is the native private customer tracking page. Use the WC-010 branch as its base.
