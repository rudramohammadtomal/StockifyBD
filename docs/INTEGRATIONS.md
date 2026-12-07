# Integration contract and credential register

Status: documentation only. No live merchant contract, tokens or response payloads were inspected. Master guide sections 7 and 8 define requirements. Never put secret values here. Record API contract source/version, verified capabilities, exact field names and redacted/synthetic fixtures as evidence. Do not invent endpoints from examples.

## Modes and configuration

| Configuration name (provisional) | Initial value / rule |
| --- | --- |
| `WP_ENVIRONMENT_TYPE` | local or staging until approved production |
| `STORE_EXTERNAL_MODE` | mock; deny unexpected outbound side effects |
| `STORE_STEADFAST_ENABLED` | false until approved |
| `STORE_STEADFAST_BASE_URL` | verify allowlisted HTTPS merchant host |
| `STORE_STEADFAST_API_KEY` / `STORE_STEADFAST_SECRET_KEY` | restricted runtime secret only |
| `STORE_STEADFAST_WEBHOOK_TOKEN` | secret, nonempty if verified auth requires it |
| `STORE_META_PIXEL_ENABLED` / `STORE_META_CAPI_ENABLED` | false until owner approval/consent |
| `STORE_META_DATASET_ID` / `STORE_META_ACCESS_TOKEN` | dataset ID/config and restricted token; no values here |
| `STORE_META_GRAPH_VERSION` / `STORE_META_TEST_EVENT_CODE` | verify current provider contract; test-only when approved |
| `STORE_META_PURCHASE_MILESTONE` | proposed confirmed COD; owner confirmation required |
| `STORE_ONLINE_PAYMENT_ENABLED` | false; deferred, no gateway implementation |

Exact configuration names/location selected by developer; document actual names without values. Use environment or protected host configuration, not public theme JS, public files or ordinary shared logs. Tests must prevent live sends by default. Never assume hostname alone selects production.

## Steadfast contract ledger

Reference hints: https://github.com/steadfast-it/SteadFast-Laravel-Package ; public tracking https://www.steadfast.com.bd/tracking . SDK is evidence, not a dependency; merchant documentation governs live calls. Base URL reported as `https://portal.packzy.com/api/v1`. Current contract: UNVERIFIED.

| Capability | Candidate endpoint / source | Status / evidence |
| --- | --- | --- |
| Booking | `POST /create_order` | unverified |
| Bulk booking | `POST /create_order/bulk-order` | unverified |
| Current status | `GET /status_by_cid/{id}` | unverified |
| Invoice lookup | `GET /status_by_invoice/{invoice}` | unverified; may be legacy |
| Tracking code lookup | `GET /status_by_trackingcode/{code}` | unverified; may be legacy |
| Full history | `GET /trackings_by_invoice/{invoice}` | listed in SDK; response and account access unverified |
| Location / next destination | actual documented fields/messages only | unknown; do not fabricate |
| Customer tracking URL | API field or documented pattern | unknown; generic official portal + code fallback |
| Webhook | account-registered route and verified auth | SDK describes Bearer token; merchant config unverified |
| Return, pickup, payouts | see master guide | unverified |
| Rate limits / cache TTL / timezones | merchant documentation | unknown |

Verification record template:

- Date, account/environment label (no identifiers/secrets), reviewer:
- Source/document version or support confirmation:
- Read-only authorization and exact redacted command/fixture path:
- Response schema, status codes, error cases, field lengths/timezone:
- Rate limits, retry/idempotency and webhook authentication:
- Verified capabilities / unsupported capabilities:
- Redacted test evidence and next steps:

Do not perform a live booking to verify an endpoint without separate explicit permission and fee approval. Never infer parcel absence from an ambiguous failed call. Polling limits and cache strategy in master guide are proposed defaults, not provider promises.

## Meta and analytics

Reference: https://developers.facebook.com/documentation/ads-commerce/conversions-api and deduplication guidance in master guide. Current dataset, token, Graph version, consent and Purchase milestone not verified/approved. Implement mock outbox, event parity and stable event IDs. Never send live data by default. Record permitted fields and retention, catalog ID mapping and verified Event Manager results (no PII). Ads spend is separate. GA4 optional, disabled until permission/config.

