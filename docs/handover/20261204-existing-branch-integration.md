# Existing branch integration audit · 4 December 2026

## GitHub history

GitHub default branch `main` was at `2efe59f` before integration. WC-011 was at `96555c4`. The six original pull requests went into earlier feature branches. For every row below, the merge commit's file tree matched its feature tip byte for byte. The proposed revert's file tree matched the destination branch immediately before the original merge. None of the rollback pull requests had been merged.

| Merged PR | Destination | Feature | Merge commit | Rollback PR |
| --- | --- | --- | --- | --- |
| #1 | WC-002 | WC-003 commerce | `de8d36d` | #8 |
| #2 | WC-003 | WC-004 storefront | `18011ae` | #9 |
| #3 | WC-004 | WC-005 catalog search | `19ae686` | #12 |
| #4 | WC-005 | WC-006 Bangladesh checkout | `7cf7deb` | #10 |
| #5 | WC-006 | WC-007 checkout retries | `991d745` | #11 |
| #6 | WC-007 | WC-008 staff orders | `50a84ca` | #7 |

WC-011 already contained every original implementation, including WC-029, WC-009 and WC-010. The six GitHub merge commits added ancestry on the older feature branches. A merge preview for each returned WC-011's same tree, `f840661c6624fc18c068eda311909ae77ed1b538`. The branch audit compared the real remote refs, not just local branch names.

## Local verification

All 12 remote feature tips passed PHP and JavaScript syntax checks across 94 distinct historical file versions. The functional checks below ran on the combined WC-011 source. Use the marked local SQLite lab for SQLite tests and separate disposable HPOS stores for each courier suite. Run HTTP suites using ports 8896 and 8897 sequentially. The catalog preview uses the imported local store on port 8895.

| Area | Reproduction |
| --- | --- |
| WordPress and WooCommerce baseline | Run WP-CLI `eval-file tests/local-smoke.php` in the guarded SQLite fixture. |
| Homepage, shop and product views | Run `node tests/storefront-preview.cjs --brand` and `node tests/storefront-preview.cjs --catalog`. The latter exercises the shop at 320, 390, 768 and 1440 px, category/brand navigation, filter and sort controls, SKU lookup and fallback without JavaScript. |
| Catalog accuracy and search | Run `python tests/verify-local-catalog.py` and WP-CLI `eval-file tests/catalog-ranking.php` in the marked SQLite fixture. All 9,698 imported rows matched. Read-only HTTP probes also checked English and Bangla brand and model terms, and exact SKU and model identifiers with both numeral systems. |
| COD delivery rates and address handling | Run WP-CLI `eval-file tests/district-rates.php` in the SQLite fixture and `./tests/checkout-delivery.ps1`. |
| Couriers and migrations | Run `./scripts/test-hpos.ps1 -Courier`. |
| Staff operations, booking recovery, concurrent checkout and restocking | Run `./scripts/test-hpos.ps1 -Staff -Bookings -CheckoutRace`. |
| Private order tracking | Run `./scripts/test-hpos.ps1 -Tracking`. |

The local checkout and courier tests use synthetic orders. Native Steadfast remains mock-only, payments remain COD, and production acceptance is outstanding. Resume from the integrated `main` for WC-012.

## Final GitHub state

The [integration commit](https://github.com/rudramohammadtomal/StockifyBD/commit/5b8cfe0e5f3617a1d99c7138f7156fd6f6a4e6a1) is on `main`. Its complete tracked file tree matches the tested WC-011 tree. Each of the 12 audited feature tips is an ancestor. After GitHub confirmed the merge, the owner-authorized rollback PRs #7–#12 were closed. GitHub returned state CLOSED and no merge timestamp for all six. Zero PRs remained open. All historical branches were retained. This update covered source control and local verification only.
