# WC-025 · Local release review

Production signoff is pending. From the StockifyBD root run `python scripts/build-review-bundle.py 3ab3e43`. Two builds of the same source commit produced an identical 172,729-byte ZIP with 63 files. The SHA-256 checksum was `27c389d4d07c1705bcb0c3d1cf1a0ff2bf9259721a0452e18416cf1ee29299c0`. Inspect the private local artifact at `.local/releases/StockifyBD-3ab3e43ba7f2.zip`. The builder checks every archived file against its tracked Git blob. The first attempt rejected a Windows line-ending conversion. Both builds passed after selecting LF for the archive operation.

The bundle contains the custom theme and commerce, courier and marketing plugins. WordPress, WooCommerce, uploads, config, keys, store data and developer tooling are provisioned separately. The package is for review and does not activate plugins, publish products or enable integrations.

| Before any production decision | Evidence or action still required |
| --- | --- |
| Customer-facing policies | Two-day callback and customer choice confirmed. Support agrees a refund method and expected date for each approved paid claim. Review final bilingual policy before public launch. |
| Host and operations | Private staging target and access, actual renewal cost and quotas, encrypted off-host backup and restore, verified host cron, TLS and shared-cache bypass. Rehearse rollback and reconcile newer orders. |
| Catalog | 9,698 source rows reconciled on the demo. Source permalinks were absent. Review redirects, one shared variation URL, outstanding feed identifiers and final host URLs. |
| Courier | WC-013 needs a dated merchant contract and sanitized samples. Verify status and receipt semantics with separate approval. Keep live bookings, callbacks and side-effect workers disabled. |
| Staging acceptance | Repeat guest COD, staff supplier confirmation, recovery, two isolated carts, tracking, customer policies, feeds and indexed/public URL tests on the approved staging environment. |
| Release decision | Record reviewed commit, bundle checksum, acceptance results, owner signoff and rollback owner before scheduling deployment. Online payments and external advertising integrations stay deferred. |

Current branch: `feat/WC-032-shopping-experience`. Local work after WC-020: WC-021 feed 157591c; WC-022 cache/privacy 26a8872; WC-023 recovery 60b6162; WC-024 migration 3ab3e43. The branch has not been pushed or merged as part of this work. The review package and private catalogs remain on this computer.

The additional package check, `python tests/review-bundle.py StockifyBD-3ab3e43ba7f2.zip`, passed PHP lint on all 50 packaged PHP files, Node syntax checks on all three JavaScript files and PHP GD decode on all three PNGs. The other seven files are static HTML and CSS covered by the Git content checks.

## Current packaged runtime evidence

The current candidate archive contains source commit `89461ae6103b97811d3bd462471a3d4077eb5394`, commerce 0.11.1 and marketing 0.4.1. The filename is `.local/releases/StockifyBD-89461ae6103b.zip`, 173,238 bytes, with SHA-256 `caf779fe8c23f0a1aec539bfd69298a55626b1e673b0704b3b9ce42a425baa07`. All 63 Git blobs matched. The standalone ZIP check passed 50 PHP, three JavaScript and three PNG files. The `-BundleCommit` option on the HPOS harness verifies the archive and unpacks it into a new fixture before WordPress bootstraps. Only the offline environment guard, fixture settings, pinned WordPress and free Woo core are provided outside the ZIP. The test does not copy the working theme or plugins over the packaged files. Checkout, mock events, feed and the two-guest proxy checks passed from this candidate. The two-day callback was also verified on the local desktop and mobile returns page. The owner confirmed that a private staging site has not yet been provisioned; actual hosting and release approval remain pending.

The 89461ae packaged staff, claims, cache policy and finance checks also passed. The delivered fixture reconciled BDT 1,070.50 less BDT 70 to BDT 1,000.50; the refused fixture recorded the BDT 130 courier debit. These are offline fixture amounts.

## Candidate including the rotating homepage

Runtime source commit `6a4857192ded873ac38b51458b85417cc1edfcb6` contains commerce 0.12.0 and marketing 0.4.1. Running `python scripts/build-review-bundle.py 6a48571` twice reproduced the same 65 files and 177,083 bytes, SHA-256 `84c28c2f994ba004ab1c015ca1400b49bf2fd31de4bbf3338df7447bc89eda63`. Running `python tests/review-bundle.py StockifyBD-6a4857192ded.zip` checked all 51 PHP files, four JavaScript files and three PNGs. The archive is kept locally under `.local/releases/`. The two-day callback, rotating homepage and full database recovery evidence are linked from project status.

