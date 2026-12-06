# StockifyBD progress report

6 December 2026 · Local store review

A guest can find an item by SKU, choose a variation, add it to the cart and reach cash-on-delivery checkout. Staff can also enter a phone order and record confirmation and packing. The next gap in that journey is after dispatch. Staff can rehearse bookings and customers can see private tracking with the mock courier. Real Steadfast updates and COD payouts still need verification.

| Feature | What works today | What still needs attention |
| --- | --- | --- |
| Storefront and search | The orange-and-white store has an editable homepage, product and category pages, Bangla and English search by name, SKU, model and brand, and mobile catalog filters. | Integrated search and filters are on main. The new product layout and store policies are on the review branch. |
| Catalog and availability | The import audit matched 9,404 products and 294 variations. Ten rows had an explicit stock quantity. The other 9,688 kept quantity tracking off, so the import did not turn a blank quantity into zero. | Of 28,109 original photo links, 6,585 returned 404. These are link counts. A product can have usable photos alongside missing ones. Seven simple products and 113 variations had no source photo links. |
| Guest checkout | The store accepts COD across 64 districts. Delivery is ৳70 in Dhaka district and ৳130 in the other 63. Tests cover duplicate submissions, two buyers ordering the last counted unit and cancellation with restocking. | Online payments are deferred. Orders for sourced items still depend on staff confirming supply before dispatch. |
| Order desk and delivery | Staff permissions, manual orders, confirmation, packing, mock single and bulk bookings, and private tracking are on main. The review branch also handles duplicate history events and carriers that report only a current status. | The live courier adapter needs the merchant contract and authorized testing. Returns, partial deliveries and COD payout reconciliation are open. |
| Customer policies | Seven editable pages cover the store, terms, cookies, returns, delivery and payment, contact, and shopping questions in English and Bangla. | The seven-day terms are recorded. The owner still needs to settle how and when a COD refund is paid if a replacement is unavailable, and approve the texts before publication. |
| Search visibility and launch | Branded error pages and earlier local speed measurements are available. Live booking is off. | Technical SEO and GEO, the media audit, consent and Meta Conversions API, staging checks and a backup/restore rehearsal are still on the roadmap. Public launch and production speed are unverified. |

## Mobile product review

On a 390-pixel-wide phone preview, the demo product name moved from 560 to 186 pixels below the top of the screen. Its price now sits above the photo. The Add to cart button moved from 763 to 582 pixels down, next to a labeled quantity field. Shoppers can open the full-size image or check delivery and return terms without losing their place.

A successful add now offers Checkout alongside View cart. Guest checkout gives customers a Back to cart link and fits the address fields into one column on phones. In the browser tests, going back kept the item and quantity. A touch device skips the full-size hover lens on first load. Desktop keeps hover zoom. No additional frontend library, service or subscription was introduced.

[Mobile product](wc030-product-mobile.png) · [Desktop product](wc030-product-desktop.png) · [Mobile guest checkout](wc030-checkout-mobile.png)

## Review and handover

WC-030 is ready for review on `feat/WC-015-store-pages`, based on `e128f76`. The theme and repeatable checks are in `887b793`. The branch includes the earlier WC-012 and WC-015 work. Integrate the reviewed branches before starting another branch. No deployment, payment or real courier action was part of this review.

The [test log](../TEST_LOG.md) records the December 6 run, the local demo product used, and commands for reproducing the screenshots. Catalog evidence is in the [import audit](20261204-WC-008-staff-catalog.md). See the [courier contract requirements](../STEADFAST_API.md), [store policy decisions](../POLICY_RESEARCH.md) and [task board](../TASKS.md) for the remaining work.
