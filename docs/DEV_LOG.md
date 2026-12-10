# Development session log (append only)

## 2026-12-02 — Initial specification preparation

- Ticket: documentation seed (no implementation ticket claimed).
- Owner direction: WordPress/WooCommerce custom theme/pages, native COD now, future online payments optional, Steadfast native tracking history with official-link fallback, SEO/GEO, Meta CAPI, inode efficiency and no mandatory recurring software spend.
- Work: created Markdown master guide and repository collaboration records; reviewed public technical documentation and noted uncertain account-specific capabilities.
- Code changes / branch / commit: none; actual project not accessed. Files in starter kit only.
- Application tests: none. No live requests, bookings, payments, ads or deployment.
- Blockers: repo/host and merchant contract not inspected; owner policies/config pending.
- Next: WC-001. See initial handover.

## Session entry template

- UTC date/time / agent or contributor:
- Ticket / branch / base/current commit:
- Scope and changed file paths:
- Decisions / cost / security / schema impacts:
- What was actually implemented:
- Test run ID(s) and summary:
- Known bugs, blocked or incomplete work:
- Production or external action (none unless authorized):
- Handover / next task / review status:

Append rather than rewriting previous entries. If concurrent edits conflict, preserve both entries and reconcile status with ticket owner.

WC-001 / Codex / 2026-12-02. Inspected standalone directory and supplied seed. Initialized local main from kit and theme only (2efe59f), then claimed feat/WC-001-local-discovery. Local environment selected. No shared remote or host access.

2026-12-02 UTC / Codex / WC-002. Built independent checksum-pinned fixture installs and transport denial checks on stacked local branch. Replaced password-echoing lab setup, rotated disposable credential, verified corrected fresh/repeat runs, lint and demo storefront. Updated README, architecture, integrations, cost, deployment, changelog, board and handover. Independent review pending. Next WC-003.

WC-003 / Codex / 2026-12-02 UTC. Created confirmed private origin, tracked all ticket branches, selected classic COD and built the project plugin, reversible local page provisioning, isolated MariaDB harness and integration assertions. Implementation 8fa54b6; PR #1 stacked on WC-002. Updated architecture, cost, integrations, ADR, status and handover. No external store provider contacted. Only software download and authorized GitHub operations.

WC-004 / Codex / 2026-12-02. Built a distinct editable home and shop archive, responsive navigation, category/brand browsing and product detail presentation. Seeded only synthetic demo catalog terms and the homepage, with existing media. Recorded desktop and mobile evidence. Scoped branch based on d53a0c4; next WC-005.

WC-005 / Codex / 2026-12-02 UTC. Claimed on 188dca3, built product search and filters in the commerce plugin, linked the theme, seeded only synthetic records, verified English/Bangla results and generated four full-page previews. Review on the WC-004 base. No paid or schema impact.

2026-12-04 / WC-006 / Codex: configured local native shipping zones, added bilingual checkout fields and phone normalization, verified real guest order submissions using only synthetic data, and captured desktop/mobile checkout views. No gateway integration, schema migration, or subscription. See TEST-20261204-001.

2026-12-04 / WC-007 / Codex. Implemented guarded classic COD submission and an unpaid On hold receipt on top of WC-006. A two-worker test exposed a pending order retained after a failed stock reservation. The plugin now cancels the rejected tagged order and records the reason. The owner clarified that most products can be sourced without a quantity. Preserved Woo's optional per-product inventory, changed customer-facing availability labels and added two simultaneous uncounted-product orders to the HPOS suite. Reviewed and saved a synthetic receipt. Implementation 929d3a7, private draft PR #5, TEST-20261204-002.

WC-008 / 2026-12-04 / Codex. Built restricted Order desk, manual COD and fulfillment milestones. Applied supplied artwork and sampled orange/navy colors. Started owner-authorized import on the local demo with an online backup, source-field allowlist, checkpointed writes and deduplicated public image downloads. Source data is excluded from Git. See draft PR #6 and the WC-008 handover.

