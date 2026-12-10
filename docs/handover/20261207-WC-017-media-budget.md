# WC-017 · Product photos and hosting file budget

Local review on feat/WC-032-shopping-experience from 4f600bf. Commerce plugin 0.9.0. WC-018 is next for warranty, returns and staff finance views. Live courier bookings and online payments remain off.

## Measured on the local catalog

| Scope | Files | Directories including root | Logical bytes |
| --- | ---: | ---: | ---: |
| WordPress webroot | 29,730 | 1,645 | 806,274,668 |
| Uploads within that webroot | 20,396 | 263 | 638,296,822 |

The webroot has 31,375 entries. Uploads account for 20,659 of those entries. The database listed 20,359 image attachments. The first 100 image IDs had 22 recorded derivatives, zero missing main or size files, and zero unlisted matching size filenames. Catalog reconciliation separately matched all 9,698 imported product and variation rows. Windows directory entry counts approximate a hosting file budget. The host may count other sites, caches, staging copies, backups and logs on the same volume. Obtain the provider's actual quota and current usage before bulk operations.

For 1,000 new unique product uploads the conservative projection is 5,000 image files and 12 example directories, giving 36,387 local entries. It allows for an original, the WordPress scaled main and three derivatives. Small images need fewer files. The existing normalized catalog importer stores one WebP per unique digest up to 1,600 px and reuses attachment IDs under its existing import lock.

## Sizes and storefront behavior

Product- or variation-parented uploads and existing catalog paths use the three registered Woo sizes. On this installation these are a 100×100 cropped gallery tile, a 300×300 cropped card, and a proportional 600 px wide product image. WordPress retains the full-size source and its scaled main when applicable. Current attached files and old size metadata stay available. Photos uploaded separately to Media Library before a product is chosen and editorial banners continue to use their native WordPress sizes. To use the product budget, upload new photos from the product editor. Reuse an existing attachment when the same photo applies to another SKU. Ordinary browsing does not generate missing files. Woo's automatic theme/settings-triggered regeneration is disabled; the operator controls future batches. No filesystem page cache is created.

## Commands and limits

From the repository root on Windows, use the bundled PHP and WP-CLI prefix **& .local/php/php.exe .local/wp-cli.phar --path=wordpress** in place of **wp**.

- **wp stockifybd media audit --dry-run --limit=100 --new-assets=1000 --extra-entries=12**. Reads the webroot and uploads plus up to 200 attachment records. Use the returned last ID with --after for the next metadata sample. Directory counting repeats on each invocation, so run during a quiet period. Unlisted size-looking files are review candidates. An upload subdirectory outside the webroot needs separate accounting in the host total.
- Add --used and --quota together for the measured hosting volume. Include other additions in --extra-entries. Warning begins at 70%, critical at 85%, and projected use at or above 95% exits 2. Without host measurements the status is unknown. A test using --limit=1 --quota=100 --used=94 --new-assets=1 returned stop at 99% with exit 2.
- The existing local importer supports --limit, --used and --quota. The guard runs before fetching. It reserves one normalized file per pending URL plus possible shard directories, temporary worker files and manifest overhead. Run a single batch coordinator, measure again between batches, and avoid parallel bulk jobs that would independently consume the same reserve. Checkout does not consult this guard.
- **wp stockifybd media cleanup --dry-run --shard=00**. The selected demo shard had no eligible entries. Dry run is the default. Only an old importer temporary file whose bytes and canonical file both match the content hash qualifies. To apply on an authorized host, verify the backup, stop import workers, supply the shard and --apply and confirm the prompt. No attachment, original, derivative or unreferenced customer-facing URL is deleted by this command.
- A code rollback restores the previous plugin/importer without a database migration. Keep the uploaded originals and metadata. Review missing sizes in small batches before any separately authorized thumbnail regeneration.

## Verification

- **powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Media**. A generated 3,000×2,200 JPEG exercised the native WordPress metadata pipeline. Exactly three Woo derivatives plus the retained original and scaled main were present. Woo gallery HTML supplied responsive and zoom URLs. Two products reused the attachment. Card, gallery, single, full and social-sharing size requests resolved to files without creating another file. Cleanup preview retained a synthetic duplicate and explicit apply removed only that duplicate in the disposable store. The COD and HPOS baseline passed.
- **python tests/media-import.py** using Python with Pillow/WebP. Eight synthetic source URLs and four simultaneous workers converged on one verified SHA-256 file. A limited two-row manifest retained both references. The quota stop made zero fetches. Six corrective runs passed. No external image download was performed.
- **python tests/verify-local-catalog.py** returned zero differences for 9,404 parent products and 294 variations, including image order. **node tests/storefront-preview.cjs --product-review** with SBD_VARIABLE_URL set to the loopback Xiaomi Sound Play product passed the four viewport checks, variation selection, gallery interaction, cart and guest checkout. This was an offline local test; production disk quotas, social crawlers and merchant feed transport were outside the run.
