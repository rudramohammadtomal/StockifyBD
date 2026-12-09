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

## Private catalog correction report

Run `.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/build-local-catalog-feed.php review` from the StockifyBD root. Open `.local/feeds/stockifybd-catalog-review.html` on this computer. Use the issue filter or browser Find, then follow the name to the WooCommerce product editor. Variation links open the parent editor and show the exact variation ID to edit. Each row shows the first unmet requirement. Run the review again after a correction. Run the same command without `review` when ready to rebuild the private XML.

Both modes share one Woo catalog scan and a writer lock. Each replaces only its own file after successful completion, outside WordPress. A review of an empty or wholly ineligible catalog can still finish. Group parents have no offer of their own. Unpublished products are outside the scan. The report omits protected and hidden product names and SKUs. Each MPN in an exported variation comes from that variation's selected attribute. Native WooCommerce supplies its GTIN.

TEST-WC021-004. Independent read-only comparison covered 9,628 published records, including 123 group parents, 8,253 offers and 1,252 exclusions. Of the exclusions, 1,211 need a verified brand or identifier, 31 need a positive price, seven need a local image, two need copy and one needs an exact variation selection. All 1,252 editor link targets matched the database. The review preserved the previous XML digest. Desktop and mobile Chrome checks filtered all identifier rows, returned to all issues and checked the viewport width. Run `python -X utf8 tests/catalog_review.py` and `node tests/storefront-preview.cjs --catalog-review`.

The private report also offers an “Identifier with a brand suggestion” filter. It recognizes a unique existing store brand at the start of a Woo product or variation name, ignoring case and repeated spaces. Ambiguous prefixes, duplicate brand names, words appearing later in the title and names shorter than three characters produce no suggestion. Verify the suggestion on the item or its packaging before assigning the native brand. For a variation, check that the brand applies to the parent product. The full local report contained **171 suggestions** across 165 products and six variations. No catalog entry was assigned automatically.

## Overlapping variation options

WooCommerce can select the first matching child when a shopper submits an actual cart choice. A landing-page URL shared by more than one published child cannot identify the item being advertised. The private feed now leaves affected variation rows in the correction report. A mock product view on that URL identifies the parent group. Actual add-to-cart and purchase events still take the variation ID from the cart or order line.

TEST-WC021-007 · On the previous package, `scripts/test-hpos.ps1 -BundleCommit 46a1612 -VariationLinks` exited 1 on an overlapping choice. With the matcher corrected, `scripts/test-hpos.ps1 -VariationLinks` exited 0. The test covers a wildcard sibling, two published variations with the same choices, a private sibling, a missing price, incomplete selections and unique choices. Products, prices and stock in the real catalog are read-only throughout the audit.

The corrected runtime was packaged at 3a31d41 and passed the focused `-BundleCommit 3a31d41 -VariationLinks` test. Regeneration still produced 8,253 offers and 277 valid variation links. The 1,252 excluded offers include one existing unselectable variation. Checkout behavior and real catalog data were preserved.

Current handoff for the native editor regression: the test selected the correct checkbox on the synthetic shop-manager page, but its wait for a success query parameter and checked box failed. The full catalog report and the separate Woo CRUD correction test passed. The imported preview catalog was read-only. Resume in `tests/staff-preview.cjs --catalog-brand` and rerun the packaged feed suite.
