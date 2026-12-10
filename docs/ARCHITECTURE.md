# Architecture working record

Status: initial direction only. Complete during WC-001 through WC-003. Master guide sections 4, 7, 10 and 12 are requirements. ADR-0001 records fixed platform/budget decisions; other details are provisional until inspection.

## Initial design

- Browser -> Nginx/Apache + PHP-FPM -> WordPress + WooCommerce -> MySQL/MariaDB. Optional free CDN/host cache for public pages only; dynamic private cart, checkout, account and tracking bypass.
- Custom theme renders store, content and native tracking view. Core plugin supplies business rules and roles; courier plugin owns booking/events/tracking/settlement; marketing plugin owns consent and event outbox. SEO uses one coherent source. No separate SPA/commerce database or required paid service.
- Woo CRUD + HPOS for order access; Woo stock/checkout authoritative. Custom indexed tables only where durable shipment/outbox/access uniqueness needed. Document migration versions and rollback before implementation.
- Action Scheduler + verified cron; background provider calls; local cache; fail closed in mock/staging. External APIs never needed for product browsing or checkout persistence.
- Single store initially; future multi-store is separate decision. No automatic table sharing.

## Observed environment (fill after inspection)

| Component | Value / evidence |
| --- | --- |
| Repo root, base branch, commit | TBD |
| Deployment root / web server | TBD |
| WP/Woo/PHP/DB versions | TBD |
| Required PHP extensions | TBD |
| Existing theme/plugin list and compatibility | TBD |
| HPOS / checkout mode | TBD |
| Disk / inode quota, free counts | TBD |
| Cron / worker limits | TBD |
| Mail / backups included | TBD |
| Local mock transport / fixtures | TBD |

## Interface and schema inventory (populate with actual code paths)

| Interface / module | Owner / code path | Data authority | Tests |
| --- | --- | --- | --- |
| Catalog and inventory | TBD | Woo | TBD |
| Checkout and shipping | TBD | Woo + custom shipping rules | TBD |
| Shipment booking | TBD | Courier adapter + durable intent | TBD |
| Tracking access/timeline | TBD | Plugin-owned sanitized cache | TBD |
| Payout reconciliation | Courier plugin, mock finance reviews | Staff statement matched to booked consignment and unique payout batch/line | HPOS-safe, integer BDT paisa, append-only corrections |
| Marketing event outbox | StockifyBD Marketing 0.1.0 | Optional browser grant + successful classic COD checkout | Unique order/event occurrence, expiring worker lease, FK erasure and synthetic restore. See [WC-019 handover](handover/WC-019-consent-and-attribution.md). |
| SEO metadata | TBD | One selected provider | TBD |
| Media/inode audit | StockifyBD Commerce WP-CLI | Core metadata and offline file counts | [WC-017 baseline and commands](handover/20261207-WC-017-media-budget.md) |

Document table names (dynamic prefix), schema version, unique constraints/indexes, migration safety, status mapping and failure/recovery paths here or link code/ADR. No fabricated schema claims. Proposed schema in master guide, not implemented.

## WC-001 local discovery (supersedes initial TBD entries for local only)

Windows 11 AMD64 build 26200, portable PHP 8.3.37 NTS, SQLite 3.54.1 via WordPress SQLite Database Integration 3.1.3, WP-CLI 2.12.0. Demo stack WordPress 7.1.5 and WooCommerce 11.3.1. Local listener PHP built-in server on 127.0.0.1:8895, project root C:\StockifyBD, web root wordpress/. PHP includes GD, intl, mbstring, curl, OpenSSL, fileinfo, zip, sqlite3 and pdo_sqlite. No MySQL/MariaDB client or Docker on PATH. Windows C: free 68,634,136,576 bytes at inspection. Webroot 9,316 files, 168,154,546 logical bytes, before guard. These are local measurements. Hosting inode quotas, worker capacity, mail, backup and MySQL/MariaDB compatibility await staging. Preserve theme for presentation; retain Woo CRUD. SQLite is for local smoke testing only. No deployment or schema migration.


WC-002 uses an independent, marked .local/wc-lab/ directory, optional .local/wc-lab-clean/, separate portable PHP binary, SQLite file and synthetic identity. No custom tables or migration. Safety component: wordpress/wp-content/mu-plugins/stockifybd-local.php. Integration checks: tests/local-smoke.php. Nine checks cover local mode, not checkout or concurrent writes. Original classic theme remains the single presentation layer. HPOS observed disabled on first disposable SQLite fixture. Test CRUD on representative MariaDB/MySQL before declaring compatibility. Do not migrate the demo DB to obtain evidence.

