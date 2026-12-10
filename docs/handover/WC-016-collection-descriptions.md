# Brand and category descriptions

The local WooCommerce preview has an English introduction and Bangla shopping advice on every one of its 218 brand archives. Each entry was written for its catalog page using assigned listings. The five category guides cover Power Banks, Router, Earbuds, Smart Watch and Keyboard. They answer practical buying questions about ports, fit, power requirements and compatibility. Both types use the Description field in the native taxonomy editor. The storefront uses the existing Woo archive description and SEO metadata. No new visitor request, script, database table or subscription is needed.

## View or edit

Open Products → Brands, select a brand and edit Description. For a category use Products → Categories. An explicit SEO description, if supplied through the search editor, continues to take precedence over the default excerpt. Search indexing stays disabled on the local site.

- [Xiaomi](http://127.0.0.1:8895/brand/xiaomi/) has household appliances and accessories. [Nikon](http://127.0.0.1:8895/brand/nikon/) highlights the XQD format for its one listed card.
- [Magnetic](http://127.0.0.1:8895/brand/magnetic/) describes a mixed-maker collection. Other imported labels include Foldable, Travel and model numbers. Check each product's own manufacturer before relabelling it.
- The import has distinct archives sharing the names ENCHEN, Black Shark and Valdus (ignoring case). Each pair points to different products and has separately written copy. Existing URLs, product assignments and canonicals were retained.
- [Earbuds](http://127.0.0.1:8895/product-category/earbuds/) explains listening ANC, call microphones and open-ear fit. [Power Banks](http://127.0.0.1:8895/product-category/mobile-charging/power-banks/) covers single-port laptop output and built-in phone cables.
- [Desktop brand screenshot](wc016-brand-guide-desktop.png) · [Mobile brand screenshot](wc016-brand-guide-mobile.png)

## Reproduce on the local store

The reviewed source text is in [brand descriptions](../../scripts/local-brand-descriptions.json) and [category descriptions](../../scripts/local-category-descriptions.json). These files are editorial data outside the runtime ZIP. The loader looks up native Woo terms by slug. It fills empty descriptions, preserves merchant edits, reports any newly added brand still needing copy and can resume after an interruption. It never creates or reassigns a term. The full WordPress database backup includes the saved descriptions. On staging, content transfer still needs a separately approved import or database restore.

From the StockifyBD root run the following. Substitute `category` for `brand` to check or apply the five category guides.

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-collection-descriptions.php brand check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-collection-descriptions.php brand apply
python -X utf8 tests/local-brand-pages.py
node tests/storefront-preview.cjs --category-guides
python tests/catalog-discovery-audit.py
```

The dry run found 218 blank brand descriptions. The first import filled all 218. A repeat made zero writes. The prior category audit found 209 blank active categories; five now have copy and 204 remain. The brand audit went from 218 blank to zero. All 218 final archive URLs returned HTTP 200 with the stored bilingual text rendered once, one primary heading, a self-canonical link and local noindex. Chrome tested five brand and five category pages at 1440 × 950 and 390 × 844, including product links, metadata, horizontal overflow and category pagination. A first mobile/desktop run exposed an A4TECH example listed under a different term. The corrected archive now cites its assigned 3000N Bangla keyboard combo and G3-300N mouse. The browser run and all-archive HTTP test passed after correction.

For an editorial rollback, restore the previous description in the native term editor (originally blank for the 223 updated terms). Check for later merchant edits before restoring any field. Rerunning the loader with check is read-only. Public search results, click-through and AI citations require a launched site and are unmeasured.

## Rehearsal on a fresh catalog

Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit 6a48571 -CollectionDescriptions`. The disposable MariaDB test seeded 218 independent brand terms and five category terms. The check run left them unchanged. Apply filled 217 brand descriptions and five categories and preserved one prior merchant edit, including its Bangla text. A repeat made zero writes. All 223 native terms were verified by slug after the repeat. Exit 0.

## Manufacturer references and imported terms

Three verified model pages now point to their manufacturer's specifications through the existing product search editor. To reproduce on a fresh authorized import, find each product by the original catalog ID below, check the exact title, and enter the linked URL in **Manufacturer specification or manual URL** if the field is blank. All three local product pages displayed exactly one matching link; a repeat verified the saved URL. Clear that field to undo the addition. The links refer to device specifications. Store prices, service terms and regional accessories are managed separately.

| Source catalog ID | Woo preview ID | Model and source |
| --- | --- | --- |
| 22635 | 2776 | [Xiaomi Sound Pocket](https://www.mi.com/global/product/xiaomi-sound-pocket/specs/) |
| 43161 | 4602 | [JBL Live Buds 3](https://www.jbl.com/LIVEBUDS3.html) |
| 50648 | 5145 | [Xiaomi Wireless Mouse Lite 2](https://www.mi.com/global/product/xiaomi-wireless-mouse-lite-2/) |

The read-only catalog audit counted 6,699 published parent listings mentioning Accessories Vandar across their short or full description. Of these, 6,496 include a six-month service warranty. The owner subsequently confirmed the six-month service warranty and requested the retailer-name change. [Completed rename and full verification](WC-024-retailer-name.md). Inspect a preview of any future edits and retain an original-field backup. The owner offered to supply a redacted Steadfast guide or sample for WC-013; no merchant-specific evidence was supplied in this run.
