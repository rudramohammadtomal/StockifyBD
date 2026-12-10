# WC-041 | Smartwatch photo descriptions

WC-040 was reviewed and merged through [PR #19](https://github.com/rudramohammadtomal/StockifyBD/pull/19). The integration commit is `3f81fa7`. WC-041 starts at that commit on `codex/WC-041-smartwatch-gallery`.

## Catalog coverage

The review started with the Awei H52. Its four images show a black watch with a multi-dial face, a white watch with orange side details, a blue watch with a gradient face, and an orange strap paired with a concentric-ring dial.

| Local published products | Pages | Unique photos | Featured and gallery placements |
| --- | ---: | ---: | ---: |
| Direct members of Smartwatches or Smart Watch, with overlapping products counted once | 486 | 1,368 | 1,390 |
| Watch listings identified by a separate title search outside those collections, including two children's quartz tracker watches | 17 | 61 | 61 |
| Total | 503 | 1,429 | 1,451 |

Each description was checked against a local original. Alternate colors, rear sensors, strap profiles, watch faces and illustrated feature panels received their own descriptions. Advertised features in a graphic are described as pictured. Standalone accessories such as power banks, screen protectors and replacement straps were excluded from the additional title search. Scope is the locally published catalog at review time. New listings and future image replacements need fresh review.

## Apply and verify locally

The manifest maps original image SHA-256 digests to reviewed text and lists each product's photos in WooCommerce order, starting with the featured image. Before writing, the importer checks the local environment, product, image bytes, stored text and gallery order. It fills blanks and stops on conflicting editorial text. The guarded importer is a WP-CLI tool outside the storefront request path.

```powershell
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-watch-photos.php check
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-watch-photos.php apply
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-watch-photos.php check
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-reviewed-watch-photos.cjs
```

The first collection pass added 1,333 descriptions and preserved 35. The title-search pass added 61. The final read-only check found all 1,429 current. An independent SQLite comparison against the pre-edit snapshot found changes to exactly the 1,394 expected attachment IDs. Across the published catalog, products with a featured image and blank alt text fell from 9,281 to 8,813. This count excludes listings with no featured image.

Two disposable manifest tests confirmed that a reordered gallery and a conflicting description each stop preflight. On this Windows host, running WordPress without local SQLite filesystem access initially failed to open the database. Rerunning in the authorized StockifyBD environment passed.

## Recovery and release

The pre-edit SQLite snapshot is private to this machine at `.local/wc041/before-alt.sqlite`. To undo the batch, compare the snapshot to the reviewed manifest by attachment ID and current file digest. Restore only descriptions created by this batch whose current values still match the manifest. Preserve subsequent editor changes. The snapshot, source photos and review sheets stay local. Git contains the descriptions, their image hashes, the importer, tests and handover.

No new dependency, subscription, schema migration or live integration is required. The data was applied only to the local preview. A separately authorized staging or release procedure is needed before shoppers on a hosted store can receive it.

## Browser results
Local Chrome passed at 390 and 1440 pixels. At each width the two collections contributed 486 pages and 1,390 photo placements. The additional title-search run contributed 17 pages and 61 placements. In total, Chrome decoded 2,902 placements across 1,006 page visits, verified exact alternative text and image order, and compared the original image responses with 1,429 reviewed digests. Requests to other origins were blocked. To reproduce only the title-search segment, append `haylou-rs3-health-expert-smartwatch-explore-real-me` to the Node command above.

The Awei H52 gallery was also inspected after its fade-in at both widths. The watch, four thumbnails, price and add-to-cart control were visible, with no horizontal page overflow. Local screenshots are in `.local/wc041/awei-h52-390.png` and `.local/wc041/awei-h52-1440.png`. The earlier primary-photo verifier reported all 36 records current. PHP lint and Node syntax checks passed. WC-041 implementation commit: `23d6530`. The next repository step is review of this branch for integration into main.
