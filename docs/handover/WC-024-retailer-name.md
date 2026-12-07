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

Full apply finished. The first 50 rows were already current and a further 6,726 were updated. The independent verify pass read all 6,776 originals and matched the exact expected bytes of every affected field. All 6,496 published parent listings with the six-month warranty phrase retained it. The catalog audit found zero visible former retailer mentions. The full source verifier reported zero differences for identity, stock, pricing, taxonomy and media on all 9,698 mapped products and variations.

The regenerated private feed passed tests/validate-local-feed.py with 8,253 offers, 277 variations, 7,454 sourced items, 28,249,881 bytes and zero old retailer matches. The local JBL Live Buds 3 product page returned HTTP 200 with StockifyBD and the six-month service warranty.

## Recovering from a later merchant edit

From the StockifyBD root run the following against a disposable MariaDB fixture:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit fdd8291 -RetailerRollback
```

TEST-WC024-004 exited 0. The test creates 52 imported products and one independent product. The updater prepared a backup of both description fields on all 52. A second preparation refused to replace it. Adding bytes to the private test copy caused apply to stop before any product changed. The first 50 listings then applied and the second pass completed the remaining two.

A merchant changed the long description of draft listing 52 after the rename. Rollback committed listings 1–50 and began the next transaction. On encountering the merchant's edit, the transaction rolled back its attempted change to listing 51 and preserved both the draft and its later description. In the fixture an operator then explicitly chose the renamed wording for that one field. Rollback completed, a repeat had no effect, and reapplying the rename succeeded. Every phase checked the price, SKU, publication state, counted or undefined inventory, and both descriptions, including the warranty. The independent listing stayed intact. The ledger and its checksum matched the original.

For an actual conflict, record the product ID and field reported by the updater, keep a separate copy of the current merchant text, and establish which wording the owner wants before continuing. Completed batches of 50 may already have reverted. Keep the original private ledger and trusted checksum in the approved backup set alongside the catalog. The shop database backup by itself cannot reconstruct these originals. The rehearsal covers an edit saved before rollback and uses mock orders and synthetic listings only.

After adding the disposable fixture, the read-only verify command above was run again on the existing local preview. It exited 0 with all 6,776 original records matching and zero changed.