WC-003 adds wordpress/wp-content/plugins/stockifybd-commerce/stockifybd-commerce.php (StockifyBD\\Commerce namespace). The plugin owns checkout defaults and the customer-facing COD-only gateway policy. WooCommerce owns pages, cart calculation, order storage and COD processing. No custom order table, REST endpoint, credential or uninstall deletion. Dev provisioning preserves original cart/checkout pages and uses existing shortcodes or dedicated classic pages. See ADR-0002.

WC-004 page inventory: homepage / uses front-page.php and staff-editable WP Page fields/blocks. Shop, product_cat and product_brand archives use woocommerce.php with Woo sorting/pagination. Product pages use Woo's single-product hooks, price, stock, SKU, gallery and cart. Catalog staff own product/term content. The seeded Home is editorial content; the shop stays a distinct Woo page. Existing local noindex settings apply; production indexability is WC-016.

WC-005: Woo remains the product/variation, price and inventory authority; search reads Woo's product lookup, WP terms and two product metadata fields via scoped, prepared product queries. Ordinary search matches titles and descriptive content. Exact SKU/model relevance precedes text matches unless the shopper chooses another sort. Combined filters and pagination use the main catalog query. Search/refined views request noindex, and Clear all links to the unfiltered shop. Ordinary product and taxonomy URLs remain Woo's discovery targets. No extra canonical tag or indexable landing page per filter combination; project-wide canonical/sitemap ownership remains WC-016.

WC-006: native zone state locations BD:BD-13 and 63 individually enumerated other BD states, instance-level flat rates, non-taxable demo shipping. Unknown district has no matching method. One delivery address, required recipient/mobile/area/full address, district selection, optional landmark/email/note. Uses Woo order CRUD, original carrier-independent codes and server-calculated totals. Mobile input normalization follows Bangladesh country code and 10-digit national number shape, without guessing current operator allocations (BTRC National Numbering Plan and ITU country numbering references).

## WC-007 order placement and stock

Woo native product/variation settings determine whether a sale consumes a counted unit. Blank, unmanaged quantities stay blank. The custom theme presents these orderable items as “Available to order.” A Woo “In stock” filter URL retains its existing key and includes all orderable products with that status. Explicit backorders retain their separate filter.

Classic checkout emits an opaque attempt token tied to the Woo session. After validation the commerce plugin locks that attempt on the shared MariaDB connection and looks up an HMAC in private order metadata via Woo CRUD. The marker is saved with the order. Overlapping or already recorded submissions fail closed. The Woo session starts a fresh intent on a new cart. If checkout throws while creating a tagged pending COD order, it is cancelled and retained for audit. An unexplained interruption after recording an intent needs order review before retrying.

Woo owns stock reservations, expiration, reduction and pre-dispatch cancellation. Positive-total COD orders enter On hold. Acceptance does not record a paid date or a settled payout. The MariaDB lock assumes one primary database connection for the request; recheck hosting topology on staging. The single-host SQLite development fallback uses nonblocking file locks in the private database directory with at most 256 filenames. No custom inventory tables, persistent SQL locks, per-order files or migration. See ADR-0003.

## WC-008 staff operations

The custom commerce plugin registers staff capabilities and a private Order desk. Action handlers require POST, a scoped WordPress nonce and the operation-specific capability. Reporting omits address and staff notes. Admin-created COD orders use Woo product, shipping and order objects and native reservations. An actor-bound intent protects a repeated manual form submission. Fulfillment changes use a per-order lock and Woo CRUD metadata for the stage, actor and UTC time. Supplier verification applies to source-to-order lines. Stock reductions and collections are distinct. No separate order table or carrier call. Private staff notes use Woo notes and retain the actor ID. Existing orders without a stage appear as received. For historical orders without the per-line inventory snapshot the desk reads current product inventory settings.

## WC-029 responsive catalog

The commerce plugin owns the GET filters and sanitized search state. The theme places the shared form in native details on the archive and progressively moves it into a modal dialog on phones. Without JavaScript it remains an inline form. Woo renders the product loop, order controls and native taxonomy archives. The stylesheet, filter script and icon font are served locally. The redesign adds no schema or third-party integration.

## WC-009 mock courier

