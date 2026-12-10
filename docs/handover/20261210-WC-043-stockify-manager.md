# WC-043 · Stockify Manager and Bangladesh search visibility

In WordPress admin, open **Stockify Manager → Order desk** for the existing order workflow or **Search visibility** for the catalog audit. The order desk keeps its `sbd-orders` address, staff capabilities, order data and booking settings. The SEO module uses the catalog's existing search rules. WooCommerce still owns product structured data. This release adds no production crawler calls, customer tracking, scheduled jobs or subscriptions.

## What managers can inspect

- The store location, BDT currency, Bangladesh-only sales/shipping settings, site indexing preference and WordPress sitemap status.
- Products, categories, brands, pages and posts in batches of 25. Findings link to editable content where the account has permission.
- A published product or variation by its exact SKU. The screen shows its price, stock handling, parent product's discovery status and description, plus photo-description coverage. Staff can open the storefront page or edit the product. Unmanaged stock is described as requiring staff confirmation before dispatch.

The [Bangladesh discovery guide](../BANGLADESH_SEARCH_DISCOVERY.md) covers market evidence, Bangla and English model queries, Google Search Console, Gemini, OpenAI, Bing, Yahoo and Apple. It includes a launch measurement procedure. The local screen cannot observe production index coverage, rankings or AI citations.

## Installation and verification

The existing commerce plugin retains its `stockifybd-commerce` directory and active-plugin identity. The new `stockifybd-seo` directory is a separate WordPress plugin in the same review bundle, with WooCommerce and the commerce plugin as dependencies. Place both tracked directories under wp-content/plugins in the local test installation. Activate the SEO module after its dependencies.

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress plugin activate stockifybd-seo
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-manager-seo.cjs
python scripts/build-review-bundle.py 1fceb29
```

WooCommerce reported store country BD and currency BDT. Both its sales and shipping country lists contained only BD. On the protected local site, Chrome passed at 390 and 1440 pixels. The shop manager opened the existing desk and all five audit collections, reviewed a parent and variation by SKU and received the expected response to an unknown SKU. The support account was denied the SEO screen. An invalid review token returned HTTP 403. Synthetic accounts, parent product and variation were removed at the end. PHP lint and JavaScript syntax checks passed. Two offline bundle builds from implementation commit `1fceb29` produced the same 68-file archive (SHA-256 `ff7d69e7338849f115ecbdb68bec3e9681cd47194b238bc4e11d3d1991ccf94e`). The historical main build also passed with 66 files.

## Recovery and launch

Deactivate `stockifybd-seo` locally to remove the new screen. To restore the old menu label, revert the commerce plugin menu/header changes. No schema migration or catalog rewrite is involved. Keep the local indexing lock in place. Production domain verification, sitemap submission and live search reporting belong to a separately authorized public launch.
