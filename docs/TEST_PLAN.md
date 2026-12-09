# Test plan and release gates

Status: planned tests, none executed by documentation kit. Implement automated tests where practical and record real evidence in TEST_LOG. Tests use synthetic fixtures, isolated DB and mock-only outbound network. Exact commands/version matrix go in README after WC-001. Never hit live carrier, payment, mail or Meta endpoints by accident.

| ID | Area | Required scenarios / expected result |
| --- | --- | --- |
| T-01 | Setup | Clean install/repeat setup, theme/plugin activation, Woo compatibility, no secrets in repo |
| T-02 | Catalog | Variant price/stock, SKU search, Bangla input, filters/pagination, empty states, responsive product images |
| T-03 | COD checkout | Guest checkout without online gateway, delivery zones, phone/area validation, server totals, coupon, error recovery |
| T-04 | Concurrency | Last item with parallel shoppers, repeat submissions, expired reservation, cancellation/restock once, Woo stock lifecycle |
| T-05 | HPOS | Order CRUD/admin/meta/query on supported HPOS; tested checkout mode and declared compatibility only |
| T-06 | Admin | Capabilities, nonce checks, unauthorized action, bulk partial failure, audit, no private fields in exports |
| T-07 | Courier booking | Stable invoice, duplicate clicks/jobs, concurrent booking, partial bulk response, crash/timeout after success, ambiguous recovery no duplicate |
| T-08 | Tracking history | Full event history from fixtures, provided hub/next destination, correct chronology/time source, store vs carrier events, missing location honest |
| T-09 | Tracking fallback | Status-only observation, no events, unbooked, stale, provider timeout/429, official tracking link fallback, unknown state |
| T-10 | Tracking access | Cross-account IDOR, guessed ID/phone, expired/revoked token, generic failure, rate limit, no PII in response/log/referer/analytics, private cache bypass |
| T-11 | Webhooks | Missing/wrong/empty auth, duplicate, replay, out-of-order, malformed JSON/oversize, cross-account mismatch, unknown event, no terminal regression |
| T-12 | COD finances | Expected vs collected vs settled, partial delivery, return, duplicate payout, fee discrepancy and audited correction, no premature restock |
| T-13 | SEO/GEO | Canonical, sitemap, schema vs visible price/availability, redirects, crawlable HTML, noindex/private access, no duplicate metadata |
| T-14 | Error pages | Real HTTP 404, 403/429/500/503 server fallback, no stack traces, out-of-stock remains valid product page |
| T-15 | Media/inodes | Reused attachment, concurrent import dedup, allowed sizes, actual file counts incl scaled source, srcset/zoom, dry-run cleanup and quota guard |
| T-16 | Meta | Same event ID on retry/dedup, stable purchase milestone, COD unpaid vs confirmed, consent denied, provider failure, catalog ID/value/currency correct, no PII leak |
| T-17 | Cache/performance | Cart/account/checkout/tracking never shared, public cache purge on stock/price change, mobile lab profile, bounded cron/queue/cache |
| T-18 | Security | XSS, CSRF, SQL injection, SSRF, IDOR, upload validation, secret handling, role restrictions, staging no public indexing |
| T-19 | Restore | Isolated DB/uploads/code restore, HPOS/custom tables, no live job replay, recovery time/evidence, rollback limitations |
| T-20 | Migration | Authorized fixture/dry run only; SKU/variation/URL/attachment mapping, counts, no duplicate stock/media, redirect checks |
| T-21 | Cost | Core path works with all optional services off; no premium license, paid API or quota dependency; ledger reviewed |
| T-22 | Accessibility | Keyboard navigation, focus, labels, contrast, mobile tap targets, Bangla font, screen-reader basics, reduced motion |

## Release gate

All P0 requirements and relevant critical tests pass on representative staging. No unresolved critical security, stock, duplicate-booking or private-data cache defect. Owner approves brand, real rates, policies, legal registration, carrier contract, consent and enabled features. Online payment remains disabled. Verify disk/inode headroom, cron/worker capacity, backups and restore rehearsal; document live feature toggles and rollback. Live booking or live CAPI test requires separate explicit owner approval; do not mark it tested if only mocked. Label results local/staging/production accurately. A skipped or blocked test is not a pass. No production deployment by documentation kit.