WC-008 local completion, 2026-12-04. Protected private staff-note attribution and verified the HPOS workflow. Reconciled all 9,698 catalog rows, corrected category and brand assignment skipped by unauthenticated native WP-CLI import, recovered two transient image downloads and verified 20,355 unique local media attachments. Saved the source-photo exception list privately, supplied brand assets and staff screens locally, and checked the demo after bulk writes. Subsequent code, evidence and handover remain local per owner steering. See TEST-20261204-003.

WC-008 / 2026-12-04 / Codex. At the owner’s request, pushed the final verified catalog, order-desk code and handover evidence through commit 9224677 to the private StockifyBD ticket branch. Updated the shared handover and task board with the WC-009 starting branch and claim instructions. Catalog data and credentials remain local.

WC-029 / 2026-12-04 / Codex. Reviewed the completed roadmap tickets and their evidence. Rebuilt the responsive storefront, corrected the taxonomy selector cap and Bangla slug handling, and exercised the new shop with the imported catalog. Combined staff and guest testing exposed WooCommerce's default coming-soon screen on the freshly created MariaDB fixture. Set visitor access explicitly in the loopback harness. See TEST-20261204-004 and ADR-0004.

WC-009 / Codex / 2026-12-04. Branched from WC-029 acf652d and recorded the public contract at 99f3e41, first courier plugin at 1f8558c and restart checkpoint at 44e2a86. Implemented dedicated mock parcel jobs, versioned transactional tables, exact decimal snapshots and separate history/status profiles. A first disposable HPOS run passed eligibility, rollback and concurrent request tests. Woo’s fresh hybrid scheduler failed the group-only CLI selection. Changed the test runner to select the project hook and inspect the group on the actual pending jobs. See TEST-20261204-005 for final results.

WC-009 final self-review. The initial successful mock run exposed an extra scheduler action on the hybrid store. Added a parcel-row lock around the pending lookup and enqueue at 026b062; the explicit final queue count and persisted receipt checks passed in a fresh fixture. Updated the contract evidence, handover and next ticket. No subscription, real delivery or changes to the running storefront.

WC-010 / 2026-12-04 / Codex. Claimed from 111470f. Added staff single/bulk approval and a mock carrier ledger independent of local shipment writes. An atomic durable dispatch claim prevents repeats even if the response is lost. Staff can read the original invoice and unresolved parcels stay under review. Archived v1 installer and synthetic data are used for migration coverage. The first staff HTTP run identified late oversized-selection validation; moved it before WordPress sends headers. See TEST-20261204-006.

WC-010 completion: final staff booking suite passed at 5acb11f. Verified partial bulk outcomes, independent overlapping submissions, v1 data preservation and hard exits both before and after mock acceptance. Final handover records test commands, remaining merchant verification and WC-011 as the next ticket.

WC-011 / 2026-12-04 / Codex. Started from WC-010 at 3209110. Added a private read-only route, expiring guest access, account integration, responsive theme and local access tests. The first fixture run reached the public page and found the test checking a rendered 404 because local site indexing was disabled. Enabled the XML sitemap only in the disposable fixture and required an actual XML URL set in the assertion.

WC-011 verification checkpoint. The archived WC-010 upgrade and two-worker guest exchange passed. The browser run exposed a difference between a programmatic POST and a form on a no-referrer page. The origin check now accepts an opaque Origin only when the browser marks the request same-origin. A fresh browser run is in progress.

WC-011 final review. The standalone tracking and staff regressions exited 0. Saved browser captures at f381b1a, recorded evidence and advanced the queue to WC-012. See TEST-20261204-007.

4 December 2026 · Existing branch integration. Codex audited PRs #1–#12 against their original Git parents, checked the 12 remote feature tips, tested the combined tree and merged the original histories into main at 5b8cfe0. Closed the six pending rollback PRs on the owner's instruction after verifying the remote merge. No new branch, feature, deployment or live courier booking. Future tickets start from main. Full mapping and test evidence are in the integration handover.

