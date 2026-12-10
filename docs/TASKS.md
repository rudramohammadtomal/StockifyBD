# Shared task board

Status values: TODO, IN_PROGRESS, BLOCKED, READY_FOR_REVIEW, DONE, DEFERRED. Priority P0 launch critical, P1 enhancement, P2 later. Dependencies are ticket IDs; an optional/deferred ticket must not block core COD. All implementation tasks below are initially TODO unless explicitly deferred. Current ownership is recorded below. Update one row per ticket with owner/branch; detailed evidence in linked logs or handover. Add new ticket IDs without renumbering existing work.

| ID | Phase / priority | Task | Depends on | Status | Owner / branch |
| --- | --- | --- | --- | --- | --- |
| WC-001 | 0/P0 | Inspect repo/host/runtime, decide local setup | — | DONE | Codex / feat/WC-001-local-discovery |
| WC-002 | 0/P0 | Reproducible local WP/Woo + mock-safe baseline | WC-001 | DONE | Codex / feat/WC-002-offline-baseline |
| WC-003 | 0/P0 | Custom theme/plugin scaffolding + naming and HPOS decision | WC-002 | DONE | Codex / feat/WC-003-commerce |
| WC-004 | 1/P0 | Editable homepage, navigation, archives, product templates | WC-003 | DONE | Codex / feat/WC-004-storefront |
| WC-005 | 1/P0 | Catalog data, SKU/brand search and filters | WC-003 | DONE | Codex / feat/WC-005-catalog-search |
| WC-006 | 1/P0 | Bangladesh address, delivery rates and native COD checkout | WC-003 | DONE | Codex / feat/WC-006-bd-checkout |
| WC-007 | 1/P0 | Checkout stock concurrency, duplicate prevention, order confirmation | WC-006 | DONE | Codex / feat/WC-007-checkout-retries |
| WC-008 | 1/P0 | Admin roles, order view, manual orders, operations | WC-007 | DONE | Codex / feat/WC-008-staff-orders |
| WC-009 | 2/P0 | Courier contract inventory, mock adapter, durable schema/jobs | WC-007 | DONE | Codex / feat/WC-009-mock-courier |
| WC-010 | 2/P0 | Single/bulk booking + ambiguous result recovery | WC-009 | DONE | Codex / feat/WC-010-staff-bookings |
| WC-011 | 2/P0 | Native tracking page and secure guest/account access | WC-009 | DONE | Codex / feat/WC-011-private-tracking |
| WC-012 | 2/P0 | Full-history/status-only ingestion, polling and dedup | WC-009, WC-011 | DONE | Codex / feat/WC-012-mock-tracking-sync |
| WC-013 | 2/P0 | Verified Steadfast adapter and webhook support | WC-010, WC-012, owner contract | BLOCKED | Dated REST guide checked locally; redacted account responses and actual webhook settings pending · TEST-WC013-001 |
| WC-014 | 2/P0 | Partial/return/COD payout reconciliation and admin diagnostics | WC-010, WC-012 | DONE | Codex / feat/WC-015-store-pages · TEST-20261206-002 |
| WC-015 | 3/P0 | Custom page provisioning, policy/FAQ/support and error templates | WC-003 | DONE | Codex / feat/WC-015-store-pages · TEST-20261204-010 |
| WC-016 | 3/P0 | SEO, GEO, schema, sitemap, canonical and redirects | WC-004, WC-015 | READY_FOR_REVIEW | Codex / feat/WC-016-search-discovery · TEST-20261206-005 |
| WC-017 | 3/P0 | Inode/media budgets, dedup, image sizes, dry-run audit | WC-003 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience |
| WC-018 | 3/P0 | Warranty/returns and operational finance views | WC-008, WC-014 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience |
| WC-019 | 4/P0 | Consent, attribution and event outbox | WC-007 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience |
| WC-020 | 4/P0 | Meta Pixel+CAPI (mock-first, optional live activation) | WC-019 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience |
| WC-021 | 4/P1 | Catalog feed, GA4 optional, campaign landing pages | WC-016, WC-019 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience |
| WC-022 | 5/P0 | Security, private cache exclusions and performance | WC-011, WC-016, WC-017, WC-020 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience · TEST-WC022-001/002/003 |
| WC-023 | 5/P0 | Backup/restore, cron, release/rollback rehearsal | WC-013, WC-022 | BLOCKED | Local encrypted catalog and photo restores passed · hosting and merchant evidence pending · TEST-WC023-006/007 |
| WC-024 | 5/P0 | Authorized migration dry run, if required | WC-017, WC-023 | READY_FOR_REVIEW | Codex / feat/WC-032-shopping-experience · TEST-WC024-001 |
| WC-025 | 5/P0 | Staging acceptance, owner approvals and launch plan | WC-014, WC-015, WC-018, WC-023 | BLOCKED | Local package verified · staging and owner signoff pending · TEST-WC025-001 |
| WC-026 | 6/P2 | Future online gateway (no current build) | Owner approval | DEFERRED | — |
| WC-027 | 6/P1 | Wishlist/compare, bundles, back-in-stock, advanced offers | Core launch | DEFERRED | — |
| WC-028 | 6/P2 | Multi-store/shared inventory, POS or ERP integration | Owner architecture | DEFERRED | — |
| WC-029 | 1/P0 | Owner-requested storefront redesign and self-review | WC-008 | DONE | Codex / feat/WC-029-mobile-shop |
| WC-030 | 1/P1 | Mobile product information, navigation and guest checkout usability | WC-015 | DONE | Codex / feat/WC-015-store-pages · TEST-20261206-001 |
| WC-031 | 1/P1 | Render pasted product formatting on storefront | WC-004 | DONE | Codex / feat/WC-015-store-pages |
| WC-032 | 3/P0 | Shopping experience, named routes and catalog discovery audit | WC-016 | DONE | Codex / main via PR #13 · TEST-WC032-004 |
| WC-033 | 3/P0 | Rotating homepage catalog with Bangladesh search-interest selections | WC-004, WC-005, WC-032 | DONE | Codex / main via PR #13 · TEST-WC033-001/002/003 |
| WC-034 | 3/P1 | Storefront SEO, GEO, AEO and accessibility audit | WC-016, WC-032 | DONE | Codex / main via PR #14 · TEST-WC034-001 · [Report](handover/20261210-WC-034-search-accessibility-audit.md) |
| WC-035 | 3/P0 | Correct catalog discovery data and archive accessibility | WC-034 | DONE | Codex / main via PR #14 · TEST-WC035-001/002/003 · [Handover](handover/20261210-WC-035-catalog-discovery.md) |
| WC-036 | 3/P1 | Bilingual guides for remaining active categories | WC-035 | DONE | Codex / main via PR #15 · TEST-WC036-001 |
| WC-037 | 3/P1 | Verified product photo descriptions, first priority batch | WC-036 | DONE | Codex / main via PR #16 |
| WC-038 | 3/P1 | Next smartwatch primary photos | WC-037 | DONE | Codex / main via PR #17 |
| WC-039 | 3/P1 | Next ten smartwatch primary photos | WC-038 | DONE | Codex / main via PR #18 |
| WC-040 | 3/P1 | Ten smartwatch primary photos | WC-039 | DONE | Codex / main via PR #19 |
| WC-041 | 3/P1 | Complete both smartwatch collections, primary and gallery alt text | WC-040 | DONE | Codex / main via PR #20 |
| WC-042 | 3/P1 | Power Banks product photo descriptions | WC-041 | DONE | Codex / main via PR #21 |
| WC-043 | 3/P1 | Stockify Manager and SEO plugin | WC-041 | DONE | Codex / main via PR #22 |
| WC-044 | 3/P1 | Review Router product photos and verify product pages | WC-043 | DONE | Codex / main via PR #23 |
| WC-045 | 3/P1 | Verify Earbuds product photo descriptions | WC-044 | IN_PROGRESS | Codex / codex/WC-045-earbuds-photos |

