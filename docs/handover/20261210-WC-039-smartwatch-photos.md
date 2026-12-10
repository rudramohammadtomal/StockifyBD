# WC-039 smartwatch primary photos

WC-038 merged into private main at `4f142cc` through [PR #17](https://github.com/rudramohammadtomal/StockifyBD/pull/17). The pre-merge desktop and mobile checks passed on all 16 pages and the merged tree matched the reviewed head `931eb6d`.

## Photos and selection

On the local catalog, selected the first ten published products directly assigned to `smartwatches` whose primary image had no stored alt text, ordered by Woo menu order, product title and ID. This continues WC-038's catalog sequence. Each original WebP was inspected before writing the English description. The [manifest](../../scripts/local-reviewed-primary-alt.json) contains the exact product slug, file fingerprint and wording.

| Listings | Details visible in the primary photo |
| --- | --- |
| Bip Max (two) | Rectangular grey case, black buckle strap, red upper button and green power indicator |
| Cheetah Pro (two) | Bronze-coloured bezel, dark woven strap edged in red and a step counter beside the time |
| GTR 3 Pro | Pink and blue cloud-like dial pattern, white hands and ridged crown |
| GTR Mini | Concentric circles on the dial and a small blue and orange moon graphic |
| GTS 2 Mini | Front view with a green and white digital time display above three labelled rows |
| Pop 3R | Dark metal-link bracelet, red and white hands, three subdials and a date window |
| T-Rex 3 Pro | Gold-coloured screw-fastened bezel, white arrow-shaped hands and slotted black strap |
| T-Rex 3 | Angular grey bezel with exposed screws, three subdials and a red date window |

## Local tests and recovery

From the guarded local preview, run the following commands. The importer preserves previously written descriptions and checks each source image fingerprint.

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php apply
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-reviewed-primary-alt.cjs
```

The importer found ten ready and 16 current, updated ten, then reported all 26 current. A comparison with the pre-edit snapshot confirmed the exact ten attachment IDs changed. Published product pages with a primary image lacking stored alt text fell from 9,301 to 9,291.

Chrome tested all 26 detail pages at 390 and 1440 pixels. Each primary image loaded and exposed the expected accessible name. Each gallery served an original image matching its reviewed SHA-256. Shop thumbnails sharing a link with visible product titles retained empty alt text at both widths. Browser requests were restricted to loopback. Live store integrations stayed off.

The private local snapshot is at `.local/wc039/before-alt.sqlite`. To reverse only this batch, restore the ten previously blank attachment fields if the current description and photo still match the reviewed entries. Preserve later editorial changes. The next candidate is `amazfit-t-rex-3-rugged-smartwatch-with-gps-12-months-dealer-warranty` if still eligible.