The project courier plugin owns the v1 shipment/intent and event tables, mock capability interface and one Action Scheduler job. It gets order data through Woo CRUD. Each job carries only a shipment ID. The plugin never records recipient names, addresses, phones or raw provider bodies. [Storage and transaction decision](decisions/ADR-0005-courier-mock.md) · [Merchant API inventory](STEADFAST_API.md).

## WC-010 staff courier boundary

Order desk exposes local booking entry points. The courier plugin validates role, per-order approval and current eligibility. Each distinct parcel uses one asynchronous job and one durable dispatch claim. Receipt reconciliation reads the independent mock carrier ledger. See [booking states and schema v2](decisions/ADR-0006-mock-booking-recovery.md).

The Courier plugin authorizes the virtual `/track-order/` route and selects allowlisted display fields from Woo order CRUD and the saved shipment ledger. The theme renders a standalone English or Bangla page using local assets. Schema v3 adds one InnoDB row per guest order with unique indexed token and session digests. One conditional update consumes each link. The tracking handler has no booking, lookup or scheduler call.

WC-012 schema v4 adds an indexed due time, source watermark, terminal window, retry fields and optional mock hub codes. Receipt processing and polling share transactional normalization under the parcel row lock. A distinct Action Scheduler group serializes read-only mock polling for the single account. An authorized stale view can enqueue a coalesced wake.

WC-014 stores immutable finance review revisions per mock consignment and permanently associates each (batch reference, payout line) pair with one shipment. Writers lock the booked shipment inside an InnoDB transaction. A stale form cannot overwrite another staff member's review, and a replay of the identical revision is harmless. New bookings freeze line IDs, product/variation IDs and quantities. Earlier bookings retain a null manifest; finance must check the original dispatch record for the first review. Unknown collections and settlements remain unknown until entered. Collection, quoted/actual fees and signed settlement use integer paisa. Reviews and inspected return counts have no Woo payment, completion, stock, refund or pickup side effects.

## WC-016 search discovery

The commerce plugin supplies one document canonical, robots and Open Graph policy. The WooCommerce renderer owns the structured-data graph. WordPress core owns sitemap pagination and XML rendering. Post and term metadata store merchant overrides. Redirects point to current objects by ID. The seven rotating UTC counters contain no request URLs. A bounded optional daily WP-Cron check shares its implementation with the on-demand WP-CLI audit. See [editor and operator guidance](SEARCH_DISCOVERY.md).

## WC-018 service records

The commerce plugin stores each service case in a non-public WordPress post linked to its Woo order. Case writes and privacy erasure share a per-order lock. One bounded, re-encoded photo is stored with the case. Woo CRUD owns orders and refunds. The finance screen reads the optional mock reconciliation ledger. See [WC-018 handover](handover/WC-018-returns-and-finance.md) for roles, retention and rollback.

WC-020 schema v2 keeps the event ID primary key and order/event uniqueness. Nullable order IDs allow multiple pre-order occurrences. Withdrawal still cascades from the existing consent table. WP-CLI explicitly upgrades v1. The server-only checkout event uses a grant-bound key for a Woo cart attempt. [Migration and rollback](handover/WC-020-meta-mock.md).

WC-021 generates a local RSS file through WP-CLI, outside the WordPress webroot. Product data comes from Woo getters, stable catalog IDs are shared with marketing events, and the feed uses the order desk’s source-after-order rule. [WC-021 handover](handover/WC-021-catalog-feed.md).

The homepage shortcode samples Woo parent product IDs without replacement. The shared short-lived cache holds only eligible IDs. Each visit chooses independently, with optional priority SKUs and category matches in the first 12. Woo supplies fresh prices and native purchase actions. Deferred batches recheck visibility and stock. [Implementation and editor settings](handover/WC-033-home-collection.md).

WC-021 · The staff Campaign orders screen reads consented, retained checkout and confirmation snapshots from the existing marketing tables. First/last attribution is fixed at checkout. The commerce role installer grants the dedicated reporting capability. [Screen and recovery notes](handover/WC-021-campaign-order-dashboard.md).

## Stockify Manager and search diagnostics

The commerce plugin provides the Stockify Manager menu, order desk and shared search rules. The stockifybd-seo plugin adds a permission-checked Search visibility submenu backed by those rules. It registers admin diagnostics and uses WooCommerce for pricing, inventory and product identity. WooCommerce remains the storefront product schema provider. The offline review bundle includes both plugin directories. See the [management handover](handover/20261210-WC-043-stockify-manager.md).
