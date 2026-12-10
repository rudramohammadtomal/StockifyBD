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

## TEST-20261204-007 / WC-011 private tracking

Verified WC-010 baseline and repeated ./scripts/test-hpos.ps1 -Courier with v3. Both exited 0. The v3 ./scripts/test-hpos.ps1 -Bookings -Staff regression exited 0 with 11 saved invoices, correct mock submission counts, worker recovery, staff permissions and unchanged unpaid COD. PHP lint and Node syntax checks passed. During harness development an older running harness had already installed v3 and correctly refused the historical v2 installer. A subsequent fresh fixture preserved all historical shipment, event and receipt columns. The guest HTTP tests passed rotation, two-worker single-use, expiry, revocation, privacy headers, receipt proof and Bengali labels before the Chrome exchange issue. An overlapping staff test interfered with a later sitemap check on the shared fixture ports. Run the HTTP suites sequentially.

Final standalone ./scripts/test-hpos.ps1 -Tracking exited 0 using PHP 8.3.37, WordPress 7.1.5, WooCommerce 11.3.1 and MariaDB 11.4.9 on loopback. All 18 HPOS commerce checks passed. The v2 upgrade retained every field in a prior parcel, event and carrier receipt. Guest tests covered the real receipt form, incorrect proof, cross-site refusal, concurrent redemption on two PHP workers, rotation, expiration, revocation, guest-to-account reassignment, redaction and rate limiting. Chrome exchanged a fragment for a clean URL and rendered both widths without horizontal overflow. Customer logins exercised the order-list action, ownership, foreign-order denial and signed-in precedence over a guest cookie. Status-only, stale, returned, missing-code, unbooked and cancelled displays passed. XML sitemap and private cache/referrer/robots headers passed. The final mock ledger counted four calls including the original historical receipt. Customer tracking caused zero booking calls. Visually reviewed both stored screenshots. No external carrier transport, representative hosting cache, real credentials or payment gateway was exercised.

## TEST-20261204-008 / Existing feature integration

Verified 12 remote feature tips, including all six new GitHub merge commits on WC-002 through WC-007. All 94 unique PHP/JavaScript file versions passed syntax checks. All six proposed reverts reproduced their original pre-merge file trees. The production source, theme, tests, documentation and other tracked files at main merge 5b8cfe0 matched the complete tested tree at 96555c4. The subsequent status update changes documentation only.

- Local storefront, mobile filter sheet, product and taxonomy navigation, desktop/mobile brand checks and editable homepage passed. The 9,698-row local catalog comparison returned zero differences. Bilingual HTTP probes returned matching synthetic SKU and model results across numeral systems and product results for English and Bangla text.
- The marked SQLite lab passed smoke, exact-model ranking, variation SKU mapping and all 64 district rates. The theme and commerce plugin were refreshed from the tested checkout and all three checks repeated. The bilingual guest checkout persisted delivery charges of 70 and 130 taka respectively. A batch wrapper initially passed the delivery script path incorrectly and exited 64 before invoking the test. A direct run of ./tests/checkout-delivery.ps1 exited 0.
- All three MariaDB HPOS runs exited 0. ./scripts/test-hpos.ps1 -Courier passed. ./scripts/test-hpos.ps1 -Staff -Bookings -CheckoutRace verified 11 distinct mock invoices, staff restrictions, ambiguous booking recovery, concurrent checkout, duplicate submission, cancellation/restocking and two orders with undefined stock. ./scripts/test-hpos.ps1 -Tracking passed the migration, account/guest privacy, one-time exchange, expiry, throttle and desktop/mobile tracking checks.
- GitHub confirmed main contained all 12 feature heads, the revert PRs were closed without merging and no PRs remained open. These tests exercised local stores and mock transports. Hosting configuration, merchant API access and production deployment remain separate.

The [integration handover](handover/20261204-existing-branch-integration.md) includes commands and the PR mapping.

## TEST-20261204-009 / WC-012

The pre-change ./scripts/test-hpos.ps1 -Tracking baseline exited 0. The WC-012 source passed ./scripts/test-hpos.ps1 -Courier, -Polling, -Tracking and -Bookings in separate disposable MariaDB/HPOS fixtures. PHP 8.3.37, WordPress 7.1.5, WooCommerce 11.3.1, MariaDB 11.4.9. The final polling, private HTTP and staff runs each exited 0. PHP syntax passed throughout the change. The new polling fixture installed real v3 code before migration and verified existing access digests, carrier receipts, history watermarks, observations and repeated schema installs.

A real Action Scheduler job applied duplicate and unordered mixed-ID history, and a current status with receipt time. The busy account lock test used a second process. Two independent poll invocations then produced one eligible read per parcel with no duplicate rows. Other cases covered account Retry-After, failure backoff, preserved stale content, unknown review, a late scan, conflicting IDs and atomic rollback, wrong invoice, oversized snapshot, active/held limits, the five-parcel batch, terminal conflict and closure. HTTP checks observed zero jobs from an unauthorized view and a single wake from two authorized views. Staff form checks covered role and nonce denial and a permitted refresh. Booking regression retained 11 expected invoices. No provider traffic or changes to Woo payment or inventory were involved.

## TEST-20261204-010 · WC-015

Windows local demo on port 8895, Chrome at 1440×950 and 390×844, temporary MariaDB HPOS fixture and offline loopback nginx 1.30.8. Exit 0 for these checks.

