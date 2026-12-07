# WC-021 · Local product catalog feed

Based on f06ca83 on the existing storefront branch. The feed lives outside the WordPress webroot at `.local/feeds/stockifybd-catalog.xml`. No public endpoint, automatic upload, scheduled fetch, merchant account, analytics tag or paid service is configured.

## Generation and merchant controls

From the StockifyBD root run `.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/build-local-catalog-feed.php`. The command is limited to WP-CLI on a local loopback BDT store. It works with the marketing plugin inactive. It pages published products and variations in ID order in groups of 128, reads WooCommerce data, and makes one RSS 2.0 XML file. A process lock serializes writers. The generator writes to a temporary file next to the target and replaces the target only after a successful flush. A failed or empty generation keeps the last complete export. No catalog, stock, order or image changes are made.

- A simple item uses its Woo product ID. A variation uses its own Woo ID and its parent’s ID as `item_group_id`. The parent represents the group and has no separate offer row. The parent view reports `product_group`. A URL that selects a complete matching variation reports `product` and the variation ID. AddToCart and Purchase use the same ID helper.
- Products staff source after an order remain eligible with `available for order` and the `source_after_order` label. Counted available stock uses `in stock`. Explicit out-of-stock products stay `out of stock`. Stock quantities and dispatch policy are untouched.
- Unmarked condition defaults to **new** by owner decision. Use a Woo product attribute named Condition for an explicit new, used or refurbished value. Recognized bracketed title and labeled description values can also supply the condition. Unrecognized attribute values require review. A Discontinued product tag excludes the product and its variations. A hidden, password-protected or unpublished listing is excluded.
- The feed uses the current storefront BDT price, with regular and sale prices when applicable. It uses local product images and parent fallback for variations. Brand, valid check-digit GTIN or explicit MPN supplies the manufacturer identifier. SKU alone does not establish an MPN. Console diagnostics count excluded rows and print up to five example Woo IDs per reason.
- In **Pages → Add Page**, select **Product campaign**. Edit the headline, text, images and Woo product blocks or shortcode using the native editor. Only an explicitly enabled local marketing mock with a valid grant can measure a campaign visit. GA4 stays off.

## Full local catalog

`python tests/validate-local-feed.py` independently parsed the finished XML and compared public product IDs and variation parents to the demo catalog in read-only mode. It found **8,254 offer rows**, including **7,455 sourced after ordering**, **793 out of stock** and **6 counted in stock**. The 278 variations belonged to 115 exported groups. All 8,254 emitted items used condition new. The 28,365,854-byte file contains loopback product and image URLs and is a local review artifact.

The generator skipped 1,211 rows missing a brand or usable identifier, 31 without a positive price, seven missing a usable local image and two missing usable copy. Variations with an ineligible parent cannot bypass the visibility rule. The 123 variable parents examined are group containers, not extra offers. Fix listing data in Woo and regenerate to include more products. No identifier was invented for the exclusions.

Use `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Feed` to reproduce the isolated checkout, browser/server event comparisons, availability and condition checks, XML parsing, campaign editor test, competing build and interrupted-file replacement test. No live platform accepted or fetched the file. Meta's Product Item reference lists the availability values used in this local catalog. Individual Shop surfaces can have narrower eligibility. [Meta Product Item reference](https://developers.facebook.com/docs/marketing-api/reference/product-item)

Rollback is code-only. No database migration. The last generated private file can be retained for review or regenerated on demand. Keep the local output and its loopback URLs out of release packages. Public catalog publishing needs a separate decision and a verified host.

## Variation links · 7 December 2026

A full check of the previous export found that Woo variation 9515 has no selectable attributes and opens product group 487. The storefront correctly reported the group on this page. Marketing 0.4.1 now verifies the Woo selection when constructing the feed. The feed skips a row when the product page cannot select the advertised variation exactly. It records the reason and example Woo IDs so the merchant can correct the listing. The Woo product and stock settings are preserved. Keep the group/variation as imported until the merchant confirms the intended sellable options; a defined selection can then make the row eligible on regeneration.

The regenerated local feed has 8,253 offers, including 7,454 sourced after order, 793 explicitly out of stock and six counted in stock. All 277 emitted variations across 114 groups matched their parent URLs and exact mock ViewContent IDs. All 8,253 offers use condition new. XML size 28,364,979 bytes. Other exclusions are unchanged. Run the private feed builder, `python tests/validate-local-feed.py` and `.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/feed-variation-links.php`. All exited 0. The isolated `scripts/test-hpos.ps1 -Feed` also passed the new no-option variation regression and the browser and server shopping journey.
