# WC-038 smartwatch photo review

[PR #16](https://github.com/rudramohammadtomal/StockifyBD/pull/16) merged WC-037 into private main at `38b44cc`. The merged tree matched the tested feature commit `08b99c0`.

## Selection and visual review

Starting from the merged branch, selected the next ten published products assigned directly to `smartwatches` with a primary attachment and empty stored alt text. Order by Woo menu order, title and product ID. This continues the earlier catalog sequence. Product-page traffic is unavailable.

| Listings | Visible details used in the descriptions |
| --- | --- |
| Active Max (three) | Round black case, perforated strap and blue and white digital time. The close-up shows 23 degrees and two colour-marked buttons. |
| Active | Front view, rectangular case, red horizontal stripes, white hands and a thin yellow seconds hand. |
| Balance (two) | Grey woven loop strap, ridged crown and a dark round analogue face displaying Thursday. |
| Bip 3 Pro | Pale pink case and buckle strap with a matching side button and a blue and orange screen graphic. |
| Bip 5 Unity | Dark grey strap, silver-coloured edge, oversized grey numerals and a red seconds hand. |
| Bip Max (two) | Black buckle strap, grey rectangular case, red upper side button and green power indicator. |

Each of the ten original WebP files was opened for visual inspection. Several separate listings show the same design. Matching views share the same English description. The [manifest](../../scripts/local-reviewed-primary-alt.json) maps each product slug to its reviewed file hash and text.

## Reproduce in the local preview

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php apply
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-reviewed-primary-alt.cjs
```

The importer reported ten ready and six current, saved ten, then reported zero ready and 16 current. Comparing the local SQLite snapshot with the result found that only the ten selected attachments changed alt text. The number of published product references to primary images without a stored description fell from 9,311 to 9,301.

Chrome tested all 16 reviewed pages at 390 and 1440 pixels. At both widths the primary image decoded, its accessible name matched the reviewed text, and the original photo served by the gallery matched the SHA-256 in the manifest. The shop grid retained empty alt text on thumbnails inside links with visible product names. The test used loopback URLs and blocked external requests. Manual screen-reader speech was outside this run.

## Recovery and next batch

The pre-edit SQLite snapshot is local at `.local/wc038/before-alt.sqlite`. For a selective rollback restore the ten prior blank fields only if the current attachment file and alt text still match the reviewed entries. Preserve subsequent editorial edits. Start the next primary-photo review at `amazfit-bip-max-smartwatch` if it remains eligible. Source control tracks the descriptions, test and handover. All store integrations stayed offline.