WC-012 / Codex. Implemented and self-reviewed c0d20d1 from main c094b75. Separate carrier scans and store observations, retained previous facts on failures, added bounded mock account polling and staff diagnostics. See TEST-20261204-009 and the WC-012 handover.

## 2026-12-04 · WC-015

Implemented seven bilingual editor-owned pages, checkout and footer links, a branded 404 with category/search recovery and four static web-server errors. Fixed unrecognized paths returning the homepage on the local plain-permalink site. Compared the retailers’ policies and recorded where the owner chose different terms. Removed the public Dashicons dependency and optional attribution, sized the hero for its rendered width and enabled local PHP script compilation caching with anonymous warm-up. The current preview process continued serving throughout. Local mobile, desktop, HTTP and disposable HPOS evidence is in TEST-20261204-010.

## 2026-12-06 · WC-030

Reviewed the existing Woo templates and measured the AirPods demo product before changing the theme. Kept Woo's price, rating, stock, quantity, notices and variation rendering. Changed their placement, simplified the checkout header and reused the existing bilingual policy links. Verified optional zoom on touch and hover and inspected desktop, mobile and checkout screenshots. The storefront launcher's first start briefly timed out before serving the baseline. The local demo then completed the checks. No vendor, database schema or order handling changes.

## 2026-12-06 · WC-014

The owner selected COD reconciliation and a full-catalog launch. Added a finance-only screen linked from the Order desk, exact BDT calculations and separate statement and payout evidence. Captured booked quantities and bound supply confirmation to the sourced items. Mock tracking can now distinguish delivery refused from returned. See TEST-20261206-002 and the WC-014 handover.

## 2026-12-06 · WC-031

Added WooCommerce display filters for full, short and variation descriptions. They recognize literal tag entities, including double-encoded and numeric forms. WordPress sanitizes converted tags and attributes. Product records and the catalog import were left intact. Confirmed the formatting on the imported KZ AZ09 Pro ear hooks page.

## 2026-12-06 · WC-012/014/015/030/031 integration

Fetched the private remote and reviewed ancestry, the combined changes and the local regression results. Main at c094b75 could fast-forward to 9ff9d8b, which contains c541018. No open pull requests required resolution. Recorded TEST-20261206-004 and advanced the five pending tickets to DONE.

## 2026-12-06 · WC-016

Worked from integrated main 8be717c on feat/WC-016-search-discovery. Verified installed providers and captured the missing archive canonical and social metadata on the local catalog. Added the discovery implementation at 3c72cf2. Follow-up a92be80 avoids retaining arbitrary 404 keys in a persistent WordPress option cache and gives the isolated SEO test its own loopback port. A privacy check found the original Woo block cart and checkout alongside the assigned classic pages. Covered both in the page rules and sitemap. Added an editorial workflow and a bounded optional WP-Cron check. See TEST-20261206-005 and the dated handover.

## WC-032 · 6 December 2026

Documented the seven owner requests and implemented live search, native cart counts and device preference, per-history-entry scroll position, account controls, configurable Browse links, readable local URLs and audit-driven search previews. Working base 9777912; no production change.

WC-032 mobile screenshot review exposed Woo sale-price screen-reader copy in a suggestion row. Suggestions now use the actual current display price, with a From label for variable products. The full-results link stays visible during list scrolling.

WC-032 final review, 7 December 2026. Recorded final test results and local review screenshots. WC-032 is ready for review. No production deployment or remote branch update.

## WC-017 · 7 December 2026

Used the current WC-032 branch from 4f600bf to preserve pending integration. Measured the catalog and added media controls to commerce plugin 0.9.0. The offline worker test reproduced a Windows PermissionError during concurrent publication to the same digest. Fixed the downloader and verified six repeated races. No live import, catalog regeneration or external cleanup.

## WC-018 · Private service cases and order finance

Built item claims and staff review inside the existing commerce plugin. Used Woo order and refund APIs, synchronized claim writes and erasure, and reused the WC-014 ledger for finance. Tested ownership, staff access and the confirmed return policy in disposable stores. See [WC-018 handover](handover/WC-018-returns-and-finance.md).

