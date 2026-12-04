# WC-008 staff operations and local catalog import

## Start WC-009 from the shared WC-008 branch

WC-008 is READY_FOR_REVIEW in [private draft PR #6](https://github.com/rudramohammadtomal/StockifyBD/pull/6). Commit `9224677` contains the verified WC-008 implementation and evidence. In your own clone, start a fresh branch from the shared handover:

```sh
git fetch origin feat/WC-008-staff-orders
git switch -c feat/WC-009-courier-foundation FETCH_HEAD
git rev-parse --short HEAD
```

Record the resulting base commit, your branch and UTC claim time in [TASKS.md](../TASKS.md). Start WC-009 with the [courier contract inventory](../INTEGRATIONS.md) and synthetic full-history and status-only fixtures. The README describes the local development lab. No merchant credentials or catalog download is required for those mocks.

The repository contains the project code, brand assets, screenshots and test evidence. The merchant export, imported database, catalog photos and runtime keys stay on the local machine. The transfer instructions below apply if you also need to reproduce that catalog.

All import and attachment jobs finished successfully. The local demo is http://127.0.0.1:8895/. Open WordPress admin → Order desk; staff roles were explicitly installed on this demo. Manual phone/Facebook order entry uses the local SKU/variation and native Bangladesh delivery rate. Fulfillment confirms supply for sourced items, then packs. Both steps retain the unpaid On hold status. The HTTP test exercised a phone order; Facebook is the alternate channel in the same form. Online gateways and courier booking remain deferred. The source's explicit Out of stock settings were preserved.

The final audit compared all 9,404 products and 294 variations against the staged export. Ten rows had a defined quantity. The other 9,688 preserved uncounted inventory. Prices, SKU, product type/status, parent/variation options, categories, brands, tags, quantity settings, order of accessible images and local file presence all passed. The downloaded assets account for 637,733,614 bytes in 20,355 distinct WebP files. Of 28,109 distinct source URLs, 21,524 delivered usable images and 6,585 returned 404. Two temporary errors succeeded on retry. The resulting 21,069 gallery/featured-image assignments cover every one of the 9,578 rows supplying photos. The 120 rows without image links comprise seven simple products and 113 variations. Use the local .local/catalog-import/unavailable-photo-links.csv to find original links and the affected source IDs. No source photos were invented. Images are capped at 1600 pixels, converted to WebP and deduplicated. Merchant titles/prices come from the export; old store plugin metadata and embedded external media were excluded.

For another machine, provide the owner-supplied Woo CSV and the source ZIP privately as needed. Follow the local setup instructions in README. To reproduce the catalog without downloading photos again, privately transfer .local/catalog-import/images.sqlite3 plus wordpress/wp-content/uploads/catalog with its relative subdirectories intact. Generate the staged product CSV and source manifest from the original export. Use a clean local demo, verify its SQLite backup, then run the two WP-CLI commands below. Do not copy current WordPress credentials into Git. For this completed installation, python tests/verify-local-catalog.py reruns the read-only audit. Images and DB are already in place.

The browser checks included the imported shop, a product marked Available to order, local WebP image responses and homepage logo/no-overflow checks at widths 1440 and 390. The source-to-order admin screenshots are [manual order](WC-008-manual.png), [confirmed order](WC-008-confirmed.png) and [packed list](WC-008-packed.png). The branded previews are [desktop](WC-008-storefront-desktop.png) and [mobile](WC-008-storefront-mobile.png).

The earlier progress notes below are chronological checkpoints. TEST-20261204-003 records final test results and limits. Next is WC-009 and independent review. Staging capacity and real carrier operations remain untested.


Branch feat/WC-008-staff-orders, base 50973e9, claim 8267d29. The owner authorized local product import, downloading the public images listed in the supplied export, and applying the supplied logo and brand colors. Code, aggregate evidence and brand artwork may be tracked. The merchant CSV, product content, downloaded catalog media, database, credentials and migration manifests are local only.

## Resume

The local demo is C:\StockifyBD on port 8895. The source CSV is in the owner's Downloads folder. The ignored .local/catalog-import folder contains products.csv, source.sqlite3, images.sqlite3, before-catalog.sqlite, and progress logs. Python scripts/prepare-local-catalog.py SOURCE creates the allowlisted native import input and source associations; it checks product IDs, SKU duplicates and variation parents. The dry run found 9,698 records, including 294 variations of 123 variable parents, with ten defined quantities. Before application a private SQLite online backup of the demo passed integrity_check.

From the repository root run .local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/import-local-catalog.php. The Woo importer processes 50 rows per transaction and stores a source-hash-specific cursor. Preserve the prepared CSV for resumption. Never run two catalog writers at once. The importer keeps draft status, numeric inventory, orderability, variation parents and pricing from the source; actual results require final verification. Catalog HTML allows text formatting only. Old plugin and marketing metadata are excluded.

Use Python with Pillow (including AVIF) to run scripts/import-catalog-images.py SOURCE. It reads only the supplied public uploads URLs on the approved source host, downloads six at a time, normalizes to a single WebP at up to 1600 pixels and deduplicates local files by content. The private manifest records results every 50 URLs. Resuming skips previously classified URLs. After both jobs finish, run .local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/attach-local-catalog-images.php. Use the first available photo as featured and preserve remaining available gallery order. A source HTTP 404 may leave a product without a photo. Preserve all manifests for reconciliation. For rollback retain the untouched backup; only restore in an isolated copy first. Restoring the demo database would also revert later local changes.

The project plugin owns Order desk, capability checks, manual phone/Facebook COD entry, private notes and chronological confirmation/packing. The five-hour allowance must be checked while working; save work before continuing if below five percent. Run ./scripts/test-hpos.ps1 -Staff for isolated HTTP role, source-to-order and screen evidence. Screenshots are generated under screenshots/wc008-*.png. Local checks and migration results will be appended below. No release or real order authorized.

Work checkpoint: implementation b0db75c, private draft PR https://github.com/rudramohammadtomal/StockifyBD/pull/6. The native HPOS baseline passed all 18 assertions. The manual-entry browser screenshot was captured. Confirmation, packing, catalog totals and media reconciliation need final evidence. The authorized media attachment job is set to begin after successful download classification and product import. Inspect .local/catalog-import/*-run.log and .local/wc008-staff.log before resuming.
First staff HTTP run reached manual create/replay and the source-verification guard, then found that reporting access to the manual form was denied after the HTTP header. Moved the denial before rendering and started a fresh HPOS run.

## Resumed local work

The final staff permissions/ordering run passed at commit 8946aef. Manual entry, confirmed order and packed-order list screenshots are in this directory. Staff-confirmed and packed milestones preserve the native unpaid COD state. Woo writes restricted staff notes as system notes by default. A local follow-up stores the acting user ID on private staff notes and displays that attribution. Use the current branch on this machine for the latest changes. The original three-product storefront regression fixtures assume a three-product DB. The imported catalog is a different dataset. Use the isolated fixture for fixed-count tests.

A read-only interim comparison matched all saved SKUs, numeric price fields and quantity-management settings for 3,100 source IDs. Woo's native importer skipped protected taxonomy creation without an acting user. The guarded local finalizer now resolves the source category and brand hierarchy and applies it with Woo product CRUD. Run tests/verify-local-catalog.py after the finalizer. It reconciles source IDs, stock, prices, variation parents, categories, brands and photo order and emits row IDs and fields needing attention under .local/catalog-import. Never publish that private directory.
