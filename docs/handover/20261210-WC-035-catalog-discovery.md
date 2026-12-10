# WC-035 · Catalog corrections and archive accessibility

10 December 2026 · Local StockifyBD preview · Branch `fix/WC-035-catalog-discovery`, based on the [WC-034 audit](20261210-WC-034-search-accessibility-audit.md) at `ce68f82`. The source and migration are local. Publishing, staging and production acceptance are separate.

The [exact-model follow-up and owner decisions](20261210-WC-035-exact-models.md) supersedes the open photo and manufacturer counts below.

## Catalog results

| Published catalog check | Before | After |
| --- | ---: | ---: |
| Products | 9,334 | 9,334 |
| Products whose only category was Uncategorized | 1,439 | 0 |
| Products carrying Uncategorized anywhere | 1,446 | 0 |
| Products assigned to Noise | 46 | 17 |
| Preferred Power Banks archive | 674 | 882 |
| Older Accessories → Power Bank archive | 463 | 455 |
| Older Powerbank archive | 415 | 409 |
| Active brands with English and Bangla descriptions | 218 of 218 | 265 of 265 |
| Active categories with introductions | 5 of 209 | 24 of 225 |
| Products missing a primary photo | 7 | 3 |

The [reviewed manifest](../../scripts/local-catalog-corrections.csv) records 668 manufacturer changes and 1,659 category changes across 2,105 unique products. Export IDs and slugs identify each product. For example, 1MORE ComfoBuds Mini now belongs to 1MORE, and the NoiseFit Halo 3 still belongs to Noise. Twenty-nine listings used “noise” for a feature or belonged to a different maker. YES watches and CHARG earbuds retain their brands. Their archive copy now describes those products. The review removed misleading labels on 36 products whose manufacturer could not be verified from the listing. Staff can add a manufacturer when they have model-specific evidence.

Every published product has a category. Sound equipment, smartwatch accessories, chargers, cables and other items moved into collections that describe what the customer buys. The catalog still supports sourcing after an order. A direct comparison with the local snapshot matched all 60,046 price, SKU and inventory metadata rows. The original 6,496 six-month service-warranty mentions remain present.

### Power banks

The preferred archive is [Mobile Charging → Power Banks](http://127.0.0.1:8895/product-category/mobile-charging/power-banks/). Both [Powerbank](http://127.0.0.1:8895/product-category/powerbank/) and [Accessories → Power Bank](http://127.0.0.1:8895/product-category/accessories/power-bank/) still return HTTP 200. Each first page links to the full collection for shoppers and declares its URL as canonical. The preferred collection contains every published product from the two older archives. Only the preferred term qualifies in the native sitemap provider query. Local noindex stays enabled. Each paginated archive retains its own page URL under the existing SEO rules. Counts overlap across the three rows.

Reviewing actual model descriptions separated batteries from related accessories. For example, the Anker A1902 charging base is filed under Chargers. A cable or an earbud case that advertises emergency charging does not qualify as a standalone power bank.

## Storefront changes

- The theme marks Bangla guide paragraphs with `lang="bn"`. Inline emphasis and links can stay in a paragraph, and explicit language tags from the editor take precedence. English uses the page language.
- Archive breadcrumb links have a permanent underline and a visible keyboard focus indicator. Mobile filter keyboard users can Tab and Shift+Tab through the dialog and return to the trigger with Escape.
- A product card links its image and product name together. Giving that thumbnail an empty alt avoids reading the name twice. Product detail images retain their descriptive alt text. Four listings reused already-downloaded, visually verified photos of the same model. Five image descriptions were added. See the [photo review](../../scripts/local-catalog-photo-corrections.json).
- The shop now has a locally editable search description. New buying guides cover Cable, Speakers, Wireless Earbuds, the two older power-bank archives and the new categories. No external service or paid dependency is required.

## Reproduce on a local copy

Use `C:\StockifyBD`, the completed local import and the existing loopback demo. Back up the SQLite database with its online backup API before applying. The original checkpoint on this computer is `.local/wc035/before.sqlite`. Raw databases, product exports and generated test images stay outside Git.

```powershell
$php = '.\.local\php\php.exe'
$cli = '.local/wp-cli.phar'
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php check
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php apply
& $php $cli --path=wordpress eval-file scripts/setup-local-collection-descriptions.php brand apply
& $php $cli --path=wordpress eval-file scripts/setup-local-collection-descriptions.php category apply
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php check
& $php $cli --path=wordpress eval-file tests/local-reviewed-catalog.php
python -X utf8 tests/verify-local-catalog.py
python -X utf8 tests/catalog-discovery-audit.py
```

With `.\scripts\serve-demo.ps1` running in another window, run the browser checks one at a time. The demo uses a single local server. These tests use the installed Chrome and the existing local catalog.

```powershell
$env:SBD_SCREENSHOT_DIR = 'C:\StockifyBD\.local\wc035\screens'
python -X utf8 tests/local-brand-pages.py
node tests/storefront-preview.cjs --category-guides
node tests/storefront-preview.cjs --catalog
```

For the optional WCAG and keyboard regression, use the existing local QA installation of Playwright Core and axe-core. On this machine the following command uses those packages.

```powershell
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-storefront-accessibility.cjs
```

The reconciliation test checks 9,404 imported parent records and 294 variations against the staged CSV, including unpublished records. It verifies reviewed exceptions, original gallery order, variation parents and options, prices, SKU and stock. `--as-imported` deliberately compares strictly to the source and is appropriate on a pre-correction copy. The additional catalog check exercises WooCommerce feed rows and the filtered native sitemap query. The two sampled feed offers use the right manufacturer and “available for order.”

## Recovery and follow-up

The local migration locks the import, checks the export identity and expected term sets, and writes its changes in a transaction. Repeat runs skip current assignments. A later manual edit is preserved and reported as a conflict with a nonzero exit. Review the relevant manifest row before retrying. On a disposable local copy, `correct-local-catalog.php rollback` restores journaled assignments, linked photos, alt text and search metadata still at their applied values. It retains the new term records and any editorial guides, which may now have other users. Restoring the complete pre-change SQLite snapshot to a separate offline copy also reverses the editorial changes. Never replace an active database with a snapshot if subsequent orders or edits need to be kept.

The three primary photos missing at this checkpoint were subsequently verified and added. The [exact-model follow-up](20261210-WC-035-exact-models.md) records the sources and final brand decisions. Commercial image reuse rights remain a launch check. This checkpoint recorded 201 used categories without introductions and 9,318 primary-image references without stored attachment alt text. Prioritize buyer questions and informative detail images as reliable information becomes available. A hands-on screen-reader review and public-host checks for HTTPS, index coverage and search or AI referrals remain open. See the [test log](../TEST_LOG.md#test-wc035-001--catalog-corrections-and-archive-accessibility) for the local evidence.