## WC-019 · Optional campaign measurement

Continued from db8bb25 on the existing local storefront branch. Added a separate marketing plugin and reused the cookie policy page and the classic COD checkout. The mock has an explicit enable switch, a registered campaign allowlist, bounded retention and a revocable event queue. Tested customer choices, restore and worker recovery with synthetic orders. [WC-019 handover](handover/WC-019-consent-and-attribution.md).

WC-020 started from adb53a8. Recorded the confirmed COD Purchase milestone before implementation. The first staff confirmation is the business occurrence. No payment or courier change.

WC-020 completed the local Meta mock. Reused the existing queue, added pre-order occurrences and checked the browser events against the server envelopes. The corrected browser harness observes events before the product page executes. Local integration review is pending.

WC-021 reused the store’s sourcing and Meta catalog ID rules, implemented an atomic local feed, verified real variation landing URLs and added an editable WordPress campaign template. The owner confirmed that unmarked products are new. [WC-021 handover](handover/WC-021-catalog-feed.md).

WC-022: Found missing private cache controls on anonymous cart and checkout. Implemented request and Woo route policies, preserved stronger private headers, and tested two guest carts and an actual catalog edit. [Handover](handover/WC-022-cache-and-performance.md).

WC-023 · Recovered a synthetic WooCommerce store into an independent database and clean WordPress tree. Both packed orders, the pending mock shipment and the existing receipt survived. [Runbook and limits](handover/WC-023-offline-recovery.md).

WC-024 · Reused the existing full catalog verifier, compared the pre-import snapshot with the current demo and generated a Woo URL map. The catalog was read only. [Handover](handover/WC-024-local-catalog-migration.md).

WC-025 · Built and verified a scoped, reproducible local release archive. No deployment or provider traffic. [Launch status](handover/WC-025-release-readiness.md).

Roadmap checkpoint after WC-025: WC-013 awaits dated merchant documentation and sanitized responses for the account. The public SDK inventory and existing mock cannot establish actual receipt lookup or webhook guarantees. A separate staging target and launch authorization are also outstanding. No account password or secret is needed to review a redacted contract.

WC-015 · Applied the two-day availability callback to English and Bangla pages and verified four existing local previews. [Policy handover](handover/WC-015-availability-callback.md).

WC-021 · Found one imported variation opening the parent group without a selection. The feed and mock storefront now share Woo variation resolution. The complete store catalog is preserved. [Evidence](handover/WC-021-catalog-feed.md).

WC-023 · Verified an independent local restore of all 20,355 product photos using the private import manifest. No uploads or archives entered Git. [Measured result](handover/WC-023-offline-recovery.md).

WC-022/WC-025 · Ran checkout, feed and cache checks from the verified ZIP and tested the optional Nginx server snippet at loopback. The owner confirmed no staging site exists yet.

WC-024/WC-023 · Rehearsed resumable full-catalog import and point-in-time recovery on two disposable MariaDB databases. WC-033 · Replaced the six-product homepage section with the native Woo rotating selection and progressive product cards. [Homepage handover](handover/WC-033-home-collection.md).

WC-016 · Wrote and applied native Woo introductions for 218 brand terms and five category terms. Preserved separate imported archives, including three pairs sharing display names. [Editorial handover](handover/WC-016-collection-descriptions.md).

WC-013 · Reviewed the two owner-provided guides and added an offline request/response checker. No runtime adapter, callback registration, account access or live booking was enabled.

WC-024 · Applied the owner-approved retailer rename and verified every changed listing. Six-month service warranties stay in the imported product copy. [Handover](handover/WC-024-retailer-name.md).

WC-023 · Added an encrypted handoff to the existing disposable HPOS restore. The ordinary and encrypted paths both passed on the pushed storefront package. Live bookings stayed disabled.

WC-024 · Added a disposable-fixture entry point for the real retailer-name updater and exercised rollback after a merchant edit. [Resume instructions](handover/WC-024-retailer-name.md).