The [10 December project review](handover/20261210-stockifybd-project-review.md) distinguishes integrated features from open acceptance work and explains which decisions need the owner.

## Acceptance details

- **WC-001:** Actual paths, Git status, branch/base commit, PHP/DB/WP/Woo capabilities, version decision, host/disk/inode evidence or clearly missing access; no live changes. Populate README commands/environment, architecture and cost register.
- **WC-002:** Reproducible local setup (synthetic data, mock mode, no external side effects); baseline smoke and lint commands; ignore rules validated; no secrets. Record test evidence.
- **WC-003:** Original theme and project-owned plugin boundaries; selected checkout mode; HPOS-safe CRUD; no vendor/core edits; basic template/plugin activation tested.
- **WC-004:** Accessible responsive header/footer, homepage blocks, products/category/brand archive and detail page; genuine price/stock; no layout break on mobile.
- **WC-005:** Exact SKU/model search, language normalization, paginated results, safe filters, canonical URL strategy and authorized synthetic catalog fixture.
- **WC-006:** Guest COD works without online gateway, optional email, valid Bangla/English number/address input, configurable delivery zones, server totals and no unsupported rate claims.
- **WC-007:** Parallel last-stock, repeated checkout, cancel/restock, variation and COD lifecycle tests; no duplicate stock change or paid/settled confusion.
- **WC-008:** Staff-specific capabilities, order confirmation/packing, manual order, filtered lists and notes; test unauthorized access and audit.
- **WC-009:** Capability interface, mock fixtures (full and status-only), verified/nonverified contract ledger, versioned tables/unique intent, scheduler setup and fail-closed mode.
- **WC-010:** Durable invoice, repeated/concurrent single and bulk booking, timeout/crash recovery, ambiguous outcome does not rebook; no live actions.
- **WC-011:** `/track-order/` native UI on merchant domain; ownership/guest verification; no PII or public cache; accessible timeline, masked data and official fallback.
- **WC-012:** Source-tagged events, no invented locations, stale display, unknown state, terminal monotonicity, dedup, bounded refresh and rate/backoff tests.
- **WC-013:** Merchant contract supplied and read-only verification authorized; actual capability/shape validated, webhook auth if available, no unsupported event assumptions, production booking still separately approved. If missing docs, mark BLOCKED and retain mocks.
- **WC-014:** Partial delivery and return reconciled; expected vs collected vs settled amounts, payout matching, audited corrections; no automatic duplicate restock or completion.
- **WC-015:** Idempotent page setup, preservation of owner edits, real 404/403/429/500/503, policy drafts clearly unapproved, no indexing of private/staging pages.
- **WC-016:** One canonical/schema provider, valid markup matching content, sitemap and redirects, original GEO content guidance, no fake citations or paid dependency.
- **WC-017:** Measured inode baseline and projected counts, attachment reuse, bounded sizes/cache, safe dry-run audit, no destructive cleanup; product media regression test.
- **WC-018:** Privacy-safe returns/warranty and finance views with approved rules and per-role access.
- **WC-019:** Consent handling, privacy safe attribution, durable outbox, no private-page marketing scripts or secrets, mock tests.
- **WC-020:** Correct event IDs, purchase milestone, no repeats, catalog ID parity, retry/dedup and privacy tests; live sending disabled until owner approval.
- **WC-021:** Feed validates, one bounded output, campaigns editable, analytics feature off by default, no required cost.
- **WC-022:** Test threats, private data caching, dependency compatibility and measured performance; no critical unresolved security regressions.
- **WC-023:** Real isolated restore drill, documented rollback and cron health; no replay of live side effects.
- **WC-024:** If applicable, authorized dry run on isolated copy, SKU/URL/media mapping and before/after counts; if not applicable, owner records not needed.
- **WC-025:** All launch-critical acceptance evidence, approved policies/config/costs, known issues, release signoff; separate authorization before any production deployment or live transactions.

