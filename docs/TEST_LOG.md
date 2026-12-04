# Test execution log (append only)

No application tests have been run as of 2026-12-02. Initial kit is documentation only. Do not backfill fictional results.

## Run template

- Run ID: TEST-YYYYMMDD-###
- UTC date/time / executor / ticket:
- Branch, commit (or uncommitted diff), environment and versions:
- Synthetic fixture / mock transport / network restriction:
- Exact command(s), working directory:
- Exit code(s), tests passed/failed/skipped and duration if measured:
- Relevant test IDs from TEST_PLAN:
- Failure details (redacted), blocked/untested scenarios:
- Artifact/evidence path (no secret/customer data):
- External side effects: none / explicitly authorized and recorded:
- Next action:

Append a new run for reruns; retain failed-run evidence. Never paste tokens, live payloads, customer identifiers or private stack traces here.

TEST-20261202-001 / WC-001 / Windows local. From C:\StockifyBD: git rev-parse --show-toplevel initially exited 1 (no Git repository); git init -b main, baseline commit, git switch -c feat/WC-001-local-discovery succeeded. .local/php/php.exe -v, .local/php/php.exe .local/wp-cli.phar --info, and SQLite3::version() reported versions in ARCHITECTURE. Get-NetTCPConnection -LocalPort 8895 -State Listen found loopback only. Get-ChildItem wordpress -Recurse -File | Measure-Object Length -Sum recorded footprint. Discovery only; no order/provider tests or production inspection.

## TEST-20261202-002 / WC-002 first fixture

Codex, 2026-12-02 UTC, baseline 04d118b, Windows/SQLite. Command ./scripts/setup-lab.ps1 from C:\StockifyBD. Exit 0; 9 smoke checks passed, HPOS off. Review found WP-CLI echoed a generated disposable lab credential. Invalidated it in the fixture with wp_set_password using random_bytes, removed the prompting workflow, and tested the corrected installer below. No credential retained in shared records. Earlier WC-001 staged whitespace check reported a trailing blank line in ARCHITECTURE; corrected before final diff validation.

## TEST-20261202-003 / WC-002 corrected build

From C:\StockifyBD, ./scripts/setup-lab.ps1 -LabName wc-lab-clean executed twice (fresh and repeat), exit 0 each. Nine assertions passed on each run. Repeat reported existing active plugin/theme and unchanged options. HPOS disabled on both. No internet needed; the test used only a reserved .invalid HTTP target intercepted before transport and a mock mail invocation returned false. No provider transport or production contact. Scope T-01, partial T-21. Shipping, guest COD checkout, HPOS CRUD, real adapters and all launch/staging tests remain untested.

PHP lint command in README: 10 files passed. git check-ignore -q -- PATH accepted seven ignored samples (.local/salts.php, .local/db/fixture.db, wordpress/wp-config.php, wordpress/wp-content/uploads/sample.webp, wordpress/wp-content/plugins/woocommerce/woocommerce.php, WooCommerce_Codex_Project_Kit/README.md, screenshots/sample.png); git check-ignore -- wordpress/wp-content/mu-plugins/stockifybd-local.php exited 1 as expected. Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8895/ succeeded; response contained three article.tile elements. No real orders, bookings, mail, Meta events or payments.
Final staged diff initially flagged a README trailing blank line. Removed it and reran git diff --cached --check.

## TEST-20261202-004 / WC-003 / local Windows

Base eb618b4; implementation 8fa54b6. PHP 8.3.37, WP 7.1.5, Woo 11.3.1. From C:\StockifyBD: .local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/local-smoke.php exited 0, nine baseline passes (SQLite HPOS off). Portable MariaDB 11.4.9 archive checked against upstream SHA-256 in README. ./scripts/test-hpos.ps1 initially exited 1 because PowerShell split -h127.0.0.1. Corrected to quoted --host=127.0.0.1. Re-run exited 0 with 18 passes. Native server on a process-verified loopback port, generated fixture DB, no legacy sync. Created a synthetic 2 × ৳125 guest order via WC_Checkout, read through authoritative HPOS, verified total, currency, COD method, metadata write/read, order query and no paid date at creation. No real payment or merchant order.

