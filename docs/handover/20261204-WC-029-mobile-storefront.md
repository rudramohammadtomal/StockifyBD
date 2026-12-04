# WC-029 mobile storefront and self-review

Work locally from `feat/WC-029-mobile-shop`, based on WC-008 at `b6a66f5`. WC-009 is the next roadmap ticket. The latest shared WC-008 handover is on `feat/WC-008-staff-orders` in private draft PR #6. The owner assigned local review to Codex in ADR-0004.

## What the customer sees

Open [the local shop](http://127.0.0.1:8895/?page_id=5). On a phone, tap **Filters**, choose a category, brand, price or availability, and tap **Apply filters**. Sort, remove one selection or clear all from the results. Escape, the close button and the backdrop dismiss an unsubmitted filter sheet. At wider sizes, use the sidebar. With JavaScript off, the same form opens inline. The header search accepts SKU, model, brand and product names. WooCommerce manages prices, product types, sorting and checkout.

On the imported catalog, the first product moved from 1,181 to 300 pixels from the top at 390 × 844. The shop lists 216 category choices (including populated hierarchies) and 218 brand choices. The previous form limited each list to 100. Public shop screenshots are attached in this directory. The home hero and shop banner use the editable homepage featured image.

## Resume and reproduce

1. Start the loopback server from the StockifyBD root with `& '.\Start StockifyBD.cmd'` if port 8895 is free.
2. Run `node tests/storefront-preview.cjs --catalog` for the imported demo. It opens a local Chrome profile, exercises four viewport widths, and saves images under `screenshots/wc029-*.png`. The original WC-004/005 fixed-count tests use the three-product dataset.
3. Run `python tests/verify-local-catalog.py` on this machine for a read-only comparison against the private source export. The media, raw CSV, SQLite databases and private exception list stay on the local machine.
4. Run `./scripts/test-hpos.ps1 -Staff -CheckoutRace` for staff permissions, fulfillment, parallel checkout and restocking using newly created synthetic orders and a disposable MariaDB database. It uses loopback ports 8896 and 8897. Before running `./tests/checkout-delivery.ps1`, copy the complete current theme and commerce plugin into their matching directories in the marked SQLite fixture. Run it separately, with port 8896 free.
5. See TEST-20261204-004 in [the test log](../TEST_LOG.md) for outcomes and limitations. Use the feature branch for continued local development. Roll back the storefront on a test copy by selecting the WC-008 base revision. The redesign has no database migration.

Native Steadfast and Meta remain future tickets. The merchant payment gateway remains deferred. An actual-device Safari check and representative host/staging acceptance remain outstanding.
