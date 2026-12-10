# Changelog

Record user-visible changes by release or milestone. This is not a substitute for DEV_LOG, Git history or TEST_LOG. Do not assign a release version until the team establishes its versioning policy.

## Unreleased

### Documentation
- 2026-12-02: Prepared WordPress/WooCommerce master requirements and repository collaboration kit. Revised previous framework-neutral proposal to native COD, custom theme/plugins, optional deferred payment, native Steadfast tracking and zero mandatory recurring software dependency policy.

### Application
- None implemented or verified by this kit.

## Entry template

- Added:
- Changed:
- Fixed:
- Security:
- Migration / compatibility / rollback:
- Deferred / known issues:
- Ticket IDs, commit/PR, test evidence and release date:

### WC-001 / WC-002 local development

Preserved the original three-product theme, added a version-checked offline fixture installer and a local-only transport guard. No customer-facing release.

### WC-003

Added the StockifyBD Commerce plugin and local classic cart/checkout provisioning, enabled native guest COD in the demo, and added a disposable MariaDB order-storage test.

### WC-004

The homepage now has editable WordPress content and featured media. Shoppers can navigate by department and brand, see stock with prices, and use Woo’s product gallery. No new paid dependencies.

### WC-005

Shoppers can search by SKU, model, brand or localized alias and narrow results by category, brand, availability and BDT price. Single hits stay on the results page. New model and alias fields are editable in WooCommerce.

### WC-006

Guest COD now supports Bangladesh address fields and 64 bilingual district options. Local delivery starts at ৳70 for Dhaka district and ৳130 for the remaining districts. Both native WooCommerce shipping rates are editable.

### WC-007

Source-to-order items display “Available to order” and can accept multiple independent orders without a quantity. Counted items and variations follow Woo's stock limit. Repeated COD submissions are guarded per checkout. Accepted COD orders enter On hold, and the receipt tells the customer to pay on delivery.

### WC-008

The new Order desk supports manual phone/Facebook COD orders, district-based delivery, supplier verification, staff confirmation, packing and private notes. Existing WooCommerce order and payment statuses retain their financial meaning. The storefront uses the owner's Stockify logo, navy and orange colors and matching browser icon.

### WC-029

The shop now puts products on the first phone screen. A mobile filter sheet and desktop sidebar offer category, brand, price and availability. Shoppers can remove individual choices and keep filters when sorting. Category and brand selectors include the full available lists and accept Bangla slugs. The homepage, archives and product details share the revised header and card styling.

### WC-009

Added an opt-in local courier simulation for packed synthetic COD orders. It records one mock parcel intent and can return either two supplied history events or a current status only. Standard checkout and staff packing do not start a courier job.

### WC-010

Fulfillment staff can preview and confirm single or bulk mock bookings, see each parcel outcome, and check an unclear result against its existing invoice. The mock worker protects against duplicate submissions and worker restarts.

### WC-011

Customers can track a saved mock shipment on StockifyBD in English or Bangla. Guest receipts issue one-time private links. Signed-in customers can track their own orders from My Account. The page distinguishes courier events, status-only updates and store milestones, and shows when the saved update was last checked.

### Existing branch integration

Integrated WC-001 through WC-011 and WC-029 on main after local testing. New development resumes from main. See the [integration audit](handover/20261204-existing-branch-integration.md).

### WC-012

Private order tracking now ingests repeated full-history mock responses and records changed status-only observations. Customers see the last verified result during a failed check. Staff can inspect the mock worker and request a bounded refresh.

### WC-015

Added bilingual About, Terms, Returns, Cookies, Delivery and payment, Contact and Shopping FAQ pages; a searchable 404 and four hosting fallback pages. Updated the storefront to orange and white and reduced first-visit asset transfer. The return policy covers unopened change-of-mind returns and verified manufacturing defects within seven days.

### WC-030

Product identity and price precede the gallery on phones. Quantity and Add to cart stay together, with expandable delivery information. A successful add links directly to guest checkout and checkout links back to the cart. The theme uses system type and the native Woo gallery, variations and forms.

### WC-014

Finance staff can record collection and payout evidence for delivered, refused or partially delivered mock COD parcels. The screen flags mismatched cash, fees or net payouts, tracks units awaiting inspection and retains each correction. A changed source-to-order line must be verified before dispatch.

### WC-031

The storefront renders headings, lists, tables, emphasis and links pasted into product descriptions as text. Existing catalog entries benefit immediately when viewed.

## 2026-12-06 · Main integration

Merged mock tracking updates, COD reconciliation, editable store policies and error pages, mobile product and checkout improvements, and pasted product formatting.

## 2026-12-06 · WC-016

Added search and sharing controls for products, articles, pages, categories and brands. Product offers respect source-to-order inventory. Native sitemaps exclude private and duplicate URLs. Old slugs redirect directly to current content. Editors can link product manuals, review a bounded SEO report and enable a daily batch check.

WC-032 adds a six-result search dropdown, cart quantity and device preference, scroll restoration, a redesigned account dashboard, editable Browse navigation and product-specific discovery previews.

