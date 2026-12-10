# WC-036 · Bilingual category buying guides

All 201 directly populated WooCommerce categories with blank descriptions now have an English buying guide followed by its Bangla counterpart. The other 24 descriptions were preserved. The editorial manifest lists the additions in descending order of assigned product count, with ties sorted by slug. This measures catalog size. Traffic data was unavailable. The largest were Smartwatches (401), Earphone (293), Grooming (252), Home Appliances (244), and Car accessories and Wired Earphones (221 each).

For example, the smartwatch guide explains what to check before choosing wrist calling. The wired earphone guide distinguishes USB-C audio support from a 3.5 mm jack. The mini UPS guide tells shoppers to read voltage, polarity and current on both their router and ONU. Category terms, URLs, product assignments and launch settings did not need edits.

## Reproduce locally

From the StockifyBD root with its guarded preview configured, use these commands. The importer preserves existing editor copy. Review the dry run before applying.

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-collection-descriptions.php category check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-collection-descriptions.php category apply
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/setup-local-collection-descriptions.php category check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file tests/local-category-guide-coverage.php
```

The first check reported 201 ready and 24 current. After applying, a second check reported 225 current and zero pending. Compared with the private pre-edit SQLite backup, exactly 201 term descriptions changed, all previously empty category fields. The coverage test verified both saved paragraphs and the rendered Bangla language attribute for all 225. Its first version included parent terms with only descendant products. Reading the raw term count aligned the test with the original catalog audit.

Chrome loaded Smartwatches, Earphone and Grooming at 390 and 1440 pixels. All six views returned HTTP 200, showed the English and Bangla guides alongside products, marked the Bangla passage correctly and fit the viewport. External requests were blocked. Browser sampling covers those three archives. Live rankings, customer traffic and screen-reader speech were outside this local run.

## Recovery and handover

The source for review is [the category manifest](../../scripts/local-category-descriptions.json). WooCommerce editors can maintain individual guides in Products → Categories. The offline pre-edit backup is at `.local/wc036/before-guides.sqlite`. For selective recovery, compare terms by ID against that backup and clear only formerly blank fields that still match the WC-036 text. Preserve subsequent editorial changes. A Git revert alone does not remove descriptions already saved in a database.

This ticket adds local editorial content and verification only. Hosting, off-host recovery and merchant-specific Steadfast acceptance remain open. See the [project review](20261210-stockifybd-project-review.md) for the other release decisions.
