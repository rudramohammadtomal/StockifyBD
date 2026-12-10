# WC-044 | Router product images

## Integration review

Reviewed the guarded photo importer, its Power Banks manifest and browser evidence, the Stockify Manager menu and permissions, and the SEO module's local-only behavior. Replayed the Power Banks preflight (0 pending, 1,460 current) and the authenticated manager suite (all five collections at both widths, shop manager and support permissions passed). Both PRs had no hosted checks listed. Retargeted the stacked manager PR to main before integrating the base. [WC-042](https://github.com/rudramohammadtomal/StockifyBD/pull/21) merged at `8fcb880` and [WC-043](https://github.com/rudramohammadtomal/StockifyBD/pull/22) at `093f615`. The integrated tree matched the tested manager branch. WC-044 starts from that main commit.

## Catalog work

Recounted the 458 published products directly assigned to Router (`router`) with blank featured-image descriptions. Included every featured and gallery attachment on those listings. The 1,234 placements resolve to 1,035 distinct original files and attachment IDs. All 1,035 had blank descriptions. Reviewed the actual local images on 26 numbered sheets and wrote descriptions matched by SHA-256. Images include product angles, connection panels, mounting components, packaging, mesh kits and explanatory graphics. Performance figures on graphics are identified as graphic content.

Local check/apply/check reported 1,035 pending, 1,035 updated, then 0 pending and 1,035 current. An independent SQLite comparison confirmed the only changed alt-text records were the expected 1,035 attachment IDs and their text matched the manifest. Router now has zero published products with a featured image and blank description. Catalog-wide the same measure fell from 7,935 to 7,472. Five additional listings outside the selected set use images corrected here. Products without a featured attachment are outside this measure.

## Reproduce and recover

From the guarded StockifyBD local checkout with the matching uploads and local preview running:

```powershell
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-reviewed-watch-photos.php check router
$env:NODE_PATH = Join-Path $env:TEMP 'stockify-store-audit/node_modules'
$env:STOCKIFY_PHOTO_COLLECTION = 'router'
node tests/local-reviewed-watch-photos.cjs
```

Use `apply router` only against a matching local catalog after preflight. The optional collection selector keeps the watch and power-bank workflows available. Implementation commit `e87e02b` contains the hash-pinned manifest. PHP lint, Node syntax and Git whitespace checks passed. The independent local rollback snapshot is `.local/wc044/before-alt.sqlite`. Match the attachment ID, digest and currently reviewed text before restoring the original metadata so subsequent editor changes are preserved. The snapshot, source images and contact sheets are private local artifacts.

The ASUS BRT-AC828 page showed its gallery with no horizontal overflow at both 390 and 1440 pixels. Local screenshots are `.local/wc044/router-390.png` and `.local/wc044/router-1440.png`. Live courier, payments, SEO submissions and advertising integrations stayed off. No added dependencies or subscriptions.

The next largest gap in featured descriptions is Earbuds (438), followed by Speakers (317) and Cable (310). Recount before the next batch.

## Browser acceptance

Local Chrome passed 458 pages and 1,234 gallery placements at 390 pixels, then the same 458 pages and 1,234 placements at 1440 pixels. The run decoded each placement, compared the full alternative text and gallery order, and matched the original image bytes against all 1,035 reviewed SHA-256 digests. External browser requests were blocked. Exit code 0. [Private pull request](https://github.com/rudramohammadtomal/StockifyBD/pull/23).