## Claim / transfer template

Append or update a compact record here or link a handover (never include PII/secrets):

- Ticket: WC-___
- Claimed by / UTC time:
- Branch / base commit:
- Scope / files owned:
- Dependencies / collaborators:
- Status:
- Acceptance evidence / TEST_LOG run:
- Commit/PR or not committed:
- Blocker / next step / transfer approval:

WC-001 local claim. Codex, 2026-12-02T09:39:46.4590120Z, base 2efe59f. Discovery, README, architecture and logs. No shared remote.

WC-002 local claim. Codex 2026-12-02T09:40:21.3373191Z, stacked on WC-001 04d118b. Isolated setup, safety guard, smoke tests and evidence.

WC-003 claimed by Codex at 2026-12-02T09:46:48.0128602Z, base eb618b4. Scope: plugin, lab, checkout selection and handover.

WC-003 evidence: TEST-20261202-004; docs/handover/20261202-WC-003-commerce.md; private PR #1 against WC-002.

WC-004 claim: Codex, 2026-12-02T09:57:06.7829645Z, base d53a0c4. Theme, local page provisioning, visual evidence and tracking.

WC-004 evidence: TEST-20261202-005 and docs/handover/20261202-WC-004-storefront.md.

WC-005 claimed by Codex at 2026-12-02T10:05:47.2238569Z, base 3f3a6a9. Search, catalog controls, local fixtures and QA.

