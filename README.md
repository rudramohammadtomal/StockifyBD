# StockifyBD local development

Read AGENTS.md, the master specification, docs/STATUS.md and docs/TASKS.md first. The active documents live at this repository root. WooCommerce_Codex_Project_Kit/ is the original delivery copy. Git tracks this project independently at C:\StockifyBD; the private origin is listed below.

The existing storefront runs at http://127.0.0.1:8895/ with the project-owned classic theme under wordpress/wp-content/themes/stockifybd. On this machine run `& '.\Start StockifyBD.cmd'` from PowerShell if the port is free. Ctrl+C stops a foreground instance. The runtime, demo DB, media and administrator login are local-only. Do not run the legacy .local install/configure scripts over the demo store.

## Discovery commands

From C:\StockifyBD run `git status -sb`, `git remote -v`, `.local/php/php.exe -v`, `.local/php/php.exe -m`, and `.local/php/php.exe .local/wp-cli.phar --info`. See docs/ARCHITECTURE.md for the observed runtime, footprint and verification limits. Do not use these setup commands on a host containing customer data.

## Offline development lab (WC-002)

Use PowerShell 7, Windows x64 and tar.exe. From the repository root run `./scripts/setup-lab.ps1`. Supply the five pinned official artifacts in the ignored .local/ cache first. Their exact local byte hashes are in scripts/offline-packages.json. The archive inputs are WordPress 7.1.5 (wordpress.org), WooCommerce 11.3.1 and SQLite Database Integration 3.1.3 (downloads.wordpress.org), Windows PHP 8.3.37 NTS VS16 x64 (windows.php.net), and WP-CLI 2.12.0 phar (WP-CLI builds). Use the archive filenames from the manifest. Hashes identify the tested inputs; they do not independently authenticate upstream provenance. No downloads occur during setup.

Setup extracts pinned binaries into .local/wc-lab, creates random local keys and a disposable fixture administrator, provisions a dedicated private SQLite database outside its webroot, activates the existing theme and WooCommerce and runs nine smoke assertions. Running it again preserves the fixture DB and reapplies baseline settings. The optional second fixture is `./scripts/setup-lab.ps1 -LabName wc-lab-clean`. Neither command serves a lab or connects to the demo database. For smoke only, run `.local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/local-smoke.php`.

Lint in PowerShell with `Get-ChildItem scripts,tests,wordpress/wp-content/themes/stockifybd,wordpress/wp-content/mu-plugins -Recurse -Filter *.php | ForEach-Object { & .local/php/php.exe -l $_.FullName; if ($LASTEXITCODE) { throw 'Lint failed' } }`. The local guard intercepts WordPress HTTP and mail; direct sockets or browser scripts are outside those hooks. Keep future provider adapters on WordPress HTTP and explicit mock transports. Release packaging must exclude the local MU guard, lab config, archives, DB, logs and development credentials.

## WC-003 commerce baseline

Private origin: https://github.com/rudramohammadtomal/StockifyBD. The existing ticket branches through WC-011 and WC-029 were integrated into main. Begin future tickets from main. See docs/STATUS.md for the current handover. Runtime packages, DBs, credentials and uploads stay local.

Windows PowerShell 7: run ./scripts/setup-lab.ps1 first. Obtain the official portable ZIP from https://archive.mariadb.org/mariadb-11.4.9/winx64-packages/mariadb-11.4.9-winx64.zip into .local/mariadb-11.4.9-winx64.zip. Check (Get-FileHash .local/mariadb-11.4.9-winx64.zip).Hash against 802F9F40A9DCA774A3BA62F39C21093942954F178D6D7D458DC51453929BCDDA before running tar.exe -xf .local/mariadb-11.4.9-winx64.zip -C .local. Run ./scripts/test-hpos.ps1 from the root. It provisions a disposable loopback-only MariaDB, synthetic order and dedicated WP installation, then stops its process and removes its own fixture. No Windows service. Use this pinned binary for reproducing the fixture only; production version selection is separate.

The local demo uses stockifybd-commerce and the classic shortcodes. Local provisioning command after plugin activation: .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/configure-local-cod.php. This may create pages and enable COD/guest checkout; it is intended only for a guarded local development site. The demo's original page IDs are retained under stockifybd_before_classic_cart and stockifybd_before_classic_checkout. To revert in Woo settings, reselect the original pages and restore the prior COD/guest settings. No order schema migration is performed by the plugin.

## WC-004 storefront editing and local previews

Open Pages → Everyday tech essentials. Edit the page title, excerpt, featured image and content blocks. The Woo products shortcode updates prices from the catalog. Manage navigation under Appearance → Menus. To reproduce on the existing demo, run .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-storefront.php. The scoped seed targets the three synthetic SKUs and the exact local demo origin. Then run node tests/storefront-preview.cjs with the loopback site running, Node and Windows Chrome installed. Outputs are screenshots/wc004-{home,shop,category,brand,product}-{desktop,mobile}.png.

## WC-005 catalog search

Edit a product's model identifier and search aliases under Product data → General. Assign brands and categories in WooCommerce. Separate Bangla spellings and transliterations with spaces. The store accepts Bangla digits in both queries and BDT price filters. Category, brand, stock and price constraints can be combined and bookmarked.

