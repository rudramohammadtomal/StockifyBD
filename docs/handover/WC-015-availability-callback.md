# WC-015 · Availability calls and customer choice

When a sourced item cannot be supplied, staff call within two days of order placement. For an inspected manufacturing defect, staff call within two days of inspection if the replacement is unavailable. The two anchors interpret the owner’s two-day callback instruction for the respective situations. The customer may cancel an unpaid COD order, choose a refund for an approved paid claim, or accept an available alternative in the same price range with comparable specifications. Confirm the model and exact price before sending a substitute. For a paid claim, confirm the payout method, amount and expected date directly. There is no automatic phone call, refund transfer or product substitution.

The About, Terms, Returns and Shopping FAQ previews in the local store now carry this wording in English and Bangla. The four original page bodies matched their original content hashes before updating. Their Woo/WordPress page IDs and publication status were preserved. For existing local previews use:

```powershell
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/update-local-availability-pages.php check
.local/php/php.exe .local/wp-cli.phar --path=wordpress eval-file scripts/update-local-availability-pages.php apply
```

Both commands exited 0. A second check reported all four already current. The updater skips edited, locked or unrecognized pages. A guest HTTP read on all four named routes returned the callback wording in both languages. `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Pages` passed on a disposable HPOS store, including new drafts, collision handling, rerun, preservation of an editorial revision and the new policy assertions. Review customer-facing text before publishing on a real site. Previous wording can be restored through WordPress revisions or the saved previous page default. No DB migration or paid dependency.