- `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Pages` exercised core COD/HPOS and verified seven unique draft pages, preserving editorial changes and publication state on rerun, refusing an unrelated slug and disabling optional attribution.
- `node tests/storefront-preview.cjs --brand`, `--catalog` and `--pages` passed the warm orange branding at both sizes, responsive catalog filters at 320/390/768/1440, bilingual returns and a true 404 with search/category recovery. Checked all seven readable URLs with anonymous HTTP GET. Repeated `wp stockifybd pages setup --local-preview` returned seven.
- `python tests/store-errors.py .local/wc015-nginx/nginx-1.30.8/nginx.exe` produced 403, 429, 500 and 503 with the branded HTML, original status, noindex and no-store. First test fixture lacked the Windows nginx temp directory; added it and reran successfully. The customer 404 comes from WordPress.
- `node tests/storefront-preview.cjs --performance` sampled three mobile navigations per version with browser caches disabled and cookies cleared. Baseline load 2234/1463/1327 ms, final 1475/989/1073 ms. Median TTFB 1232 to 948 ms. Median resource entries 21 to 17 and total transferred bytes including HTML 608571 to 505268. No network throttling. These are local page-load measurements.
- A separate loopback PHP worker using the launcher flags took 1834 ms for its warm-up. Three subsequent anonymous HTML first-byte timings were 309/255/267 ms, compared with 891/875/813 ms on the existing process. The warm-up uses a normal home request. The owner's running demo was left available. Representative hosting, network conditions and field Core Web Vitals are pending.

## TEST-20261206-001 · WC-030

Local Windows demo on 127.0.0.1:8895, installed Chrome using project-owned browser profiles, WooCommerce 11.3.1, PHP 8.3.37. Existing `node tests/storefront-preview.cjs --catalog` baseline passed. The seeded AirPods demo page was the first product link on the local homepage.

- `node tests/storefront-preview.cjs --product-review --baseline` on the previous theme recorded title y=560, price y=612 and Add to cart y=763 at 390×844. On the final theme these were 186, 226 and 582. The final page fit 320, 390, 768 and 1440 px. Timing and byte snapshots vary with the catalog's related products and local server. They are not a field benchmark.
- PowerShell: `$env:SBD_VARIABLE_URL='http://127.0.0.1:8895/?product=xiaomi-sound-play-bluetooth-speaker'`, then `node tests/storefront-preview.cjs --product-review`. Exit 0. Verified native variation selection, tap-to-enlarge and close, touch hover-lens suppression, Shop breadcrumb, delivery disclosure, positive add notice, cart quantity, guest COD checkout and Back to cart. Reduced-motion preference was enabled for the variation and cart-to-checkout flow. No order was submitted.
- `node tests/storefront-preview.cjs --checkout` passed 64 districts and the update to ৳70 inside Dhaka and ৳130 outside using English and Bangla sample addresses. `node tests/storefront-preview.cjs --catalog` passed responsive navigation and filters, keyboard recovery, sorting, exact SKU lookup and the no-script fallback. Both exited 0.
- `node --check tests/product-review.cjs`, PHP lint on theme functions.php, header.php and woocommerce.php, and `git diff --check` passed. Screens were visually reviewed. Physical phone, Safari, production hosting and transaction processing were outside this theme run.

## TEST-20261206-002 · WC-014

Local disposable MariaDB, Woo HPOS, mock-only courier and synthetic BDT data. Default guest COD checks also passed. Exact commands on Windows from the StockifyBD repository:

- `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Finance`. The suite loaded the archived WC-012 v4 installer, saved its four courier tables, applied v5 twice and restored the v4 tables under a disposable prefix. Checksums and the original table shape matched. The finance capability denied fulfillment and reporting users. The first concurrent HTTP test reused a nonce across two separate staff logins and correctly received 403. The final run obtained a form nonce for each login.
- The delivered fixture matched ৳1,070.50 collected, ৳70.00 in example fees and a ৳1,000.50 payout. Two finance workers submitting the same evidence recorded one revision. An outdated conflicting form and a reused batch/line allocation for another parcel were rejected. A refusal recorded zero collection, a ৳130.00 fee and a confirmed ৳130.00 debit. A later mock return did not change the ledger. Recording and replaying the physical inspection did not restock. One partial-delivery fixture flagged collection, payout and fee discrepancies and preserved the correction history. All three Woo orders stayed unpaid and on hold. Stock-counted units stayed at 17 after dispatch; the sourced product retained its undefined quantity. Source-to-order confirmation without the staff verification failed, and changing the sourced quantity stopped booking.
- `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Polling` passed before and after the change. It checked true v3 migration, duplicate observations and history, action scheduling, overlapping workers, backoff and terminal events. `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Courier` verified the earlier mock adapter and receipt workflow.
- PHP lint passed on the commerce and courier plugins and finance fixture. Python syntax and Git whitespace checks passed. Tests used local HTTP only. No actual booking, return pickup or bank settlement was performed. The reviewed revisions and real-host payout contract still require integration and staging approval.

## TEST-20261206-003 · WC-031

On the loopback WordPress demo, run `& .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/product-formatting.php`. Ten read-only checks cover the previous literal-tag display, English/Bangla emphasis and lists through both Woo descriptions, a double-encoded variation, an intentional code example, comparison signs, a numeric-entity table, link attributes, an external image and a pasted document. The test temporarily removes the display filter in its own process to reproduce the baseline. PHP lint passed for the plugin and fixture. An anonymous GET of the KZ AZ09 Pro product returned HTTP 200 and the parsed description contained headings, list items and strong emphasis with no corresponding literal tags in its visible text.

## TEST-20261206-004 · Integrated main candidate

The two pending feature tips were nested. Tested the combined tip 9ff9d8b with WordPress, WooCommerce, the custom plugins and theme. Each HPOS invocation used its own disposable loopback MariaDB and blocked external HTTP and mail. From the repository root:

- Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1` with each flag group separately: `-Finance -Pages`, `-Polling`, `-Courier`, `-Staff -Bookings -CheckoutRace`, and `-Tracking`. All exited 0. Coverage includes delivered and refused settlements, replayed corrections, source confirmation, private guest and account access, booking ambiguity, last-unit contention, cancellation and restocking.
- Run `node tests/storefront-preview.cjs` separately with `--product-review`, `--checkout`, `--pages`, `--catalog` and `--brand` against the existing loopback demo. Set SBD_VARIABLE_URL to its Xiaomi Sound Play variable product. All returned 0.
- Run `& .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/product-formatting.php` and `python tests/store-errors.py .local/wc015-nginx/nginx-1.30.8/nginx.exe`. The ten formatting checks and four real HTTP error statuses passed.
- `python tests/verify-local-catalog.py` compared 9,404 products and 294 variations, finding zero differences against the import. Of those records, 9,688 have undefined stock and 120 had no source photo link. The first restricted read could not open SQLite; rerunning with local database access succeeded.
- `git diff --check origin/main..9ff9d8b` returned 0. This is local synthetic transaction evidence. Production hosting, real courier activity and real payouts were outside the run.

## TEST-20261206-005 · WC-016

Checked the StockifyBD commerce plugin 0.8.0, WordPress 7.1.5, WooCommerce 11.3.1 and PHP 8.3.37 on Windows. Main integration was complete before branching. Final implementation at a92be80 (initial feature 3c72cf2). All functional fixture traffic was loopback. The public-mode HTTP test uses a fresh synthetic database, a temporary fixture-only configuration, blocked outbound HTTP/mail and no courier plugin. Separate tracking tests use the mock courier.

- Baseline on 8895: the shop had zero canonicals, a product had one Woo Product node, and the home, shop and product had no Open Graph title. WP-CLI plugin inventory showed no separate active SEO plugin. The SQLite demo's courier plugin is inactive.
- Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Seo`. Verified native HPOS guest COD and purchase totals, merchant post/term save controls and invalid-input/permission handling, local noindex and disabled sitemap, and real public-mode HTML/XML on the synthetic store. Coverage includes canonical and social output, Bangla text, native image alt, one Product and one BreadcrumbList, sourced/counted/sold-out inventory, actual sale price/expiry, Article and Organization, aliases, noindex pages, search, filters, sorting, private Woo endpoints, both permalink modes and page-two pagination. Read the entire small fixture sitemap and checked unique membership, redirects after two successive page renames and a term rename, and true missing pages. Verified that a missing URL creates no negative option-cache entry. Verified an opt-in daily event executes one batch and can be removed. Final exit 0.
- The first pretty-link run compared a fresh HTTP brand URL with an expected plain URL produced by the CLI process that changed the permalink setting. The test now boots a new process after switching structures. An intermediate run had copied the previous plugin before the scheduler test was added and reported a missing diagnostic key. The clean final run tested matching code and fixtures. The earlier WC-011 regression expected local WordPress to publish sitemap XML after enabling Reading visibility. It now asserts HTTP 404 in local mode and separately inspects the real native provider with the courier enabled to confirm that tracking and receipt URLs stay out.
- Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Tracking`. Exit 0 on the final commerce code with the mock courier. Covered private receipt exchange, scoped cookies, account ownership, status-only history, order reassignment, stale access and desktop/mobile tracking. No live courier requests.
- Against the full local catalog, set SBD_VARIABLE_URL to the Xiaomi Sound Play product and run `node tests/storefront-preview.cjs` separately with `--product-review`, `--checkout`, `--catalog` and `--pages`. All exited 0. Product screens fit 320, 390, 768 and 1440 px, guest checkout retained 64 districts, category/brand navigation worked, and real 404 and policy pages passed.
- Run `wp stockifybd seo audit --limit=25` and `wp stockifybd seo audit --type=product_brand --limit=10` with the bundled WP-CLI against the loopback demo. The first sample flagged three duplicate description entries and 22 primary images missing alt text. All ten brand entries used a fallback description. No active scheduler on that demo; the on/off test was in the disposable store. Checked the assigned cart/checkout/account and the legacy Woo block pages 6 and 7 through HTTP. None emitted a canonical or Open Graph title. The local sitemap returned HTTP 404 as intended.
- PHP syntax checks passed for all eight changed PHP files, Python AST parsing passed for both HTTP fixtures, and `git diff --cached --check` passed. Public hosting, Search Console, search rankings, merchant listings, actual AI citations and a live courier were outside the test scope.

## TEST-20261206-006 · WC-032

The read-only catalog audit and browser shopping suite passed on port 8895. The first browser run queried the document body mid-navigation; the rerun waited for the document and passed. See the [audit and reproduction commands](handover/WC-032-shopping.md).

WC-032 checkpoint: full preview-prefix comparison 6,506 before and 2 after. Signed-in dashboard and category visibility passed on both viewports. Remaining stock-race outcomes will follow.

WC-032 final verification, 7 December 2026. The combined -Shopping -CheckoutRace fixture exited 0. Counted last-item and variation races each produced one on-hold order. Duplicate submissions produced one order and one stock deduction. Two sourced orders remained valid with undefined stock. Cancellations restored counted stock exactly once. The final --shopping browser run also exited 0 after the mobile sale-price correction at d9dc203. Actual screenshots are linked in the handover. Rechecked /shop/ on the local demo, HTTP 200.

## TEST-20261207-001 · WC-017

The local HPOS media suite and catalog comparison exited 0. The first importer regression failed because system Python lacked Pillow. The installed bundled Python with Pillow 13 reproduced a concurrent duplicate write on Windows. Six runs after the fix passed using generated image bytes and mocked HTTP. The responsive product check passed at 320, 390, 768 and 1440 px. The CLI confirmed its 95% stop exit code, audit read-only output and a shard dry run. [Exact commands, measurements and test limits](handover/20261207-WC-017-media-budget.md).

## TEST-20261207-002 · WC-018

The combined offline claims and finance run and the final standalone claims run both exited 0. Delivered payout BDT 1,000.50 and refused debit BDT 130.00 appeared in the finance view. Defect replacement, unopened return, stale/duplicate handling, photo permissions, erasure and unchanged sourced stock passed. [WC-018 handover](handover/WC-018-returns-and-finance.md) contains commands, versions and evidence limits.

## TEST-20261207-003 · WC-019

Plain HPOS baseline and three offline marketing runs exited 0. The final run also verified the 44-pixel minimum button height at both widths. The mock used unpaid guest COD orders. Coverage included withdrawal during an active lease, disabled mode, campaign attribution, stable deduplication, privacy export and erasure, restore checksums and two viewport captures. No live destination was configured. [WC-019 handover](handover/WC-019-consent-and-attribution.md).

WC-020 confirmation slice at aa031e9. The offline -Marketing suite exited 0. See [fixture outcomes and remaining scope](handover/WC-020-meta-mock.md).

## TEST-WC020-002 · Local browser/server event parity

The initial extended run missed the browser events. Enabled the DevTools Page domain before installing the listener. The final -Marketing run exited 0. It covered parent and variation IDs, denied and renewed consent, no private-page scripts, stable IDs, retries, surfaced Purchase once through mock courier delivery, and v1 upgrade plus restore checksums. [Commands and evidence](handover/WC-020-meta-mock.md).

## TEST-WC021-001 · Local feed

The read-only full-catalog audit parsed 8,254 items, 278 variations and 7,455 sourced offers. The original baseline audit needed permission to read the local SQLite database and then passed. The disposable -Feed tests compared actual ViewContent, AddToCart and Purchase IDs, exercised sale prices, exclusions and interruptions, and regenerated the same file. [WC-021 handover](handover/WC-021-catalog-feed.md).

## TEST-WC022-001 · Two guest sessions and catalog freshness

Local -CachePolicy -Claims -Staff passed. Six mobile cold browser-cache loads across baseline and final measurements transferred the same bytes and request count. [Exact commands and measurements](handover/WC-022-cache-and-performance.md).

## TEST-WC023-001 · Isolated database and files restore

The -Recovery harness exited 0. It restored 69 checked files, two unpaid orders and the mock ledgers in 50.2 seconds. A named cron heartbeat ran once and the repeated ledger comparison passed. [Exact command and scope](handover/WC-023-offline-recovery.md).

## TEST-WC024-001 · Original export and URL mapping

All 9,698 source IDs, destination IDs and stock settings reconciled. Sample local HTTP product destinations passed. One parent/variation public URL is shared. No original permalinks were supplied. [Commands and counts](handover/WC-024-local-catalog-migration.md).

## TEST-WC025-001 · Offline review package

The first build caught a Windows line-ending discrepancy. Both corrected builds passed file-by-file Git blob checks with identical checksums. A secondary image lint initially lacked Pillow in the default interpreter. [Review package](handover/WC-025-release-readiness.md).

TEST-WC025-002 · The package smoke check uses the existing portable PHP GD extension, requiring no Pillow install. After obtaining read access to the ignored local artifact, all 50 PHP files, three JavaScript files and three PNGs passed. Exit 0.

TEST-WC015-AVAILABILITY · -Pages passed on fresh MariaDB/HPOS. Four local demo previews matched the original hashes, updated, returned the new copy on HTTP and then reported already current. [Commands](handover/WC-015-availability-callback.md).

TEST-WC021-002 · Baseline 1 mismatch in 278 variation URLs. Following the fix, 277/277 matched. Full XML audit and disposable -Feed suite passed, including the no-attribute regression. [Commands](handover/WC-021-catalog-feed.md).

TEST-WC023-002 · python tests/catalog-media-recovery.py exited 0. Every restored WebP matched its original import digest. Backup 206.9 s; extraction and verification 251.2 s. [Details](handover/WC-023-offline-recovery.md).

TEST-WC022-002 · Bundled -Feed -NginxCacheTest passed two isolated guests, current prices/stock, private responses and HTTP 304 for a content-addressed photo. [Command and scope](handover/WC-022-cache-and-performance.md).

TEST-WC024-002 / TEST-WC023-003 · Full staged product CSV imported, resumed, rerun and restored successfully. All 9,698 items and both mock orders reconciled. [Reproduction and cutoff evidence](handover/WC-024-local-catalog-migration.md).

TEST-WC033-001 · Desktop/mobile visits, reloads, complete card rendering, mobile cart and no-script prices passed. [Results and timings](handover/WC-033-home-collection.md).

TEST-WC033-002 · Chrome preserved product links after an interrupted batch, retry restored the selected cards, mobile cart worked and script-disabled navigation reached 100 distinct fully priced products. Exit 0. TEST-WC025-002 · Two builds of the homepage candidate produced the same SHA-256 and the package verification passed. [Bundle evidence](handover/WC-025-release-readiness.md).

TEST-WC025-003 · Combined candidate finance test stopped at the archived schema installer after the other suites had installed the current schema. Earlier packaged staff, claims, feed and proxy assertions passed. Run the legacy upgrade in its own disposable database. [Handover](handover/WC-025-release-readiness.md).

TEST-WC025-004 · Fresh packaged finance upgrade and homepage eligibility passed with exit 0. Staff and finance screens showed the correct mock delivered and refused outcomes, and repeat operations preserved ledger and stock. [Command and results](handover/WC-025-release-readiness.md).

TEST-WC016-004 · The final 218 brand archives returned their saved English and Bangla descriptions, canonical and local noindex. Ten sample collections passed desktop and mobile layout and link checks. [Commands and results](handover/WC-016-collection-descriptions.md).

TEST-WC025-005 · Packaged private tracking, COD checkout concurrency and courier polling passed from 6a48571 in two isolated MariaDB fixtures. [Evidence](handover/WC-025-release-readiness.md).

TEST-WC016-005 · The disposable -CollectionDescriptions run verified 223 native terms after dry-run, apply and repeat, including preservation of one prior Bangla merchant edit. The three manufacturer links also passed a separate HTTP check on the original local preview. TEST-WC025-006 · The packaged mock staff booking test passed on 11 distinct invoices.

TEST-WC016-006 · The independent offline -Seo suite exited 0. Public-mode brand controls, sourced product offers, private and filtered routes, search metadata, native sitemap, redirects and scheduled audits passed.

TEST-WC013-001 · The supplied booking example passed required-field checks. Both supplied community webhook payloads were classified as unverified. Synthetic REST checks passed including identity mismatches, history duplicates, approval-pending and return-progress cases. [Scope and command](handover/WC-013-merchant-guides.md).

TEST-WC024-003 · Local retailer rename verified against every backed-up field, all 6,776 listings. All 6,496 previously detected six-month service warranties remain. Full 9,698-record catalog reconciliation passed. [Commands and backup](handover/WC-024-retailer-name.md).

TEST-WC023-004 · -BundleCommit fdd8291 -Recovery and -BundleCommit fdd8291 -EncryptedRecovery each exited 0. The encrypted run rejected an unrelated key and a modified envelope and recovered both synthetic COD orders and 77 verified files. [Evidence](handover/WC-023-offline-recovery.md).

TEST-WC023-005 · The encrypted drill with the editorial fixture exited 0. The recovered brand description, warranty, manufacturer reference and original order state matched the snapshot. Later order and brand edits remained only on the source.

TEST-WC024-004 · The packaged -RetailerRollback fixture exited 0. It rejected a damaged ledger, preserved a later merchant edit at listing 52, kept the completed 50-row batch, reversed the partial next batch and passed retry, repeat and reapply on 53 synthetic listings. [Command and observations](handover/WC-024-retailer-name.md).

TEST-WC023-006 · `python tests/catalog-media-recovery.py --encrypted` exited 0. All 20,355 catalog photos matched their original import digests after authenticated recovery. Wrong key and altered envelope were rejected. [Full results and timings](handover/WC-023-offline-recovery.md).

TEST-WC023-007 · `scripts/test-hpos.ps1 -BundleCommit fdd8291 -EncryptedRecovery -CatalogMigration` exited 0. Both COD orders, shipment states, the backup cutoff and all 9,698 products and variations matched, including catalog copy, prices and inventory. [Sizes, signatures and command](handover/WC-023-offline-recovery.md).

TEST-WC025-007 · Two builds of the pushed 10d887c candidate matched. All 65 runtime files matched the previous recovery-tested bundle byte for byte. PHP, JavaScript and PNG checks exited 0. [Commands and digest](handover/WC-025-release-readiness.md).

TEST-WC021-004 · The complete private corrections report and editor links matched the 9,628 published records. Desktop and mobile filtering passed. [Commands and totals](handover/WC-021-catalog-feed.md).

TEST-WC021-005 · The initial `scripts/test-hpos.ps1 -Feed` correction regression passed. A synthetic sourced item with a verified exact MPN moved from the report into the feed with undefined inventory. A variation kept its own GTIN and omitted the parent’s family-level MPN. The report and XML survived lock contention and interruption. The real feed still contains 8,253 offers and all 277 variation links matched ViewContent. The subsequent private brand filter showed 171 suggestions on desktop and mobile.

TEST-WC021-006 · `scripts/test-hpos.ps1 -CampaignReport` exited 0. Normal staff HTTP logins exercised the dashboard, including a role upgrade, both attribution views, adjusted confirmation value, unassigned orders, refusal of consent, expiry and withdrawal. [Numbers and evidence](handover/WC-021-campaign-order-dashboard.md).

TEST-WC021-007 · The previous 46a1612 package failed the overlapping-variation assertion as expected. The corrected disposable HPOS run exited 0. [Scope and commands](handover/WC-021-catalog-feed.md).

TEST-WC021-008 · The packaged 3a31d41 matcher fixture exited 0, including the two-attribute case. The full catalog regenerated with 8,253 offers, 7,454 sourced offers and 277 working variation links. The private correction report still contained 1,252 rows and 171 title-based brand hints. The combined admin browser run on the earlier 46a1612 package stopped before editing a synthetic item because WordPress assigns unique suffixes to checkbox IDs. The test selector now uses the brand field name and verified term ID. A combined repeat on the 3a31d41 package is the pending acceptance check.

TEST-WC021-008 follow-up · The first repeat on the 3a31d41 package found the brand checkbox, opened the expected synthetic product, then exited 1 while waiting for a saved brand on the browser return page. This combined run cannot count as a pass. The independent dashboard, variant and full catalog tests passed. Continue by checking the native edit submission and reading the saved brand from a fresh product request.

WC-021 editor resume (9 December). The previous combined run reached a fresh editor response without the assigned brand. The test now reads the form action attribute, checks the exact loopback post.php destination and editpost operation, then verifies the saved Woo item in a fresh request. Node syntax passed. The packaged rerun is pending.

TEST-WC021-009 · On 9 December 2026, powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit 3a31d41 -Feed -CampaignReport -VariationLinks exited 0. The shop-manager form submitted to the loopback post.php endpoint and the fresh editor retained Fixture Audio. The regenerated report omitted both corrected synthetic listings. The XML contained the branded item at BDT 199 with source_after_order and the other item with its exact MPN. Desktop/mobile campaign reporting, consent withdrawal, COD, mock event ID parity, and unique/ambiguous variation cases passed together.

TEST-WC023-008 · 9 December 2026 · Codex · `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit b2c285c -EncryptedRecovery` exited 0. The isolated MariaDB and HPOS run verified the 66-file release, rejected an unrelated key and corrupt ciphertext, decrypted a 389,047-byte envelope and restored 78 verified files and 179,336 bytes of SQL in 50.6 seconds. All nine roles matched their campaign permissions at cutoff. The later content-role revocation, order and edits remained on the source. Both unpaid COD orders retained their mock ledgers and the scheduled heartbeat ran once. Live integrations were off. The drill used synthetic records and local storage. PHP lint and Python syntax checks passed.

WC-022 campaign cache test, first attempt on 9 December 2026. The packaged HPOS and consent checks passed up to the campaign dashboard. A test variable for mock event options shadowed the command-line options, causing an AttributeError before the proxy checks. Corrected the test to store the proxy path separately.

TEST-WC022-003 · 9 December 2026 · Codex · Packaged commit fe33649, disposable WooCommerce HPOS and local Nginx 1.30.8. `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit fe33649 -CampaignReport -NginxCacheTest .local/wc015-nginx/nginx-1.30.8/nginx.exe` exited 0 on the corrected run. Reporting, support, guest and reporting requests to the same populated report received 200/403/302/200 with private, no-store throughout. The guest redirect pointed to wp-login.php. Both reporting visits returned the fixture totals, including BDT 2,140 placed and BDT 1,020 confirmed in the named campaign. Support and guest responses contained no report. The run also passed independent carts, price and availability changes, static image 304, consent withdrawal and mock event deduplication. Separate `python -B tests/review-bundle.py StockifyBD-fe33649da73b.zip` passed for 52 PHP files, four JavaScript files and three PNGs. The first ZIP read required permission to access the private local artifact. [Reproduction and hosting limits](handover/WC-022-cache-and-performance.md).

TEST-WC033-003 · 9 December 2026 · Codex · `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit 100bd2f -HomeCollection -NginxCacheTest .local/wc015-nginx/nginx-1.30.8/nginx.exe` exited 0. The 66-file release package verified against Git, SHA-256 `0590bf496307b5969b81fa06ce2e77708f133b465791f4fdebea695f8b872fef`. A local guest reused the same homepage batch URL across staff edits. The response went from 12 cards to 10 with the correct order, then to empty. A source-after-order product with no inventory count went into the same guest cart at the updated BDT 715 price. The run also passed COD checkout, two-cart isolation, catalog freshness and the static image 304 check. PHP, Python and PowerShell syntax checks passed. An intermediate run lost its command session before reporting the cart result. The subsequent fresh run completed with exit 0 and the stopped temporary store was cleaned up. [Test setup](handover/WC-033-home-collection.md#catalog-edits-while-a-shopper-has-the-homepage-open).

TEST-WC032-004 · The old c0c3aa5 package returned zero suggestions for a partial variation SKU. The first updated run exposed a hidden parent on exact SKU lookup. After changing the exact query to preserve Woo visibility, the local -Shopping run passed inside the combined gallery and cache test on 10 December 2026. Covered English and Bangla digits, multiple sibling matches, disabled options, hidden parents, stock visibility on/off, and the desktop and mobile See all results link. PHP and Node syntax checks passed.

TEST-WC025-008 · 10 December 2026 · `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit be27bd5 -Shopping -Bookings -Staff -CheckoutRace` exited 0. HPOS guest COD, role isolation, manual-order replay, sourcing and packing, search on two viewports, 11 unique mock invoices, worker-crash recovery, duplicate COD, last-unit contention, variation stock and cancellation/restocking passed. The two sourced-item orders retained undefined inventory. `python -B tests/review-bundle.py StockifyBD-be27bd5110b2.zip` exited 0. See the [integration handover](handover/20261210-WC-025-integration.md).

TEST-WC025-009 · 10 December 2026 · `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit be27bd5 -ReadmeGallery` and `node tests/storefront-preview.cjs --readme-search` exited 0. The latter ran against the local demo with a fresh guest basket. The first block-cart capture showed its loading placeholder. The final capture waited for the actual product name in both legacy layouts. All 61 referenced WebP files were checked, totaling 2,168,690 bytes. Verified file targets in the README and the linked development guide. Draft policies stayed unpublished, closed revert branches were preserved and the fixtures used no live courier connection.


## TEST-WC034-001 · Search visibility and shopper accessibility · 10 December 2026

On main 374dc19, `python -X utf8 tests/catalog-discovery-audit.py` exited 0 for 9,334 parent products. Supplementary read-only catalog queries counted 1,439 published products with only the Uncategorized assignment and verified the Noise term on the sampled 1MORE item. HTTP returned the Hostinger parked page on the public apex. HTTPS failed TLS negotiation from the test host. No changes were made to hosting.

Started the prepared loopback demo with `scripts/serve-demo.ps1`. From a clean Chrome profile, ran axe-core 4.14.1 with WCAG 2 A/AA, 2.1 A/AA, 2.2 AA and best-practice rules. The temporary Playwright commands were `node $env:TEMP/stockify-store-audit/scan.cjs` and `node $env:TEMP/stockify-store-audit/interactions.cjs`. Browser routes, viewports and observed output are in the [audit report](handover/20261210-WC-034-search-accessibility-audit.md). The 11 page/viewport combinations returned HTTP 200 and local noindex. Five archive/search views had an axe WCAG 1.4.1 finding. The keyboard run verified the skip link, six search suggestions plus all results, and native filter open/close with focus restoration. The open dialog received focus on Close, and Escape returned to Filters. Reverse tab at the start briefly left document focus on body in headless Chrome, then re-entered the dialog at Apply filters. No full screen-reader test was performed. The initial homepage probe timed out during warm-up. Subsequent browser requests succeeded.

Two runs of `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit 374dc19 -Seo` exited 1 before SEO assertions, because the combined package installs the courier directory and tests/seo-discovery.py:19 requires its absence. The documented source-only command `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Seo` then exited 0. It passed local/public metadata, sourced offers, private and filtered exclusions, sitemap entries, page-two canonical, single-hop aliases, 404 diagnostics and the scheduled audit off switch. Mock HTTP and mail guards remained active. This verifies the supported isolated fixture. The package-wide command and production host were not certified by this run.

## TEST-WC035-001 · Catalog corrections and archive accessibility

10 December 2026 · Codex · `fix/WC-035-catalog-discovery` based on `ce68f82`. Windows local preview at 127.0.0.1:8895, WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.3.37 and SQLite. Tests used the existing authorized local catalog and isolated snapshot copies. Chrome used loopback pages. No order, booking, payment or external feed submission was performed.

- **Catalog and merchandising.** The [handover](handover/20261210-WC-035-catalog-discovery.md#reproduce-on-a-local-copy) lists the exact WP-CLI and Python commands. Applying the final manifest to the clean pre-change copy produced 2,327 changes, 68 new terms, eight metadata updates, four primary photos and zero conflicts. Repeating apply and check on the local shop produced zero pending changes and 2,327 current assignments. All 9,698 imported source rows reconciled with zero differences to expected product/variation details and reviewed exceptions. The snapshot comparison matched all 60,046 SKU, price and inventory metadata rows. Across 9,334 published products, zero had no category and zero retained Uncategorized.
- **Manufacturer and power-bank outputs.** `eval-file tests/local-reviewed-catalog.php` passed against both the local catalog and a clean corrected copy. Feed rows for the 1MORE ComfoBuds Mini and NoiseFit Halo 3 kept distinct manufacturers and sourced availability. The 1MORE product page also rendered `brand.name=1MORE`, `SKU-75461`, its local photo and a BDT offer. Both legacy power-bank URLs returned 200, linked to the 882-product archive and specified its URL as canonical. The taxonomy sitemap query selected only the preferred term. The test also verified explicit editor language tags and inline markup.
- **Archives and navigation.** `python -X utf8 tests/local-brand-pages.py` passed all 265 active brand URLs, covering actual visible bilingual text, language of each Bangla passage, one H1, canonical and local noindex. `node tests/storefront-preview.cjs --category-guides` passed desktop and mobile, including 10 representative guides, both older power-bank URLs, pagination, visible breadcrumb underlines and viewport fit. `--catalog` passed 320, 390, 768 and 1,440 CSS pixels, category and brand filtering, sorting, Bangla budget, SKU search and the no-script fallback. The keyboard test verified both directions around the mobile filter and focus return on Escape.
- **Accessibility.** `node tests/local-storefront-accessibility.cjs` used the local QA packages, Playwright Core 1.65.2 and axe-core 4.14.1. All 11 page/viewport combinations and the visibly open mobile filter dialog completed with zero reported violations. Rules covered WCAG A/AA through 2.2 and axe best practices. The separate 320px check reached main from the skip link, traversed the filter, selected a live search suggestion by keyboard and found no horizontal overflow on six routes.
- **Rollback and conflict.** SQLite's online backup API copied the existing database. For rehearsal, WP-CLI `--require=.local/wc035/force-replay.php` forced `FQDB` to `.local/wc035/clean-replay.sqlite` and checked a marker inserted only in the copy. From the original data, `eval-file scripts/correct-local-catalog.php apply` and `rollback` each changed 2,327 assignments, eight metadata values and four primary photos. The restored copy matched all 20,491 original brand/category relationships, linked primary images, relevant SEO fields and photo alts. The journal was empty. A second isolated copy used `--require=.local/wc035/force-fixture.php`. After restoring the snapshot and simulating a later brand edit for export 75461, replay changed 2,326 rows and preserved that edit. The final guard reported one conflict and returned exit 1 as expected. The demo product retained 1MORE.
- **Findings during verification.** Initial runs found a duplicated accessible name on a linked thumbnail and a reverse-Tab focus escape from the filter. Both were fixed and retested. An intermediate PHP namespace typo interrupted an archive run, an earlier keyboard exploration timed out while sharing the demo server and the old catalog smoke test looked for the retired Shop button and query-string taxonomy URLs. Corrected the typo and obsolete selectors, then reran the final tests successfully. Public indexing, hosted performance, screen-reader speech output and additional editorial coverage remain outside the local evidence.

## TEST-WC035-002 · Exact-model follow-up

10 December 2026 · Local SQLite demo, PHP/WP-CLI, branch fix/WC-035-catalog-discovery from 2d1138c. Read-only public source checks were separate from local app and database testing.

- The [handover](handover/20261210-WC-035-exact-models.md#reproduce) contains the replay commands. The upgrade dry-run and apply each reported six manufacturer changes, five new brand terms, three primary photos, three alt text changes and zero conflicts. A repeated check reported no pending changes or conflicts. Only two new attachments were needed.
- Through WooCommerce, all 36 brand decisions and all eight reviewed photo records matched. Full export reconciliation passed for 9,698 rows. Comparing the preview with the pre-follow-up SQLite snapshot found six added brand relationships, no removed relationships, and identical category, tag and product type assignments. All 65,659 price, SKU, inventory and gallery metadata rows matched.
- All nine changed product URLs returned 200. The six products reported their exact brand display names in Product structured data. The three changed photo URLs returned 200; their content hashes, detail-image alt descriptions and structured-data image URLs matched. The catalog audit reported 9,334 published parents and zero missing primary photos, with 270 active brands and zero missing brand descriptions.
- A rollback rehearsal used the offline clone with FQDB forced to .local/wc035-followup/rehearsal-followup.sqlite and a fixture-only marker. The original full-ticket rollback restored 2,327 assignments, seven primary photos and eleven metadata values. The complete replay then reapplied 2,327 assignments, seven photos and eleven metadata values with zero conflicts; the 36-brand and image checks passed again. Files and reusable terms are retained. External integrations and production were outside this run.

## TEST-WC035-003 · Private main integration review

10 December 2026. Reviewed runtime commit `b67efeb` against private main `374dc19`. Later closeout edits affect documentation only.

- `python scripts/build-review-bundle.py b67efeb` and `python tests/review-bundle.py StockifyBD-b67efeba8a82.zip` exited 0. The archive matched all 66 tracked runtime files, 181,498 bytes, SHA-256 `d416149db0ad008c11c654cfe85027ce5c30516f1fba260247db06260493f68a`. Syntax and asset checks covered 52 PHP, four JavaScript and three PNG files.
- `.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/local-reviewed-catalog.php` and `python -X utf8 tests/verify-local-catalog.py` exited 0. Woo matched the six verified brands, 30 empty brand fields, reviewed photos, sourced availability and preferred power-bank archive. The comparison with 9,698 export records found zero differences outside the documented corrections.
- `node tests/local-storefront-accessibility.cjs` exited 0 against the local demo using the existing QA installation. Eleven desktop/mobile URL and viewport combinations and the open mobile filters passed the automated checks. Keyboard focus stayed in the open filter dialog and returned to its trigger on close. Manual screen-reader and real-host performance checks remain open.
- Checked all 30 decision CSV rows against the handover IDs and empty brand fields, all 18 relative project-review links, and all 35 distinct task rows. The decision needs no database write. Local and remote feature ancestry showed only the six deliberately closed revert proposals outside the integration candidate on GitHub.
- `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit b67efeb -CheckoutRace -Staff -Bookings` exited 0 on a disposable local MariaDB fixture. HPOS was authoritative, native guest COD worked, and HTTP and mail were blocked. Staff confirmed a sourced product before packing. Eleven unique mock invoices passed checks for duplicate submissions and recovery after simulated process exits. Two overlapping checkouts accepted one last-unit order, one repeated submission, one last-variation-unit order and two independent sourced orders respectively. Repeated cancellation restored counted stock once and kept sourced stock undefined. The fixture shutdown printed a local MariaDB client TLS warning; the harness exited successfully.
- GitHub reported PR #14 merged into main at `f86cf6a` from `24624d4`. `git diff --exit-code 24624d4 f86cf6a` exited 0; `git diff --exit-code b67efeb 24624d4 -- wordpress scripts tests` also exited 0. GitHub reported no configured PR checks. No hosted storefront, off-host restore, production courier, advertising or payments were exercised.

WC-036 · TEST-WC036-001. Baseline 201 blank, 24 current. Applied 201. Replay had zero pending. The raw-count coverage test passed all 225 categories. Six Chrome viewport/archive checks passed. The pre-edit SQLite comparison confirmed exactly 201 previously blank category descriptions changed. See the handover for commands and the initial parent-count test correction. [Handover](handover/20261210-WC-036-category-guides.md).

TEST-WC037-001. The local importer reported six ready, six updated and zero pending on replay. Chrome checked six detail pages at 390 and 1440 pixels and decorative shop thumbnails at both widths, exit 0. Compared primary-photo gaps with the offline pre-edit snapshot, 9,317 before and 9,311 after. [WC-037 handover](handover/20261210-WC-037-product-image-descriptions.md).

TEST-WC038-001 passed. Ten new primary-image descriptions saved, zero pending on replay. A snapshot comparison verified the exact ten changed alt fields. All 16 reviewed pages passed at both 390 and 1440 pixels, including image decode, accessible name and original file hash. Shop thumbnail checks also passed. [WC-038 handover](handover/20261210-WC-038-smartwatch-photos.md).

TEST-WC039-001 passed. Ten alt fields changed, all 26 reviewed entries current on replay. Chrome verified image loading, original bytes and accessible names at 390 and 1440 pixels. Both shop thumbnail checks passed. [WC-039 handover](handover/20261210-WC-039-smartwatch-photos.md).

TEST-WC040-001 passed. The guarded import updated ten and reported zero pending on replay. Backup comparison confirmed exactly ten changed attachments. All 36 pages passed gallery-image and accessible-name checks at 390 and 1440 pixels, and the shop thumbnail checks passed at both widths. [WC-040 handover](handover/20261210-WC-040-smartwatch-photos.md).

## 2026-12-10 | WC-041 local gallery verification

WordPress reported 0 pending and 1,429 current. SQLite snapshot comparison found exactly 1,394 edited attachments. Both conflict fixtures stopped as expected. Chrome at 390 and 1440 pixels each passed 503 pages and 1,451 featured/gallery placements. The earlier primary-photo verifier found 36 current. All final checks exited 0, with external browser requests blocked. [Commands, initial filesystem failure, screenshots and evidence](handover/20261210-WC-041-smartwatch-gallery.md).

## 2026-12-10 | WC-042 gallery verification

TEST-WC042-001 passed. The local import reported 1,460 current on replay. The snapshot comparison identified exactly the expected 1,458 changes. Local Chrome passed 882 product pages and 1,485 placements at each of 390 and 1440 pixels and matched 1,460 original image digests. [WC-042 handover](handover/20261210-WC-042-power-bank-photos.md).

## 2026-12-10 | WC-043 manager and search diagnostics

TEST-WC043-001 passed. Chrome exercised both staff roles, five collections, pagination and exact SKU lookup (parent, variation and missing) at 390 and 1440 pixels for the manager. Support access and invalid tokens returned 403. Identical review bundle hashes on repeat build. BD, BDT and Bangladesh-only sales/shipping confirmed locally. [WC-043 handover](handover/20261210-WC-043-stockify-manager.md).

## 2026-12-10 | WC-044 Router images

TEST-WC044-001 passed. The local import updated 1,035 attachments and reported zero pending on replay. An independent snapshot comparison found exactly the expected changed IDs and values. Local Chrome passed 458 pages and 1,234 gallery placements at each of 390 and 1440 pixels. Matched 1,035 original image digests. [WC-044 handover](handover/20261210-WC-044-router-photos.md).
