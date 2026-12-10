# StockifyBD project status

WC-042 and WC-043 are integrated into main at `093f615`. WC-044 is ready for review in [PR #23](https://github.com/rudramohammadtomal/StockifyBD/pull/23). All 458 targeted Router pages passed desktop and mobile image checks. Across the catalog 7,472 listings have a featured image with missing alternative text. [WC-044 handover](handover/20261210-WC-044-router-photos.md).

WC-043 is ready for review in [PR #22](https://github.com/rudramohammadtomal/StockifyBD/pull/22), based on WC-042. Stockify Manager brings together the order desk and Bangladesh search diagnostics. [WC-043 handover](handover/20261210-WC-043-stockify-manager.md) and [Bangladesh market and search research](BANGLADESH_SEARCH_DISCOVERY.md).

WC-041 merged into main at `06bb1ba` via [PR #20](https://github.com/rudramohammadtomal/StockifyBD/pull/20). WC-042 is ready for review in [PR #21](https://github.com/rudramohammadtomal/StockifyBD/pull/21). All 882 Power Banks pages passed mobile and desktop photo checks. [WC-042 handover](handover/20261210-WC-042-power-bank-photos.md).

WC-040 merged into main at `3f81fa7` through [PR #19](https://github.com/rudramohammadtomal/StockifyBD/pull/19). WC-041 is ready for review on `codex/WC-041-smartwatch-gallery`. All 1,429 reviewed photos on 503 locally published watch listings have image-verified descriptions and passed desktop and mobile checks. [Coverage, tests and recovery](handover/20261210-WC-041-smartwatch-gallery.md).

WC-037 added six visually verified primary-photo descriptions locally. [Test evidence and next batch](handover/20261210-WC-037-product-image-descriptions.md).

WC-036 merged into main in [PR #15](https://github.com/rudramohammadtomal/StockifyBD/pull/15) at 2bd2a0e. All 225 directly populated categories now have bilingual guides locally. [Coverage and recovery](handover/20261210-WC-036-category-guides.md). The project review below describes the preceding main checkpoint.

[10 December project review and owner decisions](handover/20261210-stockifybd-project-review.md) covers the implemented features, eight integrated tickets awaiting acceptance, three release blockers and three deferred tickets. No feature is currently in development. The first release decision is the private staging host and budget.

The WC-034 and WC-035 work merged in [PR #14](https://github.com/rudramohammadtomal/StockifyBD/pull/14) at `f86cf6a`. Of 35 tickets, 21 are done, eight have integrated work awaiting acceptance, three are blocked and three are deferred.

## Milestone history

The WC-035 follow-up verified six of 36 manufacturers and all three missing primary photos locally. All 9,334 published products now have a primary photo. The owner confirmed the remaining 30 are locally sourced, unbranded products. Their brand fields stay empty. [Evidence and checklist](handover/20261210-WC-035-exact-models.md).

At the initial WC-035 checkpoint on `fix/WC-035-catalog-discovery`, all 9,334 published products have a category. The preferred Power Banks archive covers 882 listings, 29 false Noise assignments were corrected, and the theme identifies Bangla guide paragraphs and underlines archive breadcrumb links. At that checkpoint three products lacked exact-model photos. [Catalog results, recovery and remaining work](handover/20261210-WC-035-catalog-discovery.md).

The 10 December WC-034 audit reviewed the parked public domain, 9,334 local product records and 10 storefront URLs. The private report records a confirmed manufacturer mismatch, category coverage, missing product imagery and accessibility findings. [Search and accessibility audit](handover/20261210-WC-034-search-accessibility-audit.md).

[PR #13](https://github.com/rudramohammadtomal/StockifyBD/pull/13) merged into main at 0590142 on 10 December 2026. The merged tree matched the reviewed branch. Main includes variation SKU search in Commerce 0.12.2 and the [61-image README gallery](../README.md#page-gallery). Start new development from main. Private staging, off-site recovery and merchant-specific Steadfast acceptance remain open. [Test results and handover](handover/20261210-WC-025-integration.md).

The private feature branch includes the [WC-022 cache handover](handover/WC-022-cache-and-performance.md) through 100bd2f. The next local check, TEST-WC033-003, passed against that package. An open homepage fetched current product availability and the guest cart used the updated BDT 715 price for the sourced product. Hosted cache verification awaits private staging. [Homepage results](handover/WC-033-home-collection.md#catalog-edits-while-a-shopper-has-the-homepage-open).

The private feature branch contains the WC-023 recovery work through fe33649. Its [recovery handover](handover/WC-023-offline-recovery.md) matched GitHub after the push. The subsequent WC-022 local test verified that reporting staff could read campaign totals, support was denied and signed-out visitors went to login through the proposed Nginx configuration. The same cache checks still need a private staging host. [Local results](handover/WC-022-cache-and-performance.md#campaign-report-behind-nginx).

The private GitHub feature branch contains all ten WC-021 follow-up commits through b2c285c. Its catalog and campaign handovers match the local files. TEST-WC023-008 passed against that package in an encrypted local restore. Nine campaign roles and two synthetic COD orders matched the backup. Staff permission changes after the backup need reconciliation before reopening the admin area. [Recovery evidence](handover/WC-023-offline-recovery.md).

The complete [private catalog correction report](handover/WC-021-catalog-feed.md) is available locally. It lists all 1,252 excluded offers and 171 verifiable brand suggestions. The [campaign order dashboard](handover/WC-021-campaign-order-dashboard.md) uses consented placement and confirmation snapshots. The packaged editor, feed, dashboard and variation checks passed together on 9 December (TEST-WC021-009).

GitHub contains the four recovery commits through 10d887c and the verified [recovery handover](handover/WC-023-offline-recovery.md). The reproducible local release package matched all 65 runtime files used in the recovery tests. [Candidate evidence](handover/WC-025-release-readiness.md).

The private feature branch contains all five commits through [fdd8291](https://github.com/rudramohammadtomal/StockifyBD/commit/fdd8291024245d3d64dda4035e867edd05dd61ab). The retailer-name handover on GitHub was verified against the local copy at push time. Subsequent WC-023 encrypted tests recovered both synthetic COD orders, all 9,698 imported products and variations, and all 20,355 catalog photos locally. Off-site retrieval and hosting acceptance remain open. [Recovery handover](handover/WC-023-offline-recovery.md).

The owner confirmed the imported six-month service warranty. All 6,776 affected listings now use StockifyBD. A disposable rollback test preserved a later merchant edit and the original copy backup. [Verification and private backup](handover/WC-024-retailer-name.md).

WC-013 verified the owner-supplied REST example offline. Both webhook examples remain unverified by the merchant dashboard. Live integration is blocked on account evidence. [Contract handover](handover/WC-013-merchant-guides.md).

All 218 local Woo brand archives and five priority categories have editable bilingual descriptions. Every brand URL passed the content check. [Collection evidence and previews](handover/WC-016-collection-descriptions.md).

The homepage samples up to 100 eligible products per visit. The first 12 include available Bangladesh search-interest picks. Desktop and mobile checks covered rotation, deferred prices and adding to the cart. [Homepage and screenshots](handover/WC-033-home-collection.md).

The full MariaDB import and cutoff restore passed for all 9,698 imported items. [Migration evidence](handover/WC-024-local-catalog-migration.md).

Homepage candidate 6a48571 passed packaged checkout, staff ordering, event/feed identity, claims and two-guest Nginx checks. The separate finance migration and homepage eligibility run also passed. No private staging host exists yet. [Local candidate and host gates](handover/WC-025-release-readiness.md).

The complete local catalog photo restore passed for all 20,355 images. Host recovery testing remains pending. [Measurements](handover/WC-023-offline-recovery.md).

Marketing 0.4.1 verified all 277 exported variation links. The current feed has 8,253 offers including 7,454 sourced after ordering. [Feed evidence and merchant correction](handover/WC-021-catalog-feed.md).

The two-day availability callback is visible in both languages on the four affected local preview pages. [Policy decision and verification](handover/WC-015-availability-callback.md).

WC-025 produced a verified local review bundle. Staging acceptance and owner signoff remain outstanding. [Release handover and outstanding decisions](handover/WC-025-release-readiness.md).

WC-024 reconciled all 9,698 imported product and variation IDs. The local URL map is complete. Original site permalinks were absent from the export. [Migration evidence](handover/WC-024-local-catalog-migration.md).

WC-023 passed its isolated backup/restore and cron rehearsal. Merchant-specific reconciliation and host recovery evidence remain open. [Recovery handover](handover/WC-023-offline-recovery.md).

WC-022 passed local private-cache, price/stock freshness, staff and service checks. The hosting proxy still needs a staging acceptance run. [Cache and performance handover](handover/WC-022-cache-and-performance.md).

WC-021 is READY_FOR_REVIEW locally. The private product feed contains 8,254 offers, including 7,455 sourced items and 278 variations. [WC-021 handover](handover/WC-021-catalog-feed.md). WC-022 is next.

WC-020 is READY_FOR_REVIEW locally. Browser/server identity, a consented confirmed COD Purchase for a sourced variation, retry, withdrawal and mock courier delivery passed. [WC-020 handover](handover/WC-020-meta-mock.md). WC-021 is next.

WC-019 is READY_FOR_REVIEW on the local storefront branch. COD checkout passed with consent off and on. Withdrawal erased linked mock events. The next ticket is WC-020 for the mock Meta adapter. [WC-019 handover](handover/WC-019-consent-and-attribution.md).

WC-018 is READY_FOR_REVIEW on the existing local storefront branch. Private item claims, inspection and refund or replacement outcomes, and a role-restricted COD finance view passed the offline HPOS tests. WC-019 is next. See the [WC-018 handover](handover/WC-018-returns-and-finance.md).

WC-017 is READY_FOR_REVIEW on the existing local storefront branch. The WordPress webroot contains 31,375 filesystem entries, including 20,659 in uploads. Product image generation, concurrent import reuse, quota checks and dry-run cleanup passed local verification. The hosting quota is unknown. See the [WC-017 handover](handover/20261207-WC-017-media-budget.md).

WC-032 is READY_FOR_REVIEW on the local feat/WC-032-shopping-experience branch, based on WC-016 at 9777912. The browser shopping checks and disposable account, COD and stock-concurrency tests passed. See the [shopping handover, screenshots and catalog audit](handover/WC-032-shopping.md).

WC-016 is READY_FOR_REVIEW on feat/WC-016-search-discovery, based on the verified main integration at 8be717c. The commerce plugin now owns search and sharing settings, uses WooCommerce structured data and filters the native sitemap. The local catalog and isolated public-mode tests are documented in the [WC-016 handover](handover/20261206-WC-016-search-discovery.md). Public release decisions and editorial improvements to individual listings remain open.

WC-012, WC-014, WC-015, WC-030 and WC-031 are integrated on main. The five-ticket candidate was retested as a unit. [December 6 merge evidence](handover/20261206-main-integration.md). Earlier status paragraphs below describe pre-merge checkpoints.

WC-031 is READY_FOR_REVIEW. Short, full and variation descriptions support pasted formatting in the local storefront. The KZ AZ09 Pro product rendered real headings, bold text and lists. See the [product formatting handover](handover/20261206-WC-031-pasted-product-formatting.md).

WC-014 is READY_FOR_REVIEW on the existing WC-015 branch. Finance staff matched delivered and refused mock consignments to signed payout evidence, tested partial delivery and preserved Woo inventory and unpaid order state. The owner selected the full launch catalog with staff supply verification. See the [WC-014 handover](handover/20261206-WC-014-mock-cod-reconciliation.md).

WC-030 is READY_FOR_REVIEW on the existing WC-015 branch. The mobile product and guest checkout changes at `887b793` passed the 320, 390, 768 and 1440 px product checks and the local COD and catalog regressions. The [December 6 progress report and handover](handover/20261206-WC-030-mobile-storefront.md) covers completed features, local mock evidence and launch decisions.

WC-015 is READY_FOR_REVIEW on `feat/WC-015-store-pages`, based on WC-012 at `c541018`. The current local storefront uses orange and white. Seven bilingual customer pages, true missing-page responses and local web-server error fallbacks passed verification. The measured median empty-cache mobile load fell from 1.46 s to 1.07 s on loopback. See the [store pages and performance handover](handover/20261204-WC-015-store-pages.md). Publication, refund payout timing and representative hosting checks are pending.

WC-001 through WC-011 and WC-029 are merged on `main` at `5b8cfe0`. The exact integrated source passed the local store, COD, staff, courier and private tracking checks. GitHub shows the six rollback pull requests closed and zero pull requests open. Start WC-012 from `main`. Live courier bookings remain disabled, online gateways are deferred and production acceptance is pending. See the [integration audit and verification commands](handover/20261204-existing-branch-integration.md) and TEST-20261204-008.

WC-012 is READY_FOR_REVIEW on `feat/WC-012-mock-tracking-sync` from the integrated main. Mock history, status-only updates, worker limits and private/staff access passed. See [WC-012 handover](handover/20261204-WC-012-mock-tracking-sync.md). WC-013 needs the verified merchant contract.

## Earlier ticket checkpoints

WC-001 through WC-008 and the WC-029 storefront follow-up are on the local review branch `feat/WC-029-mobile-shop`. The owner assigned review to Codex. The recorded pre-merge status is READY_FOR_REVIEW. See [review evidence and run instructions](handover/20261204-WC-029-mobile-storefront.md) and [the test log](TEST_LOG.md).

The earlier WC-008 storefront used the owner's original logo palette, a mobile filter sheet, a desktop sidebar and the original project-owned theme. The order desk supports staff permissions, phone COD, supplier verification, confirmation, packing and private notes. The local catalog comparison matched all 9,698 source rows, including 294 variations. The [WC-008 handover](handover/20261204-WC-008-staff-catalog.md) records import exceptions. The shared WC-008 base is `b6a66f5` on `feat/WC-008-staff-orders`. [Private draft PR #6](https://github.com/rudramohammadtomal/StockifyBD/pull/6).

WC-009 is READY_FOR_REVIEW on `feat/WC-009-mock-courier`, based on WC-029 at `acf652d`. Codex self-reviewed and tested the mock courier implementation at `026b062`. The final offline HPOS run passed with five unique queued mock parcels, status-only and history fixtures, and unchanged unpaid COD orders. See the [WC-009 handover](handover/20261204-WC-009-mock-courier.md) and [Steadfast merchant requirements](STEADFAST_API.md).

WC-010 is READY_FOR_REVIEW on `feat/WC-010-staff-bookings`, based on WC-009 at `111470f`. The final staff HTTP and migration run passed at `5acb11f`. Single and bulk submissions preserve each parcel invoice, and an uncertain response only triggers a receipt lookup. See the [staff booking handover](handover/20261204-WC-010-staff-bookings.md) and TEST-20261204-006.

WC-011 is READY_FOR_REVIEW on `feat/WC-011-private-tracking`, based on WC-010 at `3209110`. The private guest and account tracking suite passed with the implementation at `0e0341b`. See the [handover and screenshots](handover/20261204-WC-011-private-tracking.md) and TEST-20261204-007. WC-012 is next for tracking ingestion and polling. Live bookings are disabled, online gateways are deferred, and hosting cache verification and deployment are pending.

At the first WC-020 checkpoint, the staff milestone was in place on the existing storefront branch. The confirmed COD Purchase milestone passed local tests. [Current handover](handover/WC-020-meta-mock.md).