On the packaged candidate the combined run passed guest HPOS COD, staff supplier confirmation, feed/event ID parity, private claims and two-shopper Nginx checks including updated prices, sold-out products and reusable static photos. It then stopped because the archived legacy finance installer correctly rejected a database already upgraded by the feed/claims checks. The isolated finance upgrade needs a fresh disposable database. Reproduce the packaged checks with two invocations of `scripts/test-hpos.ps1`: first `-BundleCommit 6a48571 -Staff -Feed -Claims -NginxCacheTest .local/wc015-nginx/nginx-1.30.8/nginx.exe`, then `-BundleCommit 6a48571 -Finance -HomeCollection`.

The fresh packaged `-BundleCommit 6a48571 -Finance -HomeCollection` run completed with exit 0. All four legacy courier table checksums matched after restore, and the v4-to-v5 upgrade ran twice. Staff confirmed availability before dispatch. Delivered COD reconciled BDT 1,070.50 less BDT 70 to BDT 1,000.50; refusal recorded no collection and a BDT 130 debit. Partial delivery, corrections, replay, unpaid order state and restocking passed. The same package passed the small-catalog homepage checks including uncounted stock, backorders, prices and publication visibility.

The exact 6a48571 runtime passed two further offline runs of scripts/test-hpos.ps1. With -BundleCommit 6a48571 -Tracking -CheckoutRace, the prior tracking schema upgraded, private account and guest access passed, two shoppers competed for one item, repeated submissions created one order, and two sourced orders retained undefined stock. With -BundleCommit 6a48571 -Polling on a fresh fixture, the earlier courier schema upgraded, full-history and status-only events deduplicated, throttling and reconciliation passed and the COD payment state stayed unpaid.

The fresh -BundleCommit 6a48571 -Bookings fixture also passed. Staff previews required the correct role and approval, concurrent single/bulk submissions and worker exits reconciled, and all 11 mock invoices had the expected submit counts and unpaid COD state. Keep the local editorial data with the database backup for future staging. [Reproduction and content checks](WC-016-collection-descriptions.md).

GitHub checkpoint fdd8291 includes all five editorial, contract and retailer-rename commits requested on 7 December. The remote WC-024 handover matched local Git blob edbcb15bf9ea3e71781e6a91cc53bc8e138d0f20. The local WC-023 encrypted recovery follow-up uses the storefront package built from this exact commit. [Recovery handover](WC-023-offline-recovery.md).

## Recovery-tested candidate on GitHub

The private storefront branch was verified at `10d887c16299b52edd60520a84be3d94a98b3a77` after the four recovery commits were pushed. GitHub returned the same recovery handover blob as the local commit, `0033cdac96da93696965c83c22fb27c71803128d`.

TEST-WC025-007. Run `python scripts/build-review-bundle.py 10d887c` twice and then `python tests/review-bundle.py StockifyBD-10d887c16299.zip` from the repository root. Both builds exited 0 and produced the same 177,083-byte ZIP. SHA-256 was `6775ab8c8c4b01e5a71e67f77ece198ff5dbf7c94dd954402e230b44cf0e00be`. All 65 files matched their Git blobs. The archive checks passed for 51 PHP files, four JavaScript files and three PNG images. The other seven files are static assets. A separate ZIP member comparison against StockifyBD-fdd829102424.zip matched every file path and all 65 file contents byte for byte. This connects the pushed candidate to the preceding local HPOS recovery test. Actual hosting and off-site recovery acceptance still require private staging.

The next local candidate, 46a1612, adds the private campaign dashboard. Its review ZIP contained 66 tracked runtime files and 179,674 bytes, SHA-256 `1867dd47bbd23e2f574dff0e7205bdfb6dae1e78dda34aff7b6936506a774cc2`. Running `python tests/review-bundle.py StockifyBD-46a1612143c6.zip` passed 52 PHP, four JavaScript and three PNG checks. The local catalog report and all order data remain outside the ZIP.

Runtime 3a31d41 includes the variation matcher correction. ZIP `StockifyBD-3a31d41e1b4c.zip` had 66 files and 179,993 bytes, SHA-256 `e2309f48241842e6ac7572bde769a69e5a2c728a9669db0dce9dc5465e69be7c`. Standalone package checks passed on 52 PHP files, four JavaScript files and three PNGs. See TEST-WC021-008 for the focused regression and the combined browser check.

TEST-WC021-009 passed on package 3a31d41 using -Feed -CampaignReport -VariationLinks together. The 66-file package SHA-256 was e2309f48241842e6ac7572bde769a69e5a2c728a9669db0dce9dc5465e69be7c. Private staging and off-host recovery remain open.