Run `./scripts/test-hpos.ps1 -Finance` for delivered/refused/partial mock COD reconciliation, evidence-matching, concurrent replay, stale and unauthorized changes, supply checks and return inspection. The lab uses two local HTTP workers and disposable MariaDB and should run separately from the staff HTTP fixtures.

Run `./scripts/test-hpos.ps1 -Claims -Finance` for case ownership, photo and note privacy, inspection and policy windows, refund references, erasure, sourced stock and signed COD totals. Use `-Claims` on its own to verify the case and finance views without the optional courier plugin.

Run `./scripts/test-hpos.ps1 -Marketing` to verify opt-in and denial, private page exclusion, first/last touch, native guest COD, deduplication, concurrent claims, backoff, lease expiry, erasure, a two-table restore and desktop/mobile consent screens. Requires the local pinned MariaDB/WordPress lab and the Chrome executable used by the storefront tests.

WC-020 extends the -Marketing suite with actual Chrome event observation, the simulated CAPI receiver, matching product and variation identifiers, a real synthetic guest checkout and a delivered sample from the mock courier. The suite verifies no duplicate Purchase and no Purchase under declined consent.

Run the HPOS fixture with -Feed to compare feed rows with concrete checkout and browser/server events, and run python tests/validate-local-feed.py after regenerating the full demo feed.

WC-033 · On the original local preview, run `node tests/storefront-preview.cjs --home-rotation` for visits and refreshes, category picks, mobile cart, failed card requests and shopping without scripts. On the disposable HPOS lab, run `scripts/test-hpos.ps1 -HomeCollection -Pages` for a small catalog, empty versus zero prices, hidden products and fresh prices. [Acceptance evidence](handover/WC-033-home-collection.md).

WC-016 archive content · Use python -X utf8 tests/local-brand-pages.py for the full local brand inventory, node tests/storefront-preview.cjs --category-guides for representative desktop/mobile archives and scripts/test-hpos.ps1 -CollectionDescriptions for blank fields, repeat imports and merchant edits on disposable Woo terms.

WC-023 encrypted restore · Run scripts/test-hpos.ps1 -EncryptedRecovery -BundleCommit fdd8291. Wrong-key and damaged-envelope cases precede restoration into an empty HPOS database. Add -CatalogMigration for a product-only catalog-scale run. [Handover](handover/WC-023-offline-recovery.md).

WC-024 copy rollback · Run scripts/test-hpos.ps1 -RetailerRollback -BundleCommit fdd8291 in its own fresh fixture. This checks a damaged protected copy, interruption at a batch boundary and a later merchant edit. The product-only migration rehearsal uses a separate fixture.

WC-023 catalog photo recovery · Run `python tests/catalog-media-recovery.py --encrypted` from the project root. The test reads the private import manifest and photos, uses a temporary local key, and checks the digest of every recovered WebP against its original filename. It requires room for several archive copies, including negative authentication tests.

WC-021 corrections · Generate review and XML separately. Verify the published inventory with `python -X utf8 tests/catalog_review.py` and the private local report with `node tests/storefront-preview.cjs --catalog-review`. The disposable -Feed suite checks editing a synthetic product and preserving earlier report and feed files during interrupted runs.

WC-021 campaign dashboard · Run `scripts/test-hpos.ps1 -CampaignReport` on an isolated HPOS store for role upgrade, first and last campaign grouping, unassigned orders, staff confirmation, expiry and withdrawal. The complete local feed and staff dashboard can also be tested together with `-Feed -CampaignReport`.

WC-020/WC-021 variation links · `scripts/test-hpos.ps1 -VariationLinks` exercises the catalog matcher and the mock ViewContent path with one selection, an overlapping Any option, repeated exact options, a private sibling and a variation without a price. Add `-BundleCommit` to run the same test on a saved runtime.
