# WC-042 · Power bank photo descriptions

## Scope and selection

After the smartwatch update, the directly assigned Power Banks category (`power-banks`) had 882 published products, including 878 with a featured photo whose alternative text was blank. This was the largest remaining category by that count. Local catalog counts are a workload proxy. There is no production traffic measurement. Other taxonomies with similar names were not merged.

## What changed

The manifest pins the ordered featured and gallery photos on each of the 882 products to the SHA-256 digest of its original file. The 1,485 placements refer to 1,460 distinct photos. Each was visually checked against the original using 37 numbered review sheets. The importer added 1,458 descriptions locally and retained two previously verified descriptions. It fails preflight on changed photos or a conflicting existing description.

An independent comparison against the pre-edit local database identified exactly the 1,458 expected changed attachment IDs. Across the published catalog, the number of products with a featured photo but blank alternative text fell from 8,813 to 7,935. Products with no featured photo are outside that measure.

## Reproduce locally

From the StockifyBD checkout with its existing private local runtime, catalog and uploads:

```powershell
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-watch-photos.php check power-bank
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
$env:STOCKIFY_PHOTO_COLLECTION = 'power-bank'
node tests/local-reviewed-watch-photos.cjs
```

On a matching local catalog, the importer also accepts `apply power-bank`. Check before and after applying. Final local importer check returned 1,460 current. The browser verifies page responses, decoded images, alt text, order and original-file digests at 390 and 1440 pixels. External requests are blocked.

## Recovery

The local backup is `.local/wc042/before-alt.sqlite`. Compare attachment IDs, current file hashes and current text before reverting individual descriptions. Restore only values written by this batch that still match the reviewed text. Preserve subsequent editor changes. The database, photos and contact sheets stay local. The Git manifest carries the descriptions and hashes for reproducible review. Applying catalog data to a hosted store requires a separate release.

## Remaining category workload

After the import, Router led the directly assigned categories with 458 missing featured descriptions across 463 published products. Earbuds followed with 438 across 440. Then came Speakers (317), Cable (310) and Earphone (293). These counts cover missing featured descriptions and will change as editors update shared attachments. Recount before selecting the next batch.

## Browser acceptance

Chrome passed all 882 pages and 1,485 photo placements at each viewport, for 1,764 page visits and 2,970 placements in total. It verified 1,460 original files. The Acefast M13 gallery was visible without horizontal overflow at both widths. Local previews are saved under `.local/wc042/acefast-m13-390.png` and `.local/wc042/acefast-m13-1440.png`. [Private review](https://github.com/rudramohammadtomal/StockifyBD/pull/21).