WC-005 evidence: TEST-20261202-006 and docs/handover/20261202-WC-005-catalog-search.md.

WC-006 claimed by Codex 2026-12-04T10:45:43.6330327Z, base 2564b47, local checkout and shipping.

WC-006: TEST-20261204-001 and docs/handover/20261204-WC-006-bd-checkout.md.

WC-007 claimed by Codex 2026-12-04T10:56:23.8895116Z, base e710ee6. Concurrent COD, stock lifecycle and confirmation.

WC-007 evidence: TEST-20261204-002, implementation 929d3a7, [handover](handover/20261204-WC-007-cod-stock.md) and [private draft PR #5](https://github.com/rudramohammadtomal/StockifyBD/pull/5).

WC-008 claimed by Codex 2026-12-04T11:12:02.5327815Z, base 50973e9. Staff order operations and owner-authorized local catalog import.

WC-008 evidence: TEST-20261204-003 and docs/handover/20261204-WC-008-staff-catalog.md. Verified commit `9224677` and the handover are shared on `origin/feat/WC-008-staff-orders` in [draft PR #6](https://github.com/rudramohammadtomal/StockifyBD/pull/6). WC-009 is available for the next teammate to claim.

WC-029 claimed by Codex at 2026-12-04T13:15:50.4015354Z, base b6a66f5. Self-review and mobile storefront redesign, category and catalog filters.

WC-029 review evidence for WC-001 through WC-008 and the responsive shop is in TEST-20261204-004 and docs/handover/20261204-WC-029-mobile-storefront.md. The owner assigned review to Codex. Branch integration remains pending.

WC-009 claimed by Codex at 2026-12-04T13:48:25.3793627Z from WC-029 acf652d. Public contract inventory, local courier fixtures, versioned shipment storage and scheduler. Live transport deferred.

WC-009 self-review: final tested implementation 026b062 on feat/WC-009-mock-courier, TEST-20261204-005, [handover](handover/20261204-WC-009-mock-courier.md). WC-010 starts from this ticket branch. Integration into the release branch is pending.

WC-010 claimed by Codex at 2026-12-04T14:05:19.5640425Z from WC-009 111470f. Staff single/bulk bookings, duplicate and ambiguous mock outcomes; live off.

WC-010 evidence: TEST-20261204-006, functional and test commits d8e1d08 and 5acb11f, [handover](handover/20261204-WC-010-staff-bookings.md). Local self-review complete; branch integration and staging pending.

WC-011 claimed by Codex at 2026-12-04T14:18:20.4038744Z from WC-010 3209110. Private native tracking, guest and account verification and responsive evidence.

WC-011 evidence is recorded in TEST-20261204-007 and the [tracking handover](handover/20261204-WC-011-private-tracking.md). Codex reviewed the access paths and both responsive previews. Integration and staging are pending.

Integration checkpoint, 4 December 2026. WC-001 through WC-011 and WC-029 are DONE on main after local combined testing, merge 5b8cfe0 and the [branch audit](handover/20261204-existing-branch-integration.md). Earlier branch status notes below the table are historical. Start WC-012 from main.

WC-012 claimed by Codex at 2026-12-04T15:33:30.7650572Z from main c094b75 on feat/WC-012-mock-tracking-sync. Mock ingestion, bounded polling, status observations and replay checks.
WC-015 claimed by Codex at 2026-12-04T15:48:05.9270943Z on feat/WC-015-store-pages from WC-012 c541018. Owner-requested policy pages, true 404, orange and white styling and measured first-visit improvements.

WC-030 claimed by Codex at 2026-12-06T10:10:41+00:00 from e128f76 on the existing storefront review branch. Keep the tested base and avoid adding another branch before integration.

WC-014 claimed by Codex at 2026-12-06T10:44:10+00:00 on the existing WC-015 branch, base c03671c. Owner selected COD reconciliation, delivered and refused mock orders, the full launch catalog and staff verification of sourced items before dispatch.

WC-031 claimed by Codex at 2026-12-06T11:01:28+00:00 on the existing storefront branch from 9ca013e. Render pasted HTML from product descriptions without changing stored catalog content.

WC-016 claimed by Codex at 2026-12-06T12:47:42.741119+00:00 from main 8be717c on feat/WC-016-search-discovery. Scope covers search metadata, Woo structured data, sitemap exclusions, redirects, diagnostics and merchant guidance.

WC-032 claimed 2026-12-06T13:09:04.067333+00:00 by Codex on feat/WC-032-shopping-experience from WC-016 at 9777912. Deliver six live product suggestions plus all results, session-scoped cart and quantity badge, per-history-entry scroll restoration, responsive account actions, catalog SEO/GEO audit, an editable Browse menu with Shop by default, and readable storefront URLs. Verify performance and show real local screens.

WC-017 claimed by Codex at 2026-12-06T18:33:20.833942+00:00 from 4f600bf on the current storefront branch. Kept the existing branch while integration is pending. Scope covers file inventory, upload budgets, attachment reuse and media display regression.

WC-018 claimed by Codex at 2026-12-06T18:40:28.157928+00:00 from 0152fd4 on the existing storefront branch. Scope: private item-level claims, staff inspection and outcomes, role-separated operational finance views, and offline HPOS verification.

WC-018 verified locally from base 0152fd4. See [WC-018 handover](handover/WC-018-returns-and-finance.md) and TEST-20261207-002. Local integration review pending.

WC-019 claimed 2026-12-06T18:53:42.991949+00:00 on the existing storefront branch from db8bb25. Scope covers local opt-in and revocation, first/last campaign attribution, a durable mock event queue, HPOS tests and handover.

WC-019 local verification recorded in TEST-20261207-003 and the [WC-019 handover](handover/WC-019-consent-and-attribution.md). The mock is off by default. WC-020 remains open.

WC-020 claimed 2026-12-06T19:06:43.282270+00:00 from adb53a8 on the existing storefront branch. Owner approved staff confirmation of sourcing/availability as the single COD Purchase milestone. Local mock only.

WC-020 local mock acceptance passed. See [browser, server and COD evidence](handover/WC-020-meta-mock.md), TEST-WC020-002. Production activation is separate.

WC-021 feed scope claimed 2026-12-07T08:05:24.860686+00:00 from f06ca83 on the existing storefront branch. Local feed generation, variation/event ID parity, source-after-order availability, atomic output and validation. Live integrations disabled.

WC-021 passed the full local catalog audit and the disposable -Feed suite. See [WC-021 handover](handover/WC-021-catalog-feed.md).

WC-025 follow-up claim by Codex on feat/WC-032-shopping-experience from 8515318 at 2026-12-07 12:52 UTC. Install the verified review bundle in the isolated HPOS fixture and test through normal shop and checkout entry points. Host acceptance remains open.

WC-015 follow-up claim by Codex on feat/WC-032-shopping-experience from 8515318 at 2026-12-07 12:54 UTC. Apply the owner’s two-day callback decision to bilingual policy defaults and verify the local preview while preserving native page edits.

WC-023 local follow-up claim by Codex on feat/WC-032-shopping-experience from 8515318 at 2026-12-07 12:56 UTC. Restore and verify the full private catalog image manifest in a separate empty directory. Host and off-site recovery remain pending.

WC-021 follow-up by Codex on feat/WC-032-shopping-experience from 5486072 at 2026-12-07 12:59 UTC. Correct one observed catalog link that opens group 487 for variation 9515. Verify the full feed against the same variation matching rules as the live page renderer, using local data and mock events only.

WC-022 local follow-up by Codex on feat/WC-032-shopping-experience at 2026-12-07 13:04 UTC. Verify private Woo routes and immutable content-addressed public photos through a loopback Nginx proxy. No staging host exists yet.

WC-024 local follow-up by Codex on feat/WC-032-shopping-experience from 89461ae at 2026-12-07 13:07 UTC. Rehearse the prepared product-only Woo CSV import, pause/resume and restore on an isolated MariaDB store with HPOS. The demo is read-only for this exercise.

WC-016 editorial follow-up claimed by Codex on feat/WC-032-shopping-experience from 4992c35 at 2026-12-07 14:34 UTC. Prepare and test a small group of editable bilingual category guides on the local preview.

WC-025 local acceptance follow-up claimed by Codex on feat/WC-032-shopping-experience from 4992c35. Exercise private tracking, stock concurrency and mock courier polling from the saved runtime package in independent disposable fixtures.

WC-016 brand archive follow-up claimed by Codex at 2026-12-07 14:36:46Z from 4992c35 on feat/WC-032-shopping-experience. Add descriptions to every local Woo brand, preserving existing merchant copy and checking desktop/mobile and completeness.

WC-016 editorial acceptance · 218/218 brand archives and five category guides verified on the local preview. READY_FOR_REVIEW on the storefront branch. [Handover](handover/WC-016-collection-descriptions.md).

WC-016 product reference follow-up claimed by Codex on feat/WC-032-shopping-experience. Verify three exact model references from manufacturers and apply them through the existing local product source field.

WC-024 catalog copy follow-up from ca80733. Owner confirmed the imported service warranty and requested replacing the previous retailer name with StockifyBD. Audit all imported listing fields, preserve exact warranty text, retain private preimages and verify the full result.

WC-013 offline contract follow-up claimed on feat/WC-032-shopping-experience. Compare both dated owner-supplied guides, distinguish documented REST shapes from community callback examples, and verify sample handling without contacting Steadfast.

WC-024 retailer rename · READY_FOR_REVIEW. All 6,776 affected listings verified against the saved preimages. TEST-WC024-003.

WC-023 follow-up claimed by Codex on feat/WC-032-shopping-experience from fdd8291 at 2026-12-07 15:06:36Z. Rehearse encrypted backup and authenticated restore of disposable HPOS data. Check wrong-key and damaged inputs before restoring, with all integrations offline.

WC-023/WC-024 rollback follow-up claimed by Codex on feat/WC-032-shopping-experience at 2026-12-07 15:17:33Z from 61faa77. Exercise the actual copy updater on synthetic listings in a disposable database, including a later merchant edit, preservation of the original backup and safe retry.

WC-024 copy rollback verified on 53 synthetic products in the offline lab. TEST-WC024-004 covers a damaged ledger, partial-batch rollback and retry. [Handover](handover/WC-024-retailer-name.md).

WC-023 catalog-scale follow-up by Codex, feat/WC-032-shopping-experience from 61faa77. Run the encrypted recovery of the complete imported product database and the separate catalog photo archive on this computer. The photo drill reads the existing local manifest and owns a fresh working directory.

WC-025 package verification claimed by Codex at 2026-12-07 15:47Z from 10d887c on feat/WC-032-shopping-experience. Rebuild twice and validate the pushed candidate offline.

WC-025 package verification passed locally on 10d887c. See TEST-WC025-007. Private staging acceptance remains blocked.

WC-021 catalog correction follow-up claimed by Codex at 2026-12-09 11:03Z from ff2e630 on feat/WC-032-shopping-experience. Give staff a complete private review of excluded offers using the existing feed rules, and verify manufacturer identifiers for variations.

WC-019/WC-021 dashboard follow-up claimed by Codex at 2026-12-09 11:07Z from cd7d63c on feat/WC-032-shopping-experience. Build the planned aggregate campaign order dashboard for consented data and exercise its permissions, attribution, confirmation and withdrawal in the offline HPOS mock.

WC-021 correction report follow-up from cd7d63c on feat/WC-032-shopping-experience. Surface unambiguous existing brand names at the beginning of excluded product titles as merchant-review hints only.

WC-020/WC-021 variation follow-up claimed by Codex at 2026-12-09 11:18Z from 46a1612 on feat/WC-032-shopping-experience. Check overlapping choices in Woo, feed and mock product views using a disposable local store.

WC-021 native editor follow-up completed locally. The packaged feed, campaign dashboard and variation checks passed in one run, including the brand correction. TEST-WC021-009.

WC-023 recovery follow-up claimed by Codex at 2026-12-09 12:00Z on feat/WC-032-shopping-experience from b2c285c. Exercise campaign-report permissions on both sides of an encrypted backup cutoff using disposable staff roles.

WC-023 · TEST-WC023-008 passed locally, including the campaign access cutoff for nine roles. The full ticket still awaits private staging and off-site recovery evidence.

WC-022 follow-up claimed by Codex on 2026-12-09 at 12:22Z, feat/WC-032-shopping-experience from fe33649. Test the populated campaign dashboard through the local Nginx configuration as reporting staff, support and a signed-out visitor.

WC-022 · Populated campaign dashboard cache checks passed locally in TEST-WC022-003. Repeat the same four visits behind the private staging host before release.

WC-033 follow-up claimed by Codex at 2026-12-09 12:57Z on feat/WC-032-shopping-experience from 100bd2f. Verify deferred homepage cards after catalog edits in a disposable WooCommerce store behind the local Nginx configuration.

WC-033 · TEST-WC033-003 passed locally. The original deferred group reflected changed availability and the sourced item entered the guest cart at its updated price. Repeat through the private host cache before release.

WC-032 follow-up claimed by Codex at 2026-12-09 14:11Z on feat/WC-032-shopping-experience from c0c3aa5. Match partial variation SKUs in live suggestions and full product search, and verify public availability and Bangla numeral handling locally.

WC-025 documentation and integration claimed by Codex from c0c3aa5 on feat/WC-032-shopping-experience at 2026-12-10 08:48Z. Review remote branch ancestry, finish the pending SKU work, capture store pages for the README and integrate the tested changes.

WC-025 · Branch review and site gallery in PR #13. Packaged source be27bd5 passed TEST-WC025-008. Staging acceptance, off-host restore and release authorization remain open.

WC-025 · Integrated and checked on main at 0590142. WC-032 and WC-033 met their local acceptance criteria. Six previously declined rollback branches remain unmerged. WC-013, hosted recovery in WC-023, and private staging/release acceptance in WC-025 still need external evidence.

WC-034 claimed by Codex at 2026-12-10T10:55:28+00:00 on docs/WC-034-discovery-audit from main 374dc19. Audit the public domain, local catalog and storefront templates. Scope is assessment and a private report.

WC-035 claimed by Codex at 2026-12-10T11:06:57+00:00 from ce68f82. Local catalog corrections, power-bank archive review, bilingual descriptions, breadcrumbs and verification.

WC-035 · READY_FOR_REVIEW locally. TEST-WC035-001 covers catalog reconciliation, replay and rollback, feed rows, power-bank archives, bilingual pages and keyboard access. [Handover](handover/20261210-WC-035-catalog-discovery.md).

WC-035 follow-up claimed by Codex on 2026-12-10 12:15Z from 2d1138c on fix/WC-035-catalog-discovery. Verify exact identities for the 36 deferred manufacturers and three photos. The first checkpoint is on the private remote.

WC-035 follow-up · READY_FOR_REVIEW. Six manufacturers verified, three exact-model photos applied and 30 owner-review rows recorded. TEST-WC035-002. [Handover](handover/20261210-WC-035-exact-models.md).

2026-12-10T12:36Z · Codex claimed the WC-035 closeout and project review on fix/WC-035-catalog-discovery at b67efeb. Scope covers the owner's 30 unbranded decisions, project status, local integration checks and the authorized private main merge.

WC-034 and WC-035 closed on main at f86cf6a via [PR #14](https://github.com/rudramohammadtomal/StockifyBD/pull/14). The merged tree matched the reviewed head 24624d4. The other eight READY_FOR_REVIEW tickets retain their existing acceptance status.

WC-036 claimed by Codex at 2026-12-10T12:49:06.585700+00:00 from 800cb13 for local guides, archive tests and handover.

WC-037 claimed 2026-12-10T12:58:32.027355+00:00 from 2bd2a0e for photo verification, local editing, tests and handover.

WC-038 claimed 2026-12-10T13:17:22.689510+00:00 from 38b44cc for ten visually verified smartwatch images, browser checks and handover.

WC-039 claimed 2026-12-10T13:51:04.923988+00:00 from 4f142cc for ten photo descriptions, local verification and handover.

WC-040 claimed 2026-12-10T13:56:57.886248+00:00 from 573e3bd for ten primary-photo descriptions and local tests.

WC-041 claimed 2026-12-10T14:02:56.344498+00:00 from 3f81fa7. Inspect original images, apply local descriptions and test both viewport sizes.

WC-042 claimed 2026-12-10T14:25:15.315384+00:00 from 06bb1ba for local Power Banks photo review.
WC-043 claimed 2026-12-10T14:36:29.470184+00:00 from 06bb1ba for the management bundle and SEO audit screen.

WC-044 claimed 2026-12-10T14:58:14.946530+00:00 from 093f615 for Router photo descriptions and local browser verification.

WC-045 claimed 2026-12-10T15:27:20.476470+00:00 from e7858bc for Earbuds photo review and browser acceptance.
