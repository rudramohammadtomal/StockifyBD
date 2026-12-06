# WC-014 · COD reconciliation

Working branch `feat/WC-015-store-pages`, base `c03671c`. The owner chose the full launch catalog. Staff verify supplier availability for the current sourced products and quantities before packing and again before booking. An edited line needs a fresh confirmation. Historic packed sourced orders without the new verification can be reopened in the Order desk, confirmed and packed again.

## Staff workflow

Open **Order desk → Mock COD reconciliation** in the marked MariaDB lab. Select a booked consignment. The courier outcome alone never fills in cash. Enter the consignment and collection statement reference, COD due after any documented partial adjustment, actual collection, known courier charges and the count delivered or inspected for each line. A documented quote lets finance flag a fee discrepancy. Leave the settlement fields blank until the merchant has payout evidence. A zero settlement is an explicit value.

Match the settlement amount, batch, line and UTC statement time. Negative amounts represent a confirmed debit. A refused parcel can owe fees even though the customer paid nothing. Multiple consignments can share a payout batch. A payout line belongs to one consignment. Staff correct mistakes by saving a new revision with a reason. The history shows who recorded each change and the corresponding amounts and item counts. A matched financial record can still have units awaiting physical inspection.

## Local rehearsal

| Mock outcome | Booked COD | Due from customer | Collected | Courier charges | Confirmed net |
| --- | ---: | ---: | ---: | ---: | ---: |
| Delivered, two units | ৳1,070.50 | ৳1,070.50 | ৳1,070.50 | ৳70.00 | ৳1,000.50 credit |
| Refused, two units | ৳1,070.50 | ৳0.00 | ৳0.00 | ৳130.00 | ৳130.00 debit |
| Partial, one of two units | ৳1,070.50 | ৳570.25 | ৳570.25 | ৳70.00 | ৳500.25 credit |

These amounts are synthetic. Customer delivery fees and actual carrier charges are independent. The refused case later recorded both units physically inspected; repeating the action preserved quantities. The store did not book a real parcel, collect money or mark a Woo order paid. Production use requires verified Steadfast payout records, charge rules and real settlement sign conventions. Matching several instalments for a single consignment remains a live-contract question.

Reproduce with `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Finance`. See [test evidence](../TEST_LOG.md), [deployment and rollback](../DEPLOYMENT.md) and [the catalog decision](../decisions/ADR-0003-inventory-and-cod.md).
