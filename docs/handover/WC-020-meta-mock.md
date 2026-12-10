# WC-020 · Local Meta measurement

Base adb53a8 on feat/WC-032-shopping-experience. Owner selected first staff confirmation of sourcing and availability for COD Purchase. Commit aa031e9 implements that server-side milestone in the local marketing queue. Notice version 2 requires renewed opt-in before an older grant can qualify for Purchase. The catalog identifier uses the Woo variation ID when present, otherwise the product ID. Value is the confirmed BDT order total including shipping.

The offline marketing suite ran with powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Marketing and exited 0. A sourced order failed confirmation until availability was verified. Confirmation yielded one BDT 1,070 Purchase. Repeated confirmation, packing, explicit event replay and a later synthetic delivery-related order save preserved the event ID and payload. The order remained unpaid. Capture, erasure, opt-out and restore regressions passed. No carrier or Meta endpoint was called.

The first checkpoint above covered the staff milestone. The following checkpoint completes the local browser and server mock.

## Browser and server mock

Marketing plugin 0.3.0 and schema v2 add the optional event adapter. Two boolean switches are required, `SBD_MARKETING_MOCK` and `SBD_META_MOCK`, in an authorized local or staging store. Both default to off. The normal demo and production have no external sender. Consent notice 3 explains the shopping events in English and Bangla. Earlier notice versions cannot authorize this adapter. Re-consent replaces the old browser grant.

| Event | Origin | Recorded details |
| --- | --- | --- |
| PageView | Public storefront, browser and server | Event ID only in the browser options |
| ViewContent | Public product detail, browser and server | Woo product ID for the page rendered |
| Search | Public Woo product search, browser and server | Event occurrence without the query |
| AddToCart | Successful Woo cart addition, server only | Added quantity and variation ID when present |
| InitiateCheckout | Nonempty native checkout form, server only | Quantity and an event ID stable for that checkout attempt and grant |
| Purchase | First staff confirmation, server only | Confirmed BDT total and order item IDs and quantities |

Each public browser event uses the Pixel call shape with `eventID`. The simulated CAPI request uses that same ID as `event_id`, with the same event name and custom data. Browser calls dispatch an in-memory event in the mock. Account, checkout, receipts, private tracking and admin pages get no marketing script. Wishlist and payment-information events have no qualifying launch flow. The internal OrderPlaced record is excluded from the Meta adapter.

Run `wp stockifybd marketing install` in the marked store for the explicit migration. The schema makes order ID nullable for browsing events and preserves the unique order/event pair for confirmed orders. Both old and new schemas support withdrawal and privacy erasure. The existing leased queue retains the same ID and occurrence time on retry. Withdrawal removes linked rows through the existing foreign key. See the WC-019 handover for retention, backup and cleanup. To roll back, disable the mock flag. For a full schema rollback, restore the matched pre-upgrade database and plugin during an authorized maintenance window and reconcile subsequent bookings, orders and privacy requests. Do not convert a populated v2 column back to NOT NULL while browsing events exist.

The mock transport constructs the `data` envelope locally and uses a fixed synthetic user agent and `.invalid` source URL. It sends no network request and cannot use merchant credentials. An authorized live adapter would need an approved data contract, genuine source and permitted matching fields, credential management, and Events Manager verification. Meta's public Graph documentation identified v27.0 during this review. The event-parameter reference documents website source, source URL and browser user agent. A published API version does not establish merchant or dataset compatibility. [Graph API versions](https://developers.facebook.com/docs/graph-api/) · [Conversions API event parameters](https://developers.facebook.com/docs/marketing-api/conversions-api/parameters/v25.0/) · [Pixel and server deduplication](https://developers.facebook.com/documentation/ads-commerce/conversions-api/deduplicate-pixel-and-server-events)

## End-to-end evidence

The final `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Marketing` run exited 0 on WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.3.37 and disposable MariaDB 11.4.9. The first extended run missed browser events because the DevTools page listener was not enabled before navigation. The corrected run observed the events in Chrome. It exercised a guest COD order for an unmanaged variation, first/last campaign consent, the private checkout path, staff availability confirmation, packing and a delivered shipment from the existing mock courier.

The store produced two PageViews plus one each of ViewContent, Search, AddToCart, InitiateCheckout and Purchase in the consented journey. Checkout reloads preserved one attempt. Product and search browser IDs and data matched their server envelopes. AddToCart and Purchase referenced the same variation. A refused opt-in produced no measurement on staff confirmation. A simulated temporary failure retried with the original envelope. An ambiguous acknowledgment was classified as retryable. Revocation during a lease prevented completion. Staff reconfirmation and the courier delivery update preserved the original Purchase. The populated v1 schema upgraded twice without changing the original row. Both populated tables passed the isolated restore checksum test.

WC-020 is READY_FOR_REVIEW on the existing local storefront branch. Next is WC-021 for the product catalog feed, with GA4 optional. Validate the eventual feed IDs against the same parent/variation rules. No real Meta event, courier booking or payment was sent.
