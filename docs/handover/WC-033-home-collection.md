# WC-033 · Rotating homepage collection

The editable homepage shows up to 100 distinct public WooCommerce parent products on each visit or refresh. Uncounted products that staff source after an order are eligible. Draft, password-protected, hidden, search-only and explicitly sold-out items are excluded. The current Woo price and add-to-cart or variation control appear on each card. The shop catalog and order stock settings are independent of this homepage selection.

## Bangladesh search interest

Daraz Bangladesh lists Awei T29 Pro and smartwatches in its public “Most searched products” section. The imported store has a matching Awei T29 Pro Gaming Earbuds listing (SKU T29), along with the smart-watch and smartwatches categories. When available, the homepage includes that exact product and three independently sampled watches within the first 12 cards. Other positions rotate across the eligible catalog. This is a Bangladesh marketplace signal with an unspecified measurement period. It does not establish national Google search volumes or rank the entire country's products. No source website is contacted during a visit. [Daraz Bangladesh](https://www.daraz.com.bd/11-11-sale)

In WordPress, edit the assigned static homepage under Pages. Its shortcode block now contains `[stockifybd_home_collection skus="T29" categories="smart-watch,smartwatches"]`. Supply up to six priority product SKUs and four category slugs. Remove both lists for a fully random selection. Product and category changes still use the native Woo editor. To refresh the evidence, collect a dated Bangladesh report for the intended product category, match only genuine catalog models, and update the shortcode. Google Trends Explore can export relative top searches by geography and category. [Google Trends Help](https://support.google.com/trends/answer/4355000)

## Loading and verification

One short-lived ID list avoids randomly sorting product tables or writing a cache per visitor. A new page samples without replacement, checks current eligibility, renders the first 12 complete cards and includes real names and links for the remainder. As shoppers scroll, the browser requests signed groups of at most 12 through local Woo AJAX. Each request rechecks visibility and returns current Woo controls. If a request fails, links remain usable and the shopper can retry. Without JavaScript, a link displays all photos and prices server-side. The selection does not use analytics, visitor IDs, advertising services or browser storage.

`node tests/storefront-preview.cjs --home-rotation` passed at 1440 × 950 and 390 × 844. Both visits and refreshes produced 100 unique products, more than 50 changed products per tested refresh, the exact model and three category matches near the top. After scrolling through all batches, every product had its price and Woo action, order stayed consistent and there was no horizontal overflow. Adding a deferred product on mobile updated the cart badge. The no-script view also returned all 100 prices. The original six-product mobile baseline had a median load of 704 ms. Rendering 100 complete Woo cards up front measured 1,516 ms. The progressive version measured 716, 652 and 596 ms, with a median of 652 ms over loopback. Actual hosting results and transferred bytes vary with the chosen images.

Run `scripts/update-local-home-collection.php` with local WP-CLI to replace only the known old shortcode on the original local demo homepage. New installations use the shortcode in the local storefront setup. For rollback, restore the previous shortcode using the homepage editor. No schema or product inventory changes are required.

[Desktop preview](wc033-home-desktop.png) · [Mobile product grid](wc033-collection-mobile.png).

On the disposable MariaDB store, `scripts/test-hpos.ps1 -HomeCollection -Pages` passed the normal COD checkout, page defaults and small-catalog cases. Products with no entered price are excluded. Explicitly free products (price zero), unmanaged stock and backorders are eligible. Hiding or selling out a product removed it from the selection, and a changed price appeared on a freshly rendered card. An initial run exposed a Woo lookup row with a zero minimum for an item with no entered price. The corrected eligibility check distinguishes that case by verifying a nonempty stored price.

The browser also simulated a failed deferred request. Product links remained usable and retry filled in the same selected cards in place. With JavaScript disabled in Chrome, the homepage fallback link opened a fully rendered list of 100 distinct products with prices.

## Catalog edits while a shopper has the homepage open

From the StockifyBD root run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit 100bd2f -HomeCollection -NginxCacheTest .local/wc015-nginx/nginx-1.30.8/nginx.exe`.

The fixture creates 24 public, priced products with uncounted inventory and warms the homepage ID list with those products. A guest requests the real homepage through the local Nginx configuration and keeps its original URL for the next twelve cards. The fixture hides one selected product, marks a second sold out, and changes a third product from BDT 450 to BDT 715. The guest requests the same group again, then repeats the request after every product in that group has been withdrawn. This exercises the point when the shopper scrolls to load the cards. Already-rendered cards are outside this test.

**TEST-WC033-003 passed on 9 December 2026.** The original twelve-card URL returned ten current cards in the same relative order after the edits. The sourced product retained its native Add to cart button. WooCommerce added one unit to the guest cart at BDT 715. After all twelve were withdrawn the same URL returned an empty group. Each group response had private, no-store headers. The store used disposable HPOS data with outbound HTTP and email blocked. Repeat on private staging when its cache configuration is available.
