# WC-037 · Verified primary product photos

WC-036 merged in [PR #15](https://github.com/rudramohammadtomal/StockifyBD/pull/15) at 2bd2a0e. Both paragraphs and Bangla markup passed for all 225 directly populated categories. The merged tree matched the reviewed branch.

## Selection and editorial evidence

No product traffic report is available for the offline store. The first batch uses the homepage's priority SKU T29 and the first five published products by menu order and title in its priority Smartwatches collection. This order is reproducible but does not measure demand by model. The local catalog had 9,317 published parent product references to primary images without stored alt text before this batch and 9,311 after it.

| Product | Detail visible in the original primary photo |
| --- | --- |
| Awei T29 Pro | Two black stem earbuds and an open case with a blue lightning pattern |
| ACEFAST G1 | Curved rectangular screen with green lettering, side crown and buckle strap |
| ACEFAST G2 | Round black dial, white Roman numerals, three subdials and red hour markers |
| Amazfit Active 2 Round | Silver-coloured case, perforated strap, digital time and steps bar |
| Amazfit Active 2 Square | White analogue face, rounded corners and two slim side buttons |
| Amazfit Active 3 Premium | Green running icon and two textured buttons with orange and blue markings |

Each file was visually inspected. The [manifest](../../scripts/local-reviewed-primary-alt.json) pins its actual SHA-256 and reviewed description. Each attachment was the primary image of one product. Shop thumbnails that share a link with the product title retain empty alt text. Descriptions are in the page's default English. The scope is the primary image on each page.

## Replay and verification

From the StockifyBD root on the guarded local preview:

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php apply
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-reviewed-primary-alt.cjs
```

The first guard check stopped before writes because this preview blocks HTTP through its must-use plugin. Matched the guard to that plugin, the local URL, SQLite, disabled cron and the HTTP filter. The successful run reported six ready, six updated and zero pending on replay. The importer checks every file and prior description before applying. It stops on an editor override or a changed primary photo.

Chrome decoded the primary photo and found its exact accessible name on all six product pages at 390 and 1440 pixels. At both widths the shop thumbnails inside links with visible product titles kept empty alt text. Browser requests were restricted to loopback. This was an accessible-name check; a human screen-reader walkthrough is still pending.

The private local snapshot is at `.local/wc037/before-alt.sqlite`. For selective reversal, restore only the six former blank attachment fields after confirming the file hashes and matching WC-037 text. Preserve subsequent edits. No media files or database backups are committed. No live integration ran.

For the next batch, use actual product-page traffic if available. Otherwise continue through the homepage-priority watch collection, skipping existing descriptions. Inspect secondary gallery views separately so their descriptions can identify side controls, straps or other details visible only in those views.