Demo: .local/php/php.exe .local/wp-cli.phar --path=wordpress plugin activate stockifybd-commerce; eval-file scripts/configure-local-cod.php twice, exit 0. Same assigned pages 16/17, COD yes. Seven PHP files linted using .local/php/php.exe -l, zero errors. HTTP smoke initially hit a read-only PowerShell variable; corrected and reran Invoke-WebRequest -WebSession against /, /?add-to-cart=11, /?page_id=16 and /?page_id=17 on loopback. Homepage 200; populated classic cart, classic guest checkout form and COD control present. No HTTP order submission. Partial T-01/T-03/T-05 only. No staging migration, admin screen, shipping rules, concurrent stock, provider traffic or production tests. Package-cache retrieval and approved private GitHub calls were the only intended external operations.

## TEST-20261202-005 / WC-004 / Windows local

WP 7.1.5, Woo 11.3.1, PHP 8.3.37. From C:\StockifyBD the README local seed command ran twice, exit 0 and same front page 18. node tests/storefront-preview.cjs exercised home, shop, Audio, Apple and AirPods Max through rendered links at 1440×960 and 390×844. Ten final render checks passed. Each page had one H1, images loaded, a Woo price and availability, and no horizontal document overflow. Category listed two cards, brand listed three and product had a cart form. Full-page PNGs captured. Initial harness failed because the network deny rule blocked localhost and Woo canonicalized the shop URL. After fixing those checks it exposed the gallery’s remote emoji fallback; public theme now uses a system glyph. Visual inspection exposed double-applied card widths and gallery fade timing. Corrected and recaptured. Seven PHP files linted successfully. Local screenshots only; no credentials, order submission or live deployment. Browser-width checks do not certify WCAG compliance.

## TEST-20261202-006 / WC-005 / Windows local

From C:\StockifyBD with WP 7.1.5, Woo 11.3.1, PHP 8.3.37: seed-demo-search.php via WP-CLI ran on synthetic data. ./tests/catalog-search.ps1 exited 0 with 18 HTTP cases: SKU and model-only exact lookup, Bangla digits, aliases, English brand, mixed filters, inclusive bounds, invalid ranges, empty and literal-percent searches. tests/catalog-pagination.php via demo WP-CLI verified three distinct products across three pages with a process-local page size. tests/catalog-ranking.php via marked wc-lab WP-CLI passed exact-model priority over a broader title and exact variation SKU resolving to its parent; temporary products cleaned up. No production DB or provider.

node tests/storefront-preview.cjs --search passed four browser form/URL-state checks (both languages at 1440×960 and 390×844, two Audio results, decoded product photos and no horizontal overflow). node tests/storefront-preview.cjs passed all ten WC-004 page checks. PHP -l passed twelve plugin/theme/fixture files. Initial HTTP probes passed; final fixture model IDs were separated from the titles and redundant English brand aliases removed to test the actual metadata/taxonomy sources. No live deployment, checkout submission or external search API. No staging-scale latency, screen reader or physical device tests.

## TEST-20261204-001 / WC-006 / Windows local

Woo 11.3.1, WP 7.1.5, PHP 8.3.37. scripts/setup-local-delivery.php via WP-CLI on demo and isolated lab; repeat provisioning retained zones. ./tests/checkout-delivery.ps1 exit 0: two fresh guest sessions submitted through wc-ajax=checkout, English Dhaka and Bangla Sylhet. Both used empty email, canonical mobile retained, exact address and district verified via Woo CRUD, native COD with totals 1070 and 1130 on 1000 subtotal despite conflicting submitted order_total. No real mail or external delivery. tests/district-rates.php exit 0: all 64 rate mappings, blank and unknown district, four phone representations and three invalid inputs. Six PHP files linted successfully.

node tests/storefront-preview.cjs --checkout exit 0: Chrome 1440×960 and 390×844, 64 nonblank options, required mobile and AJAX totals confirmed, no horizontal overflow. PNGs under screenshots/wc006-checkout-*.png. First run accidentally executed WC-004 and passed that suite; corrected preview routing. Initial test detected a global flat-rate setting rather than per-zone charges, and the submission failed on the checkout validation hook arity. Corrected both, reran successfully. Visual review found and corrected the optional mobile label. Mobile emulation only; local SQLite end-to-end evidence, no staging or production test. Concurrent submissions outside WC-006.

## TEST-20261204-002 / WC-007 / local Windows

Implementation 929d3a7, base e710ee6. WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.3.37, portable MariaDB 11.4.9. From C:\StockifyBD, `./scripts/test-hpos.ps1 -CheckoutRace` exited 0. All 18 existing HPOS assertions passed with HPOS authoritative and legacy sync off. An additional reservation-expiry fixture verified one held unit, advanced only the disposable SQL session clock, then observed zero held units and one unsold unit. Two loopback PHP worker processes shared the same native DB. The test required both workers to reach a checkout validation barrier, and submitted real classic guest checkout requests.

