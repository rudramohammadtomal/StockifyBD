# WC-011 private order tracking

Feature branch `feat/WC-011-private-tracking` starts at the verified WC-010 head `3209110`. The customer page lives at `/track-order/`. Store navigation, the guest order receipt and My Account link to it when the local or staging mock integration is ready.

## Local operation

Use the project theme, WooCommerce, StockifyBD Commerce and StockifyBD Courier with the private MariaDB mock store. Run `wp stockifybd courier install` to install schema v3 after backing up any retained fixture. The upgrade adds one guest-access table. Booking rows, customer orders, inventory and carrier receipts are read through their existing owners. The SQLite storefront is a separate installation.

Guests open their order confirmation, choose **Get private tracking link**, then **Open tracking**. The link can also be copied and pasted on the public tracking page. Issuing a replacement retires the previous link and session. An operator can run `wp stockifybd tracking revoke ORDER_ID` to revoke both. Signed-in customers choose **Track order** beside an order in My Account. Account ownership is checked on every request, including refresh. Signing into an account takes precedence over an existing guest session.

## Access and operations

Guest links use 32 random bytes, expire after seven days and can be exchanged once. The browser removes the fragment, posts the token and receives a 30-minute HttpOnly, SameSite=Strict cookie scoped to the tracking path. HTTPS is required outside loopback local development. Only keyed digests are stored. Guest orders are rechecked after exchange and on each read. Twenty tracking form submissions per five-minute window share a limit per hashed direct client address. These are local development defaults. Confirm the timing and trusted proxy configuration before release.

The route serves local scripts and styles, skips theme-wide analytics, sends private/no-store, noindex and no-referrer headers and has no public page record or REST listing. Configure any future edge, hosting or page cache to bypass the entire tracking path, including errors, queries and POST. Exclude request bodies, cookies and private order confirmation URLs from access diagnostics. Verify these settings against representative hosting before release.

The timeline reads saved snapshots. Store and mock courier events have separate sources. Dhaka time is UTC+6. A status-only response, missing location or missing code stays explicit. Refresh rereads the local database. Customer support uses the published contact page if available, or points customers to their original ordering channel. The official Steadfast portal is an optional outbound link with no parcel data attached. Live transport remains disabled. WC-012 covers ingestion, polling and deduplication.

## Reproduction and rollback

Run `./scripts/test-hpos.ps1 -Tracking` with loopback ports 8896 and 8897 available. It creates synthetic HPOS orders and test accounts, runs access tests through WordPress and captures desktop and mobile previews. `./scripts/test-hpos.ps1 -Courier` exercises the earlier mock workflow. The disposable store is removed on exit. The test browser profile and its short-lived private cookies live inside that store.

On a retained mock store, pause its worker and take a consistent pre-upgrade database backup. Deactivating Courier removes tracking and preserves shipment data. Before switching to older schema code, restore the matching backup in a separate private copy with workers paused. Verify existing invoices and receipts. Never overwrite subsequent orders. Do not transfer the guest-access table, real order keys, cookie values or full receipt URLs in a handover.

## Verified handover

The final tracking, courier, and combined staff/booking suites all exited 0. See [TEST-20261204-007](../TEST_LOG.md) for command details, earlier failures and coverage. The functional change is at `0e0341b` and the previews are at `f381b1a`. The implementation is ready for review on the [private WC-011 branch](https://github.com/rudramohammadtomal/StockifyBD/tree/feat/WC-011-private-tracking). Use this branch for WC-012. Staging and release are pending.

[Desktop preview](wc011-tracking-desktop.png) and [mobile preview](wc011-tracking-mobile.png) show the same synthetic guest shipment at 1440px and 390px widths. Both captures include the entire page.