## Payment

WooCommerce native COD is required. Online gateway intentionally deferred, no live account setup. Future gateway contract, fees, verification, refund and idempotency are new owner-approved tickets. No card-data collection.

WC-002 actual implementation: local MU plugin intercepts WordPress HTTP before dispatch, suppresses wp_mail, excludes non-COD checkout methods, and disables the asynchronous Action Scheduler runner. Lab config disables WP-Cron and sets WP_HTTP_BLOCK_EXTERNAL. These application-level guards do not implement the proposed carrier adapter, REST routes, or consent/outbox. No SDK, provider credentials, online payment plugin or tracking script installed.

WC-003 commerce plugin allows native COD in Woo checkout. Online gateways remain deferred. The isolated HPOS test uses no merchant accounts or provider APIs. GitHub origin tracks code and documentation only.

WC-009 public source review and merchant verification checklist are in [Steadfast API requirements](STEADFAST_API.md). The SDK revision is pinned there. All merchant-specific capabilities remain unverified.

WC-009 implementation uses WordPress constants STORE_EXTERNAL_MODE and STORE_STEADFAST_ENABLED. Only the exact mock mode and disabled live flag are accepted, in local or staging. Project classes expose fixture booking, current status and optional history. Unknown operations return unsupported. The mock contains no HTTP client or credential lookup. Actual carrier transport is deferred to WC-013.

WC-010 exercises staff booking through independent mock responses for acceptance, definite refusal, lost reply with invoice recovery, status-only evidence and unknown outcome. Local test hooks simulate worker interruption. No new provider endpoint, token, webhook, real rate or merchant permission was verified.

WC-011 tracking reads the WC-009/010 mock ledger on the merchant origin. Refresh reads the database. The only carrier link is a customer-initiated visit to the generic official portal with no identifier or referrer. The browser loads local assets and makes no courier or analytics requests. Account ownership and guest access are checked before looking up a parcel.

WC-012 mock reads support bounded full-history batches and status-only changes. Merchant contracts, webhook authentication, rate guarantees and account credentials are still unverified. See the [WC-012 handover](handover/20261204-WC-012-mock-tracking-sync.md) for explicit samples and operator commands.

WC-014 uses explicit local mock tracking samples for refusal, return and partial delivery. Collection statements and payout lines are entered by finance staff. The fixture fees are examples. No live payout API or tariff has been verified. Batch/line references identify one signed allocation to a consignment. Multiple real instalments, shared fees and merchant accounting rules need the verified provider contract before automation.

WC-016 renders search and sharing information locally with WordPress and WooCommerce. Manufacturer links are optional outbound navigation for readers. Audits do not contact a manufacturer, Google, an AI provider or the courier. Google validation and Search Console submission require a separate decision for an approved public site.

WC-019 adds the project-owned StockifyBD Marketing mock. It stores approved first/last campaign labels and one internal OrderPlaced event for a consented native COD checkout. The fixture flag is SBD_MARKETING_MOCK. The exact source/medium/campaign allowlist is SBD_CAMPAIGNS. Meta and GA4 remain deferred. [WC-019 handover](handover/WC-019-consent-and-attribution.md).

WC-020 owner decision: count COD Purchase at the first staff confirmation of availability, including sourcing verification when required. The event is server-side and consent-gated. Placement, dispatch, delivery and settlement do not trigger another Purchase. No live provider access authorized.

WC-020 adds SBD_META_MOCK for a local/staging simulation on top of SBD_MARKETING_MOCK. Browser eventID and server event_id share the same occurrence. The worker builds a CAPI-shaped envelope with synthetic source fields and classifies mock acknowledgments. [Configuration, contract references and limits](handover/WC-020-meta-mock.md).

WC-021 implements local product catalog generation only. Source-after-order items use available for order, selected variations use the same ID as ViewContent, AddToCart and Purchase, and a variable landing page uses the parent group. No Meta data source or GA4 integration was connected. [WC-021 handover](handover/WC-021-catalog-feed.md).

WC-013 now has the dated merchant REST guide and a separate webhook reference with community examples. Account evidence and callback enablement remain pending. [Verified documentation versus runtime evidence](handover/WC-013-merchant-guides.md).