| Scenario | Orders immediately after checkout | Quantity before → after orders → first cancellation → repeated cancellation |
|---|---|---|
| Two guests, last simple unit | 1 On hold, 1 rejected attempt recorded as Cancelled | 1 → 0 → 1 → 1 |
| Same guest, duplicate requests with 4 available, then replay | 1 On hold, no extra order | 4 → 3 → 4 → 4 |
| Two guests, last unit of selected variation | 1 On hold, 1 rejected attempt recorded as Cancelled | 1 → 0 → 1 → 1 |
| Two guests, new product with default untracked inventory | 2 distinct On hold orders; detail page displayed “Available to order” | undefined throughout both orders and both cancellations |

Each accepted order had a blank paid date, zero guest customer ID, the COD method, ৳1,070 total and ৳70 shipping. Repeating Woo's stock reduction and restoration routines left the expected quantities intact. The confirmation rendered with the winning guest's session. A fresh client with a missing or invalid order key saw neither the order summary nor the fixture address. The archived PNG in the handover shows only synthetic receipt details. The first last-unit run left an unusable pending record for the losing reservation. The final run verified that the rejected record was cancelled. Regression evidence on this machine covers overlapping customer submissions and sequential cancellation retries before dispatch. Multi-primary hosting, dropped DB connections, high load, partial returns and production/staging were not exercised.

`./tests/catalog-search.ps1` passed 18 HTTP cases; `node tests/storefront-preview.cjs` passed 10 desktop/mobile page checks. The marked SQLite lab command `.local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/district-rates.php` exited 0 for all 64 mappings and phone validation. Seven changed PHP files passed `.local/php/php.exe -l`. `node --check tests/storefront-preview.cjs` and Python syntax parsing passed. Checkout, mail and provider activity were confined to the fixtures with external Woo HTTP/mail blocked. GitHub review operations were separately authorized.

Final WC-006 regression: after copying the current commerce plugin into the marked SQLite lab, `./tests/checkout-delivery.ps1` exited 0. English Dhaka and Bangla Sylhet guest COD orders saved the normalized mobile, address and correct totals of ৳1,070 and ৳1,130 respectively.

## TEST-20261204-003 / WC-008 local checkpoint

Baseline tests/local-smoke.php passed nine isolated SQLite checks. The staff HPOS run passed the 18 commerce assertions before the browser scenarios. Dry run for the local CSV found 9,698 unique IDs, 9,067 distinct nonblank SKUs, and valid variation parents. A private pre-import SQLite backup passed integrity_check. Results of the long-running catalog/media reconciliation belong in the WC-008 handover.

WC-008 resumed locally. The first fixture run reached manual submission and retry, then exposed a response-header bug for the restricted form. After correcting access checks, ./scripts/test-hpos.ps1 -Staff passed the 18 baseline assertions and the HTTP staff workflow with independent support, fulfillment, reporting and subscriber sessions. One synthetic source-to-order SKU, one phone order, ৳1,000 merchandise plus ৳70 delivery. Confirmation required supplier verification. Packing retries retained On hold, a blank paid date and undefined product quantity. The private notes and packed/phone filters passed. PHP lint passed. See docs/handover/WC-008-manual.png, WC-008-confirmed.png and WC-008-packed.png. A subsequent pass exercises the added author attribution on private notes.
The follow-up ./scripts/test-hpos.ps1 -Staff run passed the same HPOS and four-role HTTP checks, including a private note attributed to Support. The first desktop/mobile homepage smoke timed out during bulk writes to the demo SQLite database. Repeat the brand smoke after the catalog finalizer exits.

Final catalog and branding checks, local only. python scripts/prepare-local-catalog.py SOURCE reproduced the staged catalog and validated existing ID/SKU and image associations. The guarded import-local-catalog.php and attach-local-catalog-images.php WP-CLI jobs exited 0. The finalizer reported 9,698 processed, 21,069 assignments across 9,578 products/variations and 20,355 deduplicated attachments. The --retry-transient downloader pass recovered two initially failed images; 21,524 URLs delivered images, 6,585 returned 404. python tests/verify-local-catalog.py exited 0 with no field differences. It compared stock, prices, publication status, SKUs, product/variation relationships/options, category/brand/tag assignments, image order and local file existence. A native SQLite backup made before import passed integrity_check. Catalog QC is local migration evidence; WC-024 staging/production acceptance remains separate.

