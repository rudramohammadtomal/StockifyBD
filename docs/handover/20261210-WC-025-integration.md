# StockifyBD branch review and page gallery

## Branch review

Reviewed 23 GitHub branches on 10 December 2026. The starting main tip was 8be717c with no open pull requests. The WC-032 branch contained WC-016, all other local development branch tips, and all prior main commits. Its 53 commits beyond main included the WC-033 homepage handover at c0c3aa5. The six revert branches belong to closed PRs #7 through #12. They represent earlier proposed rollbacks and were left intact.

## Local evidence

The SKU regression on c0c3aa5 reproduced the partial variation SKU miss. A second run found that using a singular WordPress lookup could surface a hidden parent for an exact SKU. The correction in be27bd5 passed the HTTP, desktop and mobile search checks with English and Bangla digits. Both suggestion and full-result routes returned one parent for two matching variations. The Woo hide-out-of-stock setting and disabled child cases passed.

The combined local run used `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Shopping -ReadmeGallery -HomeCollection -NginxCacheTest .local/wc015-nginx/nginx-1.30.8/nginx.exe`. It verified the two-guest cart, updated homepage prices and stock, sourced-product add to cart, private responses, static image reuse and the signed-in account and Browse views.

The release package for be27bd5 has SHA-256 `7a14a912d92fd73442527d4d3d4e9b75f8614b93d66de90996b63b7bbbb0ebb4`. The separate archive verifier checked 52 PHP files, four scripts and three PNGs. All tests used loopback fixtures and mock integrations. The current project has no private staging site. Hosting, off-host restoration and merchant-specific courier acceptance remain open.

TEST-WC025-008 passed. The packaged candidate handled 11 distinct mock invoices and preserved receipts across repeated staff submissions and simulated worker exits. In the two-worker checkout, a duplicate submission produced one order. Last-unit and variation trials each accepted one shopper, and cancellation restored inventory once. Two legitimate sourced-product orders left inventory undefined. [Integration PR #13](https://github.com/rudramohammadtomal/StockifyBD/pull/13).

## README coverage

The README indexes 61 screenshots of the distinct store page templates, checkout and tracking states, account endpoints, merchant tools, retained Woo block pages, draft policies and error pages. The two unpublished policies were previewed in a disposable authorized staff session. Customer examples, case records and receipts in the documentation use synthetic data. Existing product, category and brand templates are represented with local catalog examples. TEST-WC025-009 records the final gallery verification.

The packaged gallery and public-demo capture both exited 0. The final gallery contains 61 WebP files totaling 2,168,690 bytes. Verified all local image and document targets in the README and development guide. The legacy cart and checkout show the loaded test item.

## Merge verification

PR #13 merged into main at `0590142919280a8ce6f2c02b34cdae9add62796a`. Its tree exactly matched the reviewed head `635e7fa9fef698587025acd985120e53c1e2ec25`. The local main checkout fast-forwarded from 8be717c. No repository CI checks were configured for the PR. TEST-WC025-008 and TEST-WC025-009 supply the local acceptance evidence. The six closed revert PRs and their branches were preserved.
