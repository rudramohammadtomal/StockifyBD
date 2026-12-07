# Imported retailer name and service warranty

The owner confirmed the six-month service warranty wherever an imported product states it and requested replacing Accessories Vandar with StockifyBD. The operation covers imported long and short descriptions, including draft listings. It replaces only a case-insensitive match for the former retailer name with or without whitespace. Domain suffixes and link paths stay as supplied. Local or staging link acceptance is separate from name replacement.

## Local backup and recovery

The prepared private ledger at `.local/catalog-import/wc024-retailer-preimages-v1.jsonl` contains the exact original values of 6,778 affected fields on 6,776 imported products. Its size is 27,532,116 bytes. SHA-256 is `e0efb765576cb3d49d9b2528dc0da2a4dab70f16a6e5e277e5e94434a787df6c`. The ledger and checksum stay outside Git. Product titles contained no matches. The scan included drafts and product variations; the affected records were 6,703 published and 73 draft parent products. The pre-change visible-text audit reported 6,699 published parents mentioning the former retailer and 6,496 containing the six-month service warranty phrase.

The local updater uses WordPress saves, the import identity, checksum-verified preimages, a catalog lock and transactions of 50 rows. An interrupted apply resumes from the existing ledger and skips already matching fields. Divergent edits are reported for review. A rollback requires deliberate operator action, the same backup and matching post-change fields. The normal product-only import now uses the identical substitution for new rows. Product identities, stock, prices and warranty text have no requested changes.

From the repository root run the local WP-CLI against `wordpress` and `scripts/update-local-retailer-name.php`. The modes are check (count current matches), prepare (create a new protected local ledger), apply, verify and rollback. Use the authorized local editor for apply or rollback. Once a ledger exists, reuse it. Example of a read-only post-run check:

```powershell
.local/php/php.exe -d memory_limit=768M .local/wp-cli.phar --path=wordpress eval-file scripts/update-local-retailer-name.php verify
```

The first 50 applied rows passed exact verification before the full run started. Use the eventual verification entry below to distinguish a completed run from an intermediate checkpoint.