The local demo roles were provisioned and checked: administrator can create manual orders and read-only reporting cannot view delivery details. After bulk writes finished, node tests/storefront-preview.cjs --brand exited 0 for desktop 1440 and mobile 390 with the owner's logo, navy theme and no horizontal overflow. Both screenshots were visually reviewed. The actual shop and a purchasable uncounted product returned 200 and served local RIFF/WebP bytes. Before this rerun a storefront read timed out during the bulk SQLite write. The 73 draft source products were preserved. No real staff or customer account was created on the demo for QA, no paid payment and no production order. Source media reads and the previously authorized private GitHub draft were the only external operations belonging to this ticket.

## TEST-20261204-004 / WC-029 storefront and owner-assigned self-review

Codex, 2026-12-04, local branch feat/WC-029-mobile-shop based on b6a66f5. Reviewed the implemented WC-001–008 requirements, prior evidence and the theme, search, stock, COD, staff and import paths. Local PHP 8.3.37, WordPress 7.1.5, WooCommerce 11.3.1, Chrome, SQLite preview and isolated MariaDB HPOS. The source export and private media reconciliation are local.

- Ran the project PHP lint across scripts, tests, custom theme, commerce plugin and local guard, plus node --check on the filter script. Passed.
- Ran node tests/storefront-preview.cjs --catalog on the imported demo. At 320, 390, 768 and 1440 CSS pixels the archive had one H1, visible sort, product results and no horizontal overflow. At 390 × 844 the first product started at 300 pixels, previously 1,181. Desktop and tablet sidebar and mobile filter sheet worked. Checked focus and Escape, discarded edits, a brand past option 100, preserving filters on sort, audio + availability + Bangla price, individual removal, cleared and empty states, SKU and Bangla search, real category/brand links and the JavaScript-off form. The mobile and desktop product views rendered the native cart form.
- Ran python tests/verify-local-catalog.py. Matched all 9,698 source records, 9,404 products and 294 variations, zero differences. 9,688 source records had uncounted inventory. 9,578 records had local photos and 120 had no source photo link.
- Ran .local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file separately for tests/local-smoke.php, tests/catalog-ranking.php and tests/district-rates.php. Nine local guard checks, Bangla slug round-trip, model ranking, child SKU resolution, 64 district charges, two invalid districts and valid/rejected phone formats passed.
- The initial combined ./scripts/test-hpos.ps1 -Staff -CheckoutRace passed the HPOS and staff workflows but did not reach guest checkout. A repeat showed Woo's default coming-soon page in the disposable store. The fixture now explicitly enables loopback storefront access during setup. Final order results follow below.

Viewport checks used desktop Chrome emulation. Physical-device Safari, representative staging, real providers and production are outside this local evidence.

The corrected combined HPOS run exited 0. All 18 baseline checks and the staff HTTP workflow passed. For two simultaneous buyers of the last simple unit or the last variation, one order remained on hold and the rejected order was cancelled. Duplicate submissions produced one order and one stock deduction. Two different buyers could order the same uncounted product. Each order stayed unpaid and cancelling twice preserved the original quantity, including a blank quantity. The harness also verified expired reservations and a synthetic order receipt.

On the local demo, node tests/storefront-preview.cjs --checkout passed with the English Dhaka and Bangla Sylhet screens, 64 districts and updated delivery totals. The first SQLite delivery run revealed an incomplete fixture copy of the commerce plugin. After syncing the complete theme and plugin into the marked fixture, ./tests/checkout-delivery.ps1 saved the normalized addresses and mobile numbers with delivery of ৳70 and ৳130, and totals of ৳1,070 and ৳1,130. The persistent demo catalog was not used for these order submissions.

## TEST-20261204-005 / WC-009 offline courier

Codex, 2026-12-04. Ticket branch feat/WC-009-mock-courier, WC-029 base acf652d. Windows, PHP 8.3.37, WordPress 7.1.5, WooCommerce 11.3.1, WP-CLI 2.12.0, MariaDB 11.4.9, HPOS authoritative with legacy sync disabled. The offline demo guard uses SQLite for the preflight; transaction and queue evidence uses a fresh loopback MariaDB.

