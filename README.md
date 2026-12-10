# StockifyBD

StockifyBD is a single-store WooCommerce shop for electronics and accessories in Bangladesh. Shoppers can search in Bangla or English and order with cash on delivery. Staff confirm supplier availability before packing products sourced after an order.

<table>
<tr><th width="72%">Desktop storefront</th><th width="28%">Mobile storefront</th></tr>
<tr><td><a href="docs/screens/home.webp"><img src="docs/screens/home.webp" alt="StockifyBD homepage with its rotating electronics collection"></a></td><td><a href="docs/screens/home-mobile.webp"><img src="docs/screens/home-mobile.webp" alt="StockifyBD homepage on a phone"></a></td></tr>
</table>

[Page gallery](#page-gallery) · [Run locally](#run-locally) · [Test the store](#test-the-store) · [Project handover](#project-handover) · [Feature review and owner decisions](docs/handover/20261210-stockifybd-project-review.md)

## Shopping and fulfillment

| Area | How it works |
| --- | --- |
| Discovery | The homepage rotates up to 100 eligible products. Search accepts SKUs, models, brands and Bangla digits. Typing the start of a variation SKU can return its parent product. |
| Inventory | Leave quantity tracking off for items staff source on demand. Enable it for counted products or individual variations. |
| Checkout | Guest COD checkout supports 64 districts. The configured delivery rates are ৳70 for Dhaka district and ৳130 elsewhere. Staff can edit both rates in WooCommerce. |
| Fulfillment | The order desk supports manual sales, availability confirmation and packing. Staff can rehearse booking, tracking, reconciliation and returns with the local mock courier. |
| Merchant tools | The custom plugins provide SEO controls, a catalog feed, consent-based campaign reporting and media reuse. The theme and plugins require no paid subscription. |

## Page gallery

Select a section, then select a screenshot to view it at full size. Catalog images show the local demo. Order, account and staff screens use synthetic records. Product, category and brand listings each share a template. The active cart and checkout use classic WooCommerce forms. The original block pages and draft policy templates are labeled separately.

<details>
<summary><strong>Catalog and search</strong></summary>

| Page | Page |
| --- | --- |
| **Rotating homepage collection**<br>[![Rotating homepage collection](docs/screens/home-collection.webp)](docs/screens/home-collection.webp) | **Shop**<br>[![Shop](docs/screens/shop.webp)](docs/screens/shop.webp) |
| **Shop on mobile**<br>[![Shop on mobile](docs/screens/shop-mobile.webp)](docs/screens/shop-mobile.webp) | **Mobile filters**<br>[![Mobile filters](docs/screens/filters.webp)](docs/screens/filters.webp) |
| **Category archive**<br>[![Category archive](docs/screens/category.webp)](docs/screens/category.webp) | **Brand guide**<br>[![Brand guide](docs/screens/brand.webp)](docs/screens/brand.webp) |
| **Product details**<br>[![Product details](docs/screens/product.webp)](docs/screens/product.webp) | **Product details on mobile**<br>[![Product details on mobile](docs/screens/product-mobile.webp)](docs/screens/product-mobile.webp) |
| **Search suggestions**<br>[![Search suggestions](docs/screens/suggestions.webp)](docs/screens/suggestions.webp) | **Suggestions on mobile**<br>[![Suggestions on mobile](docs/screens/suggestions-mobile.webp)](docs/screens/suggestions-mobile.webp) |
| **Bangla search results**<br>[![Bangla search results](docs/screens/search-results.webp)](docs/screens/search-results.webp) | **Empty search**<br>[![Empty search](docs/screens/empty-search.webp)](docs/screens/empty-search.webp) |
| **Campaign landing page**<br>[![Campaign landing page](docs/screens/campaign.webp)](docs/screens/campaign.webp) | **Local sample article**<br>[![Local sample article](docs/screens/hello-world.webp)](docs/screens/hello-world.webp) |

</details>

<details>
<summary><strong>Cart, checkout and tracking</strong></summary>

| Page | Page |
| --- | --- |
| **Cart**<br>[![Cart](docs/screens/cart.webp)](docs/screens/cart.webp) | **COD checkout**<br>[![COD checkout](docs/screens/checkout.webp)](docs/screens/checkout.webp) |
| **Order confirmation**<br>[![Order confirmation](docs/screens/confirmation.webp)](docs/screens/confirmation.webp) | **Tracking entry**<br>[![Tracking entry](docs/screens/tracking-entry.webp)](docs/screens/tracking-entry.webp) |
| **Bangla tracking entry**<br>[![Bangla tracking entry](docs/screens/tracking-bangla.webp)](docs/screens/tracking-bangla.webp) | **Private shipment history**<br>[![Private shipment history](docs/screens/tracking.webp)](docs/screens/tracking.webp) |
| **Tracking on mobile**<br>[![Tracking on mobile](docs/screens/tracking-mobile.webp)](docs/screens/tracking-mobile.webp) |   |

</details>

<details>
<summary><strong>Customer account</strong></summary>

| Page | Page |
| --- | --- |
| **Sign in**<br>[![Sign in](docs/screens/account-login.webp)](docs/screens/account-login.webp) | **Password recovery**<br>[![Password recovery](docs/screens/password-recovery.webp)](docs/screens/password-recovery.webp) |
| **Account dashboard**<br>[![Account dashboard](docs/screens/dashboard.webp)](docs/screens/dashboard.webp) | **Order history**<br>[![Order history](docs/screens/account-orders.webp)](docs/screens/account-orders.webp) |
| **Order details and service requests**<br>[![Order details and service requests](docs/screens/account-view-order.webp)](docs/screens/account-view-order.webp) | **Downloads**<br>[![Downloads](docs/screens/account-downloads.webp)](docs/screens/account-downloads.webp) |
| **Saved addresses**<br>[![Saved addresses](docs/screens/account-edit-address.webp)](docs/screens/account-edit-address.webp) | **Account details**<br>[![Account details](docs/screens/account-edit-account.webp)](docs/screens/account-edit-account.webp) |
| **Edit billing address**<br>[![Edit billing address](docs/screens/address-billing.webp)](docs/screens/address-billing.webp) | **Edit shipping address**<br>[![Edit shipping address](docs/screens/address-shipping.webp)](docs/screens/address-shipping.webp) |

</details>

<details>
<summary><strong>Help and store policies</strong></summary>

| Page | Page |
| --- | --- |
| **About StockifyBD**<br>[![About StockifyBD](docs/screens/about-us.webp)](docs/screens/about-us.webp) | **Contact**<br>[![Contact](docs/screens/contact.webp)](docs/screens/contact.webp) |
| **Shopping FAQ**<br>[![Shopping FAQ](docs/screens/shopping-faq.webp)](docs/screens/shopping-faq.webp) | **Delivery and payment**<br>[![Delivery and payment](docs/screens/delivery-and-payment.webp)](docs/screens/delivery-and-payment.webp) |
| **Terms and conditions**<br>[![Terms and conditions](docs/screens/terms-and-conditions.webp)](docs/screens/terms-and-conditions.webp) | **Returns and refunds**<br>[![Returns and refunds](docs/screens/returns-and-refunds.webp)](docs/screens/returns-and-refunds.webp) |
| **Cookie preferences and policy**<br>[![Cookie preferences and policy](docs/screens/cookie-policy.webp)](docs/screens/cookie-policy.webp) | **Local sample page**<br>[![Local sample page](docs/screens/sample-page.webp)](docs/screens/sample-page.webp) |

</details>

<details>
<summary><strong>Staff and merchant tools</strong></summary>

| Page | Page |
| --- | --- |
| **Order desk**<br>[![Order desk](docs/screens/sbd-orders.webp)](docs/screens/sbd-orders.webp) | **New manual COD order**<br>[![New manual COD order](docs/screens/manual-order.webp)](docs/screens/manual-order.webp) |
| **Packed order**<br>[![Packed order](docs/screens/packed-order.webp)](docs/screens/packed-order.webp) | **Mock courier bookings**<br>[![Mock courier bookings](docs/screens/sbd-courier.webp)](docs/screens/sbd-courier.webp) |
| **Mock COD reconciliation**<br>[![Mock COD reconciliation](docs/screens/sbd-cod-review.webp)](docs/screens/sbd-cod-review.webp) | **Order finance**<br>[![Order finance](docs/screens/sbd-order-finance.webp)](docs/screens/sbd-order-finance.webp) |
| **Returns and warranty desk**<br>[![Returns and warranty desk](docs/screens/sbd-cases.webp)](docs/screens/sbd-cases.webp) | **Individual service case**<br>[![Individual service case](docs/screens/service-case.webp)](docs/screens/service-case.webp) |
| **Product editor**<br>[![Product editor](docs/screens/product-editor.webp)](docs/screens/product-editor.webp) | **Campaign orders**<br>[![Campaign orders](docs/screens/campaign-orders.webp)](docs/screens/campaign-orders.webp) |
| **Catalog corrections report**<br>[![Catalog corrections report](docs/screens/corrections.webp)](docs/screens/corrections.webp) |   |

</details>

<details>
<summary><strong>Error pages</strong></summary>

| Page | Page |
| --- | --- |
| **Missing page · 404**<br>[![Missing page · 404](docs/screens/error-404.webp)](docs/screens/error-404.webp) | **Access denied · 403**<br>[![Access denied · 403](docs/screens/error-403.webp)](docs/screens/error-403.webp) |
| **Too many requests · 429**<br>[![Too many requests · 429](docs/screens/error-429.webp)](docs/screens/error-429.webp) | **Server error · 500**<br>[![Server error · 500](docs/screens/error-500.webp)](docs/screens/error-500.webp) |
| **Maintenance · 503**<br>[![Maintenance · 503](docs/screens/error-503.webp)](docs/screens/error-503.webp) |   |

</details>

<details>
<summary><strong>Retained WooCommerce pages and draft templates</strong></summary>

The demo retains the original block-based cart and checkout pages. The two policy screenshots are previews of unpublished starter content. Customers use the store policies shown above.

| Page | Page |
| --- | --- |
| **Earlier cart**<br>[![Original WooCommerce block cart](docs/screens/legacy-cart.webp)](docs/screens/legacy-cart.webp) | **Earlier checkout**<br>[![Original WooCommerce block checkout](docs/screens/legacy-checkout.webp)](docs/screens/legacy-checkout.webp) |
| **Draft privacy template**<br>[![WordPress privacy draft](docs/screens/draft-privacy.webp)](docs/screens/draft-privacy.webp) | **Draft returns template**<br>[![WooCommerce returns draft](docs/screens/draft-returns.webp)](docs/screens/draft-returns.webp) |

</details>

## Run locally

On the prepared Windows workstation, run the launcher from the StockifyBD repository and open [the local storefront](http://127.0.0.1:8895/).

```powershell
& '.\Start StockifyBD.cmd'
```

Press Ctrl+C in the launcher to stop the preview. A fresh clone contains the custom code, documentation and tests. The local database, media library and vendor packages are provisioned separately. For a new test environment, follow the [local development guide](docs/LOCAL_DEVELOPMENT.md) and its [pinned package manifest](scripts/offline-packages.json).

## Test the store

From the prepared repository root, the following commands create isolated WooCommerce stores on loopback. The fixtures use HPOS and native COD with external HTTP and email blocked.

```powershell
# Guest checkout and stock reservation
.\scripts\test-hpos.ps1 -CheckoutRace

# English and Bangla search, account navigation and Browse
.\scripts\test-hpos.ps1 -Shopping

# Store policy pages, customer account screens and staff gallery
.\scripts\test-hpos.ps1 -ReadmeGallery
```

With the prepared demo running on port 8895, `node tests/storefront-preview.cjs --readme-search` refreshes the branded search and earlier Woo block page screenshots. The gallery also includes screenshots from the [homepage](docs/handover/WC-033-home-collection.md), [shopping](docs/handover/WC-032-shopping.md) and [campaign dashboard](docs/handover/WC-021-campaign-order-dashboard.md) test runs.

The [test log](docs/TEST_LOG.md) records the commands, outcomes and limits of each run. Release checks still require private staging, an off-host recovery rehearsal and merchant acceptance. Live courier bookings are off and online payments are deferred.

## Project handover

| Start here | Contents |
| --- | --- |
| [Current status](docs/STATUS.md) and [task board](docs/TASKS.md) | Verified work, owners, blockers and next actions |
| [Build guide](ECOMMERCE_CODEX_BUILD_GUIDE.md) and [collaboration rules](AGENTS.md) | Store requirements, development workflow and production safeguards |
| [Architecture](docs/ARCHITECTURE.md) and [integration contracts](docs/INTEGRATIONS.md) | Theme, commerce, courier and marketing responsibilities |
| [Development log](docs/DEV_LOG.md), [changelog](docs/CHANGELOG.md) and [handovers](docs/handover/) | Implementation history, operator notes and ticket evidence |
| [Local development guide](docs/LOCAL_DEVELOPMENT.md) and [cost register](docs/COST_REGISTER.md) | Setup, verification commands and running costs |