WC-023 · Completed encrypted drills for the imported database and independently for the complete catalog photo archive. Kept every backup, photo and test key outside Git. The private staging and independently stored backup exercise remains open.

WC-025 · Verified the private GitHub recovery handover and rebuilt the exact pushed candidate. [Local release evidence](handover/WC-025-release-readiness.md).

WC-021 · Added the private feed correction report to local WP-CLI. Feed and review use the same eligibility decisions. See TEST-WC021-004.

WC-021 · Added merchant-verifiable brand hints to the private correction report. The browser showed 165 product and six variation hints. The comparison reads existing Woo brands only.

WC-019/WC-021 · Added a capability-checked campaign order dashboard and a disposable end-to-end test. [Implementation and test command](handover/WC-021-campaign-order-dashboard.md).

WC-020/WC-021 · Tightened matching for variation links. A URL must have one priced, published match before the feed or mock product view identifies a single product. Cart and order events continue to use the item actually selected in WooCommerce.

WC-021 · Corrected the local browser harness to use the native WordPress form destination. The release package passed the full combined suite. No storefront, schema or catalog changes were needed for this fix.

2026-12-09 · WC-021/WC-023 · Pushed the ten commits from 10d887c through b2c285c to the private feature branch. Verified its tip and both WC-021 handover blobs against GitHub. Saved the campaign permission recovery fixture in 98102c7 and started an encrypted offline restore of the pushed package.

WC-023 · TEST-WC023-008 passed. Added the post-backup staff-access check to the recovery handover. Local test and documentation changes only. The deployed store, staff settings and production data were outside this drill.

2026-12-09 · WC-023/WC-022 · Pushed 98102c7 and fe33649, then verified the private feature branch and recovery handover against GitHub. Added a local Nginx test for the populated campaign report on the same URL across three visitor identities. Uses the existing offline HPOS store and mock transports.

WC-022 · TEST-WC022-003 passed after correcting the test variable. Verified the populated report, support denial, guest redirect and return visit through Nginx. Only the local test harness and tracking files changed. No deployment, schema change or new dependency.

2026-12-09 · WC-022/WC-033 · Pushed commit 100bd2f to the confirmed private branch and verified the WC-022 cache handover against GitHub. Added a disposable HTTP test for deferred homepage cards changing between page load and scroll. The first run preserved the order of all ten remaining cards and returned an empty group after all twelve were withdrawn.

WC-033 · Verified the sourced product through the native Woo AJAX Add to cart action and the guest Store API cart at BDT 715. TEST-WC033-003 passed against the pushed release. The follow-up changes only test fixtures, the local test runner and project records.

2026-12-10 · WC-032 · Finished the variation SKU correction on the shopping branch, reproduced the old prefix miss, corrected hidden-parent filtering and tested both HTTP search paths and browser widths. No schema migration or external service required.

2026-12-10 · WC-025 · Reviewed all private GitHub branches, verified the six closed rollback PRs and opened integration PR #13. Ran the packaged search, staff bookings and COD contention suite. Reorganized the README and preserved the earlier technical setup in docs/LOCAL_DEVELOPMENT.md.

WC-025 · GitHub merged PR #13 at 0590142. Verified the tree against the reviewed head, fast-forwarded the local main checkout and closed WC-032/WC-033 on the task board.


WC-034 · 10 December 2026. Codex used the ECC SEO and accessibility checklists, a catalog-wide read-only query, rendered product markup, keyboard interactions and axe checks to assess launch readiness on main 374dc19. The public domain still served the hosting parking page over HTTP. The 1MORE ComfoBuds Mini product is assigned to Noise in both the local catalog and rendered markup. [Findings, scope and suggested order of work](handover/20261210-WC-034-search-accessibility-audit.md). Audit documentation only on the local branch.