1. Baseline: .local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/local-smoke.php passed nine assertions. PHP lint passed on the four plugin files and the two test PHP files. Python parsed tests/courier-mock.py successfully.
2. The first ./scripts/test-hpos.ps1 -Courier passed the 18 baseline HPOS assertions plus eligibility, event rollback and worker tests. The scheduler CLI stopped with an unknown-group error. Its fresh hybrid store checked the legacy store for a group stored only in the new tables.
3. A new run selected only the project hook and verified group membership on the pending actions. It exited 0. Final database checks showed five completed mock parcels, two retained ineligible queued intents and six fixture history rows. All five successful COD orders remained on hold and unpaid, including after plugin reactivation and another schema install. The action runner listed six tasks for five eligible parcels even though replay preserved one receipt per parcel. Added a row lock around the scheduler lookup and insertion, and strengthened the pending-queue assertion to exactly five distinct jobs.
4. Separately, .local/wc-lab/php/php.exe tests/courier-mode.php passed the environment gate for local, staging, production, development and an unknown value. This was a pure configuration test. No production environment was opened.

The fixtures use synthetic orders and the WordPress HTTP/mail block. The full-history records have fixed example times, source mock and no location fields. A status-only parcel has an observation timestamp and zero events. Merchant API calls, real cron, staging, webhooks, live timeouts, fees, payouts and production rollout remain outside this evidence.

Final run, 2026-12-04, implementation 026b062: ./scripts/test-hpos.ps1 -Courier exited 0. All 18 commerce assertions passed. The final queue assertion counted five unique pending shipment IDs and the runner reported five individual action completions. Its CLI summary printed zero after the processed batch; the checks verified each persisted receipt, six total history rows and unchanged Woo state independently. Repeated enqueue and duplicate workers were harmless. The transactional failure injection left no partial event or receipt; the grouped hooks subsequently completed the recovered intent. Reinstallation preserved all five completed parcels and two rejected-at-processing intents. Newer schema, wrong mode and enabled-live flags were rejected. Fixture MariaDB shut down and the temporary store was cleaned up. No real carrier booking, customer data or merchant credentials were used.

## TEST-20261204-006 / WC-010 staff mock bookings

2026-12-04, Codex. Branch feat/WC-010-staff-bookings from WC-009 111470f. All integration runs used the private loopback PHP 8.3.37, WordPress 7.1.5, WooCommerce 11.3.1 and MariaDB 11.4.9 fixture with HPOS authoritative and legacy sync off, outbound WordPress HTTP and mail blocked. No merchant login, carrier request, payment or real customer record.

- Before editing, ./scripts/test-hpos.ps1 -Courier exited 0 on WC-009. Repeated on WC-010 with updated recovery assertions: exit 0, all 18 commerce checks passed, five unique jobs, history/status fixtures, concurrent workers, recovery from a failed event write, no partial local receipt, reactivation and future-schema refusal. A worker can now recover that write using the pre-existing mock carrier receipt.
- ./scripts/test-hpos.ps1 -Bookings -Staff passed the HPOS baseline and the existing staff HTTP scenarios, including role restrictions, manual COD replay, sourcing confirmation, packing and unpaid order totals. The first new staff HTTP run then found that rejecting more than 25 selected orders happened after the admin header. The response had the wrong HTTP status. Moved the selection check to the admin page load hook and repeated the booking suite.
- PHP syntax checks passed for both project plugins and the booking fixture. Python parsed the staff HTTP helpers and both staff test scripts.

Final ./scripts/test-hpos.ps1 -Bookings run at 5acb11f exited 0. The fixture installed the actual v1 storage code from WC-009, inserted a booked and a queued invoice, migrated to v2 and checked both. The 18 HPOS baseline assertions passed. Real staff sessions checked the desk selection and single links, address and COD preview, permissions, missing/invalid approval, changed details, bulk size and repeat confirmations on two loopback PHP servers. Concurrent single/bulk, single/single and bulk/bulk submissions passed. Mixed results included queued, mock booked, declined, skipped and unresolved. A worker terminated after its claim and before mock acceptance remained ambiguous with zero carrier calls. A worker terminated after acceptance recovered its original receipt with exactly one carrier call. A lost reply with readable identifiers reconciled. Status-only and unknown responses remained ambiguous after two additional lookup attempts and form replay. A changed address before dispatch produced zero submissions. Persisted checks verified 11 unique invoices, role attribution and exact submission counts including both historical invoices, with every checked order still on hold and unpaid. The marked test stores were cleaned up. Merchant response shapes and real bookings were not tested.
