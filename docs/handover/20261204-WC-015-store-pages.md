# WC-015 · Orange and white storefront and customer pages

Based on WC-012 at `c541018`. Branch `feat/WC-015-store-pages` is for local review. Seven bilingual editable pages have been provisioned on the local demo. The primary support telephone and seven-day terms are owner-approved. Read [policy decisions and sources](../POLICY_RESEARCH.md) before changing customer commitments. Refund payout times and production publication still need owner review.

Local preview is at http://127.0.0.1:8895/. The linked footer policies and missing-page search are available there. The existing browser test passed the updated brand at 1440 and 390 pixels. See TEST_LOG for final verification. Preserve existing editor changes when rerunning page setup. The fast launcher applies PHP script caching when the demo is next started. No production changes or courier bookings.

## Verification and follow-up

The storefront implementation checkpoint is `dbd8958`. The final review also includes responsive hero image sizing, the nginx server snippet, HPOS setup checks and repeatable browser measurements. See [TEST-20261204-010](../TEST_LOG.md), [hosting instructions](../DEPLOYMENT.md) and [the decision comparison](../POLICY_RESEARCH.md).

Open [returns](http://127.0.0.1:8895/returns-and-refunds/), [terms](http://127.0.0.1:8895/terms-and-conditions/), [cookies](http://127.0.0.1:8895/cookie-policy/), [about](http://127.0.0.1:8895/about-us/) or [a real missing page](http://127.0.0.1:8895/stockifybd-missing-product-test/). Use the footer for all seven links. Run `node tests/storefront-preview.cjs --pages` to reproduce the mobile and desktop screenshots in the local screenshots directory. The store preserves edits in WordPress Pages. The refund method and payout deadline are awaiting owner approval. Optional Woo attribution stays off until consent work. The review branch includes WC-012. Review WC-012 before integrating WC-015. WC-013 depends on the courier contract. WC-016 can build on the page inventory.

To repeat speed measurements on the prepared demo, run `node tests/storefront-preview.cjs --performance`. On the next manual start, `Start StockifyBD.cmd` enables optional OPcache and makes one successful anonymous warm-up request. Personal pages and checkout never use shared HTML caching. Test numbers and their limitations are in the test log.