## 10 December 2026 · WC-035 catalog discovery
Codex worked from audit checkpoint `ce68f82` in the local StockifyBD preview. Reviewed source IDs, current assignments and product details, saved a SQLite backup, and applied the [reviewed catalog changes](../scripts/local-catalog-corrections.csv). Added four verified same-model photos using existing media, clarified the three power-bank archives, and updated the theme and archive checks. The handover records the run, remaining evidence gaps and rollback scope. [WC-035 handover](handover/20261210-WC-035-catalog-discovery.md).

## 10 December 2026 · WC-035 model evidence follow-up
Published checkpoint 2d1138c to the existing private GitHub project. Inspected the 36 source listings, available images and model records. Saved six confirmed assignments and a manual checklist for the remaining 30. Reused the QCY attachment and prepared two supplier-store images for local review. See [evidence, recovery and manual list](handover/20261210-WC-035-exact-models.md). Local production-safety controls remained in effect.

## 10 December 2026 · Project and branch review

Reviewed the task board, branch ancestry, release evidence and owner decisions before starting another feature. The owner closed all 30 remaining brand questions as intentionally unbranded. Recorded the decisions by export ID, without changing the WooCommerce catalog. The [project review](handover/20261210-stockifybd-project-review.md) identifies implemented features, open acceptance work, hosting and merchant evidence, and deferred options.

WC-034 and WC-035 merged in [PR #14](https://github.com/rudramohammadtomal/StockifyBD/pull/14) at `f86cf6a`. Verified the merge tree and fast-forwarded the local main checkout. All six older local tracking branches also fast-forwarded to their existing private GitHub tips. TEST-WC035-003 records the final checks.

WC-036 · Wrote original guides in product-count order, checked ambiguous category names against local product titles and applied them locally. [Handover](handover/20261210-WC-036-category-guides.md).

WC-036 coverage passed again for 225 categories. Merged PR #15 at 2bd2a0e and verified tree equality with e35c582. Started WC-037 on the merged base. Reviewed six original photos and saved descriptions on the local Woo attachments. [WC-037 handover](handover/20261210-WC-037-product-image-descriptions.md).

WC-037 passed its desktop and mobile regression and merged via PR #16. Inspected ten original watch photos and extended the browser test to match served image bytes. [WC-038 handover](handover/20261210-WC-038-smartwatch-photos.md).

Merged tested WC-038 through PR #17 and verified the tree. Visually reviewed and applied ten new primary-photo descriptions on the guarded local preview. [WC-039 handover](handover/20261210-WC-039-smartwatch-photos.md).

Merged the reviewed WC-039 commit via PR #18 and verified tree equality. Inspected ten original Amazfit, Apple and Awei smartwatch photos and applied their descriptions locally. [WC-040 handover](handover/20261210-WC-040-smartwatch-photos.md).

## 2026-12-10 | WC-041 smartwatch photo descriptions

Reviewed and merged WC-040 via PR #19 at 3f81fa7. Implemented WC-041 at 23d6530. Visually matched 1,429 originals, including 61 photos on watch listings outside the two watch categories. Applied 1,394 descriptions locally and preserved 35 existing descriptions. [Reproduction and recovery](handover/20261210-WC-041-smartwatch-gallery.md).

## 2026-12-10 | WC-042 power bank photos

Reviewed and merged WC-041. Selected Power Banks by missing featured descriptions and visually matched all 1,460 original photos. The guarded import added 1,458 alternative descriptions and retained two. [WC-042 handover](handover/20261210-WC-042-power-bank-photos.md).

## 2026-12-10 | WC-043 Stockify Manager

Added a local SEO console using the existing discovery rules, kept the order desk URL and privileges, and included the SEO plugin in the offline bundle. Researched Bangladesh ecommerce and discovery by Google, Gemini, OpenAI, Bing, Yahoo and Apple. [WC-043 handover](handover/20261210-WC-043-stockify-manager.md).

## 2026-12-10 | WC-044 Router gallery descriptions

Integrated WC-042 and WC-043 into main after local review. Starting from 093f615, visually reviewed 1,035 original photos for all 458 Router products missing featured descriptions and applied their text locally. [WC-044 handover](handover/20261210-WC-044-router-photos.md).