WC-017 limits product photo derivatives to three Woo sizes, prevents storefront thumbnail generation, adds a read-only file budget report and hardens duplicate image imports under concurrency.

WC-018 adds private item-level return, warranty and complaint requests under Woo order details, a support inspection workflow and a read-only operational finance screen. Commerce plugin 0.10.0.

WC-019 adds optional campaign measurement on the cookie policy, first/last approved campaign labels and a mock event queue with consent withdrawal and expiry. The default storefront keeps measurement off.

WC-020 adds a consented server-only mock Purchase when staff first confirm a COD order. Marketing plugin 0.2.0.

WC-020 marketing plugin 0.3.0 adds opt-in mock shopping events and browser/server event matching. Purchase stays server-only at first staff confirmation. No vendor script or external transport.

WC-021 adds the private RSS product feed and the Product campaign page template. Marketing plugin 0.4.0 shares ID and product-group mapping between the feed and mock events.

WC-022 · Commerce 0.11.0 protects personalized store responses and revalidates catalog prices and availability.

Commerce 0.11.1 · Clarified the two-day call, cancellation, paid-return refund and optional substitute on four bilingual store pages.

Marketing 0.4.1 · Verify the advertised variation is actually selectable at its feed destination. Report nonmatching listings for merchant review.

Commerce 0.12.0 adds an editable 100-product homepage collection, local search-interest selections and progressive product cards. The import and recovery harness now verifies the full product-only catalog in a disposable HPOS store.

WC-016 · Added editable bilingual copy to every local brand archive and buying guides to five categories. No runtime dependency or schema change.

WC-013 · Added an offline checker for sanitized Steadfast samples. Recurring cost added: BDT 0.

WC-024 · Imported product descriptions now use StockifyBD and retain original warranty wording. Product costs, prices and inventory received no edits.

WC-023 · Added a local encrypted backup/restore acceptance test for orders, catalog data, site files and mock courier state. The storefront runtime is unchanged.

WC-024 · Added a repeatable local rollback test for retailer-name edits and documented recovery when a merchant has since edited a description.

WC-023 · The offline recovery suite now verifies encrypted restoration of all imported product photos alongside the existing catalog and order recovery tests.

WC-021 · StockifyBD Marketing 0.4.2 supports the private feed review. Each exported variation uses its own part number when available.

WC-021 · Added local Dashboard → Campaign orders with separate placed and staff-confirmed COD values. The private correction report can filter product names that start with a unique existing brand.

WC-021 · Marketing 0.5.1 excludes shared or unpriced variation choices from single-item view reporting. Unique saleable choices retain their variation ID.

WC-032 · Commerce 0.12.2 adds variation SKU prefixes to suggestions and full results, including Bangla digits. Exact SKU suggestions now apply the parent product’s search visibility.

WC-035 · StockifyBD theme 0.7.1 marks Bangla buying guides, underlines archive breadcrumbs and keeps keyboard focus within mobile filters. The local catalog now groups all published products into named categories, corrects misleading brand labels and links both older power-bank archives to the complete collection. [Catalog corrections](handover/20261210-WC-035-catalog-discovery.md).

WC-035 · Six product listings now show a verified brand. The local QCY PB20A, JBL Live Buds 3 and Xiaomi Wireless Mouse Lite 2 listings now show exact-model primary photos.

WC-036 · Added English and Bangla buying advice to the remaining 201 directly populated category archives. [Handover](handover/20261210-WC-036-category-guides.md).

WC-037 added descriptive alternative text to six featured earbud and smartwatch primary photos in the local catalog. [WC-037 handover](handover/20261210-WC-037-product-image-descriptions.md).

WC-038 adds primary-image descriptions to ten Amazfit watch listings. [WC-038 handover](handover/20261210-WC-038-smartwatch-photos.md).

WC-039 adds accessible primary-photo descriptions to ten Amazfit smartwatch listings. [WC-039 handover](handover/20261210-WC-039-smartwatch-photos.md).

WC-040 adds accessible descriptions to ten smartwatch primary images. [WC-040 handover](handover/20261210-WC-040-smartwatch-photos.md).

## 2026-12-10 | WC-041

Added image-specific descriptions to 1,394 previously blank watch photos and a guarded local importer with browser verification. The 503 reviewed product pages now have descriptions for every featured and gallery photo. [Handover](handover/20261210-WC-041-smartwatch-gallery.md).

## 2026-12-10 | WC-042

Added visually verified alternative text for Power Banks product photos. The category importer preserves existing reviewed text and verifies the original file before writing. [WC-042 handover](handover/20261210-WC-042-power-bank-photos.md).

## 2026-12-10 | WC-043

Stockify Manager now provides order operations and a Search visibility screen for managers. The new SEO plugin audits product content, photos, stock handling and Bangladesh store configuration. [WC-043 handover](handover/20261210-WC-043-stockify-manager.md).

## 2026-12-10 | WC-044

Added image-specific descriptions for all featured and gallery images on the 458 selected Router products. The local catalog now has no published Router product with a featured photo lacking a description. [WC-044 handover](handover/20261210-WC-044-router-photos.md).
