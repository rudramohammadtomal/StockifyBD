# WC-024 · Catalog migration dry run

Local storefront branch, base 60b6162. The earlier authorized WC-008 import already applied the owner’s WooCommerce product export to this isolated demo. This rehearsal repeated the full source comparison and produced the missing source-ID to current URL map. It did not reimport over the working catalog or contact the original website.

| Check | Before | After |
| --- | ---: | ---: |
| Parent products, including the original three demo products | 3 | 9,407 |
| Variations | 0 | 294 |

The original CSV fingerprint matched the private import manifest. Every one of its 9,698 source IDs mapped to one distinct Woo ID. SKU, price, stock handling, category/brand/tag assignment, variation selections and parent relationships matched. Ten rows have specified stock and 9,688 preserve uncounted inventory. Media order and local file presence matched on the full catalog. There are 9,578 rows with local photos and 120 without source photo links. No discrepancies were recorded by the catalog verifier.

The URL map contains 9,625 public product or variation destinations and 73 nonpublic rows with null URLs. Sampled simple, variable and variation destinations all rendered actual product pages over local HTTP. One variation (Woo ID 9515) and its parent (487) share the same URL with no selected attributes. Preserve both IDs for catalog identity; review the merchant’s intended selection before assigning separate destinations. The supplied CSV contains no original permalink or slug column. Old-to-new redirects require an authorized original URL list. Guessing them would send shoppers and search engines to potentially incorrect pages.

## Reproduce

From the StockifyBD repository, run the following locally:

```powershell
python tests/verify-local-catalog.py
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/map-local-catalog-urls.php
python tests/migration-map.py --source 'C:\Users\Vandar\Downloads\wc-product-export-2-12-2026-1796206320945.csv'
```

All three commands completed with exit code 0. The generated map is private at `.local/catalog-import/wc024-url-map.jsonl`; each row contains the source ID, Woo ID, SKU, parent ID, type, publication status and local product URL. Regenerate after catalog edits and validate against the same original CSV. The command streams batches of 150 IDs under the existing catalog lock and publishes the completed map atomically. Do not submit loopback URLs to search engines, change live inventory or import private orders or customers. Keep generated manifests and source data outside the release package. Production cutover still requires an approved source URL mapping, the staging restore and owner signoff.

## Full MariaDB import and recovery rehearsal

Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -CatalogMigration -Recovery` with the previously prepared product-only CSV in the local import folder. The isolated HPOS lab disables external HTTP, mail and live worker activity. The importer committed 50 rows, stopped, resumed to 100%, then ran again on the completed cursor without duplicating products. All 9,698 Woo records matched the input, including 294 variations, 10 with counted stock and 9,688 with unmanaged stock. The verification covers both identities, SKU, parent, prices and stock settings. The restored logical catalog matched the source with signature `d66ed64c6baa46a668418a8cd0ddb5b7c43d42149b57cdd5f795cbbb5050f499`. This rehearsal used the staged product-only export. Photo restoration is documented separately. [Recovery results](WC-023-offline-recovery.md).

The encrypted database restore also reproduced the titles and long and short descriptions of all 9,698 records. [Checksums, product counts and photo result](WC-023-offline-recovery.md).