From C:\StockifyBD, run .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/seed-demo-search.php against the existing synthetic demo; then ./tests/catalog-search.ps1 and node tests/storefront-preview.cjs --search. Test pagination with .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/catalog-pagination.php. For exact ranking/variation coverage, copy wordpress/wp-content/plugins/stockifybd-commerce into .local/wc-lab/wordpress/wp-content/plugins/, activate it there, and run .local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/catalog-ranking.php. That test requires the marked disposable DB and removes only the products it creates.

## WC-006 Bangladesh checkout

Edit the customer delivery charge in WooCommerce → Settings → Shipping → Shipping zones → Dhaka district / Outside Dhaka district → Delivery → Edit. The local seed configures only the 64 known Bangladesh district codes. No estimate for unknown destinations or external API. To provision the existing local demo: .local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-delivery.php.

QA prerequisites: run scripts/setup-lab.ps1, copy the current wordpress/wp-content/plugins/stockifybd-commerce directory into .local/wc-lab/wordpress/wp-content/plugins/ and activate it there. With .local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress run eval-file scripts/configure-local-cod.php, eval-file scripts/setup-local-delivery.php, then eval-file tests/district-rates.php. Run ./tests/checkout-delivery.ps1 for full synthetic classic AJAX checkout submissions in that lab (port 8896 must be free). With demo running on 8895 run node tests/storefront-preview.cjs --checkout for local images. The HTTP test retains synthetic lab orders for inspection.

## WC-007 inventory and COD order tests

For ordinary source-to-order products, open **Product data → Inventory**, leave **Track stock quantity** off and keep the stock status **In stock**. The shop displays **Available to order**. There is no quantity to enter or restore. If an item cannot currently be sourced, choose **Out of stock**. For limited stock, turn tracking on for the product or variation, enter the actual count and set **Allow backorders?** to **Do not allow**.

From the repository root run `./scripts/test-hpos.ps1 -CheckoutRace` with the WC-003 offline cache, Python 3, Node, Windows Chrome and free loopback ports 8896/8897. The harness starts two independent web workers against one fresh MariaDB HPOS database and removes its fixture after the run. It captures the synthetic, purchase-key-free receipt image at `screenshots/wc007-confirmation.png`. Repeat the WC-006 regression using its separate SQLite lab with the current plugin copied into it. See [inventory and COD decision](docs/decisions/ADR-0003-inventory-and-cod.md).

## WC-008 staff orders

Sign in to WordPress admin and select **Order desk**. Administrators and shop managers can use every desk action. Assign individual staff accounts through **Users → Edit → Role**. Customer support can enter phone/Facebook COD orders, read the delivery address and add private notes. Fulfillment agents can see the delivery details, verify sourcing, confirm, pack and add notes. Read-only reporting and finance staff get the order summary. Inventory and content staff use their scoped native product/editor permissions. The plugin does not create user accounts. Existing Woo/WordPress roles retain their native permissions.

For a manual order, enter the SKU or local product/variation ID, quantity, recipient and Bangladesh delivery address. The desk calculates the item prices and configured district shipping and saves an On hold COD order. Fulfillment opens that order, verifies supplier availability for uncounted items, confirms, then marks it packed. Each step records who acted and when. Cash is due upon delivery. Packing has no payment or courier side effect.

From C:\StockifyBD run ./scripts/test-hpos.ps1 -Staff using the WC-003 local prerequisites. The fixture creates temporary staff accounts, exercises the actual admin screens and outputs screenshots/wc008-{manual,confirmed,packed}.png. For catalog restoration/import and media checks see [the WC-008 handover](docs/handover/20261204-WC-008-staff-catalog.md). With the local demo running, node tests/storefront-preview.cjs --brand captures desktop/mobile brand checks after import. The new staff screen is available after plugin activation or an administrator's first visit on an upgraded installation.

## Responsive shop preview

Open [the local shop](http://127.0.0.1:8895/?page_id=5) with the demo running on this machine. On mobile, use **Filters** beside the sort menu. The imported-catalog browser check is `node tests/storefront-preview.cjs --catalog`. See [WC-029 screenshots and review](docs/handover/20261204-WC-029-mobile-storefront.md) for supported views and test steps.

## WC-009 offline courier

From the StockifyBD root run `./scripts/test-hpos.ps1 -Courier` with the existing offline HPOS prerequisites. The harness creates its own loopback MariaDB database and synthetic Woo orders, exercises both tracking profiles, and cleans up its temporary store. The persistent SQLite storefront is separate. For the two operator commands, migration version and resume instructions, see [the WC-009 handover](docs/handover/20261204-WC-009-mock-courier.md).

## WC-010 staff mock bookings

In a prepared MariaDB mock fixture, open Order desk to preview and confirm one or more packed synthetic COD orders. Run `./scripts/test-hpos.ps1 -Bookings -Staff` from the repository root for the staff booking and recovery checks. See the [WC-010 operator handover](docs/handover/20261204-WC-010-staff-bookings.md).

## Local catalog and campaign reports

To review excluded offers, generate the [private WooCommerce corrections report](docs/handover/WC-021-catalog-feed.md). Open the saved HTML file on this computer, then use a product link to edit that item in the running StockifyBD preview. The optional [Campaign orders dashboard](docs/handover/WC-021-campaign-order-dashboard.md) shows placed and staff-confirmed order values in the consent-enabled HPOS mock.
