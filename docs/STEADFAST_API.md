# Steadfast merchant API requirements for StockifyBD

Historical SDK inventory reviewed on 2026-12-04 for WC-009. The public SDK describes API v1. The owner subsequently supplied a signed-in REST guide summary and a community-based webhook guide. [Dated contract, sample results and remaining gaps](handover/WC-013-merchant-guides.md). No account response or live access was used. The local provider returns StockifyBD fixture data and does not use the SDK as a dependency. [Pinned Steadfast SDK](https://github.com/steadfast-it/SteadFast-Laravel-Package/tree/6322bb0c84eea33b34cf97d734a6c181428ad97c)

| Operation | Public evidence | Evidence required before enabling a merchant adapter |
| --- | --- | --- |
| Authentication | The published client sets `Api-Key` and `Secret-Key`; its default base is `https://portal.packzy.com/api/v1`. | Verify the base URL, `Api-Key` and `Secret-Key` headers, JSON encoding, permissions and separate test/production credentials. Keep keys in restricted server configuration. |
| Create | `POST /create_order` illustrates `invoice`, `recipient_name`, `recipient_phone`, `recipient_address` and `cod_amount`. Examples nest `consignment_id`, `tracking_code`, `invoice` and `status` inside `consignment`. | Confirm exact field names, constraints for Bangla text/phones, BDT precision, optional notes, duplicate-invoice behaviour and success/error envelopes. Persist intent before dispatch. Reconcile uncertain outcomes before retry. |
| Bulk | `POST /create_order/bulk-order` has individual outcomes. | Verify encoding, item limits, partial success and invoice correlation. An HTTP success alone cannot confirm every parcel. |
| Status | `GET /status_by_cid/{id}` illustrates `delivery_status`. The SDK also lists legacy `/status_by_invoice/{invoice}` and `/status_by_trackingcode/{code}` routes. | Confirm supported identifiers and raw status vocabulary. Status alone cannot recover a missing consignment or prove non-creation. |
| History | `GET /trackings_by_invoice/{invoice}` is separate from current status. | Obtain a redacted event list, ordering, stable event IDs, timestamp semantics and optional location fields. Keep a status-only fallback. |
| Customer link | The public portal accepts a code or link. | Confirm any shipment-specific URL or pattern. Until then use the generic [official tracking portal](https://www.steadfast.com.bd/tracking). |
| Webhook | SDK documents a Bearer-token callback option. | Verify registration, authentication, retries, replay protection and event kinds. No callback route in WC-009. |
| Other operations | SDK lists return/pickup, balance, payments and police-station methods. | Obtain separate scopes, fees, return and payout semantics. These capabilities are unavailable in the mock. |

Source methods and headers were checked against the [pinned HTTP client implementation](https://github.com/steadfast-it/SteadFast-Laravel-Package/blob/6322bb0c84eea33b34cf97d734a6c181428ad97c/src/SteadfastCourier.php).

For WC-013 obtain a dated merchant document or Postman collection, explicit read-only authorization and sanitized samples of success, absent records, errors and throttling. Verify rate limits, retry timing and expiry with the merchant. For future outbound traffic use WordPress HTTP with an allowlisted HTTPS origin, blocked redirects, bounded response size and redacted error codes. Live booking requires separate authorization and a verified fee policy. Store delivery rates of ৳70/৳130 are independent of courier fees.

The WC-009 full-history and status-only samples are internal test scenarios. Fixed fixture timestamps describe the samples. A missing event, hub, destination or tracking URL must stay absent. No production capability can be inferred from a passing mock test.
