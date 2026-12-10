# WC-040 smartwatch photo review

WC-039 merged through [PR #18](https://github.com/rudramohammadtomal/StockifyBD/pull/18) into private main at `573e3bd` after its 26 reviewed pages passed at 390 and 1440 pixels. The merged tree matched `a862a8f`.

## Reviewed photos

Selected the next ten published products directly assigned to Smartwatches with a blank primary-image description, ordered by Woo menu order, title and product ID. Each original image was opened individually. The [manifest](../../scripts/local-reviewed-primary-alt.json) records each product slug, image SHA-256 and description.

| Product | Verified primary-image description |
| --- | --- |
| Amazfit T-Rex 3 | Black watch with an angular grey bezel, exposed screws, three subdials and a red date window beside the day. |
| Apple Watch SE 3 | Dark rectangular watch with a matching pin-fastened band and a two-tone blue face showing a large white 10 above a black 09. |
| Apple Watch Series 11 | Glossy black rectangular watch with rounded corners, a dark band and oversized silver-grey digits that fill the face. |
| Awei H18 | Round dark watch with gold-coloured hands, Roman numerals and a wide black strap with horizontal ridges. |
| Awei H21 | Rectangular watch with a black buckle strap and white hands over a twisting pink, yellow and purple ribbon. |
| Awei H25 | Dark rectangular watch with a slotted buckle strap. Coloured arcs surround stacked white digits and a rain-cloud icon. |
| Awei H27 | Round watch with a brown strap and black underside. The dark face has three small dials and moon shapes across the top. |
| Awei H35 | Round black watch with a buckle strap, yellow and purple circular indicators and a pink seconds hand. |
| Awei H36 | Round black watch with two side buttons and a slotted strap. Its digital face shows 10:30 in yellow and black. |
| Awei H46 | Black rectangular watch with a side crown and buckle strap. The face shows 10:09 above an orange circle marked SEP and WED. |

## Tests and recovery

Run in the StockifyBD local preview:

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php apply
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-primary-alt.php check
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
node tests/local-reviewed-primary-alt.cjs
```

The importer found ten ready and 26 current, updated ten, then reported all 36 current. Comparing alt metadata with the pre-edit SQLite snapshot identified exactly the ten expected attachment IDs. The published catalog count with missing primary-photo descriptions fell from 9,291 to 9,281.

Local Chrome loaded 36 product pages at 390 and 1440 pixels. The primary images decoded, their accessible names matched the editorial descriptions, and each gallery original matched the reviewed file hash. Shop cards retained decorative thumbnails alongside their visible product titles at both widths. The browser blocked external requests. No live store integration ran.

The private local snapshot is `.local/wc040/before-alt.sqlite`. For selective recovery, restore the previous blank values only for these ten attachments while the current photo and description still match the manifest. Preserve later edits. The next eligible product at the time of testing was `awei-h52-smart-watch-with-1-43-inch-amoled-display-bluetooth-calling`.
