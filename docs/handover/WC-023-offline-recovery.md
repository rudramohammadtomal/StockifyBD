# WC-023 · Backup and recovery drill

Based on 26a8872, on the local storefront branch. Reproduce with `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Recovery`. The harness verifies the pinned packages, creates a fresh loopback-only MariaDB instance with two databases, and provisions WooCommerce with HPOS, guest COD and project-owned code. Every order, file, staff action and provider response in this drill is synthetic.

## What survived

Two separate orders each contained two units of an uncounted BDT 129 product. Staff confirmed supplier availability and packed each order. One mock booking received a receipt. The other remained queued. The drill took a consistent SQL dump and archived the two active project plugins, local guard, theme and uploads. It recorded per-file hashes, SQL and archive digests. It restored into an empty, separately named database and a clean WordPress tree with the locked vendor packages and fresh local authentication salts.

The verification read both orders through Woo CRUD and checked their contents, unpaid on-hold status, COD totals, sourcing confirmation and packing. Both retained their mock invoice, expected booking state and receipt count. The scheduled job for the second order remained pending. The uploaded proof file and custom files matched their digests. The restored store blocked outbound WordPress HTTP and email. A named overdue test heartbeat executed once via WP-CLI. A second verification found no extra receipt or changed order.

The recorded run restored **69 hashed files and a 178,699-byte SQL dump**. From starting the new WordPress extraction to a verified store took **50.2 seconds** on the local machine. This interval excludes fixture provisioning and backup creation. The synthetic sample is small. A hosting recovery time or recovery-point guarantee requires an actual encrypted off-host backup, measured backup frequency, retention and a timed staging restore at catalog scale.

## Operator sequence

1. Identify the matching release, database backup, uploads, private evidence and environment configuration. Verify digests and preserve the current store and its post-backup transactions. Keep access private, pause worker execution and block outgoing HTTP, mail, payments and courier or advertising credentials before booting a restored copy.
2. Restore to a separate database and empty docroot. Match PHP, WordPress, WooCommerce, plugins, theme and schema versions. Provision environment-specific secrets separately. Rotating salts invalidates sessions and may invalidate approved booking fingerprints; review queued approvals before any resumption.
3. Compare order IDs, order lines, payment and refund state, shipment invoices, receipts, consent records and scheduled jobs. Reconcile orders created after backup with later records. Review ambiguous deliveries by their original invoice. Never automatically replay a restored queue.
4. Exercise the private store and a harmless scheduled heartbeat. Verify the host scheduler interval and worker identity, backup retention, encryption and restore time. Keep service disabled until the operator and owner agree on the data reconciliation and cutover.
5. Prefer a compatible application rollback when the data remains valid. Where a database restore is required, retain the old installation, reconcile the cutoff gap in isolation and switch only to the approved, verified combination.

The synthetic SQL and media archives are removed with the marked temporary fixture and excluded from Git. The local drill runs without a live merchant contract. WC-013 merchant-specific reconciliation and the hosting scheduler/restore acceptance are still outstanding. No staging, release or provider operations were performed.

## Complete imported catalog photos · local evidence

Run `python tests/catalog-media-recovery.py`. This read-only pass reads the private, original import manifest, places the exact WebP files in a temporary ZIP, restores into a newly allocated directory and compares every restored SHA-256 digest with the filename assigned by the original import. The test ran to completion with exit 0. All **20,355 distinct images** matched. The originals totaled **637,733,614 bytes**, the ZIP **642,211,736 bytes**. Packaging took **206.9 seconds** and independent extraction plus hashing took **251.2 seconds**. Source validation and final scratch cleanup are outside those intervals. This covers all imported catalog images on this drive. It does not measure encrypted off-site retrieval or the future hosting filesystem.

## Database cutoff with the full imported catalog

The combined `-CatalogMigration -Recovery` run recovered 58,643,850 SQL bytes and 75 verified files in 53.5 seconds into a second local MariaDB store. Both mock HPOS orders, courier and cash ledgers, booked receipt, pending shipment, test media and scheduled heartbeat survived. The restored heartbeat ran once. One order created after backup and a later edit to a prior order remained only on the source. All 9,698 restored catalog products and variations then matched their original Woo IDs, import identities, parent relationships, SKUs, prices and stock settings. The separate full-photo restore covers the private imported images. An encrypted off-host restore on the future staging provider remains open.

## Encrypted recovery rehearsal

Use the marked HPOS lab with the saved storefront package. Run from the StockifyBD root with the existing pinned PHP, WooCommerce and MariaDB tools and OpenSSL 3 from Git for Windows:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit fdd8291 -EncryptedRecovery
```

The encryption step packages the consistent database dump, store media/code ZIP and their hash manifest. OpenSSL CMS encrypts this package with AES-256-GCM for a disposable RSA-3072 recipient using OAEP and SHA-256. Only the encrypted envelope is copied to the simulated transfer directory. A separately retained ciphertext digest verifies the retrieved copy; decryption writes to temporary staging and checks the OpenSSL exit status before opening any decrypted ZIP or importing any SQL. An unrelated key and a damaged copy must both fail first.

The ordinary package recovery baseline exited 0. It recovered 77 files and 178,718 SQL bytes in 80.5 seconds. The first encrypted run also exited 0. Its envelope measured 385,360 bytes and the target recovered 77 files, 178,699 SQL bytes and both synthetic COD orders in 84.8 seconds. Durations cover the timed recovery step on loopback. Both runs preserved the booked receipt, one queued shipment, unpaid COD balances and the backup cutoff. The only scheduled action deliberately run during recovery was the test heartbeat.

Temporary fixture keys, dumps and envelopes live on this one computer and are removed with the disposable lab. For hosting, the backup operator needs an approved destination distinct from the store, an independently preserved decryption key and a trusted copy of the expected ciphertext digest. Keep actual credentials and environment-specific WordPress configuration in their approved recovery system. Repeat retrieval on private staging and record custody, retention, backup interval and restore time before signing off. The fixture does not create a production key, register a backup job or upload data.

The editorial regression used a bilingual brand term linked to the ordered product, a manufacturer reference and an explicit six-month warranty. An edit made to the brand after the snapshot remained on the source. The recovered product retained its original brand relationship, exact text, reference and undefined stock. The test checked the target DB was still empty after the invalid envelopes were rejected. The small editorial run recovered 77 files and 179,185 SQL bytes from a 385,844-byte envelope; the timed recovery step took 90.9 seconds.

## Encrypted catalog-scale runs

The database command is `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit fdd8291 -EncryptedRecovery -CatalogMigration`. The full photo command is `python tests/catalog-media-recovery.py --encrypted`. Both use disposable keys and local storage. The photo drill verifies the original import digests and the complete inventory after decrypting, rejecting a damaged envelope and an unrelated key first. Only files under its temporary test directory can be created. See the completed-run entries below or in TEST_LOG before claiming full-scale recovery.

**Full photo result, TEST-WC023-006.** Exit 0. All 20,355 independently restored WebP files matched their recorded SHA-256 names. The originals totaled 637,733,614 bytes, the ZIP 642,211,736 bytes and the encrypted envelope 642,839,628 bytes. Making the ZIP took 300.1 seconds. Encryption, local handoff, negative checks and authenticated recovery took 123.4 seconds. Extracting and verifying every photo took 244.9 seconds. Setup and final removal of the private temporary directory are outside these intervals.

**Full database result, TEST-WC023-007.** Exit 0 on the saved fdd8291 storefront package. The importer paused, resumed and accepted a second run on the completed input. The source and restored WooCommerce catalog each contained 9,698 imported products and variations, including 294 variations, 10 counted-stock records and 9,688 without a quantity. The identity, price and stock SHA-256 matched `d66ed64c6baa46a668418a8cd0ddb5b7c43d42149b57cdd5f795cbbb5050f499`. The separate signature of product names and both saved description fields matched `bcc8e0c9c07b7432fcd03341b77bdae9865aed4ada0909b3b6959e2719520fdb`.

The 58,746,150-byte envelope recovered a 58,482,548-byte SQL dump and 77 verified files. The timed interval from encryption through verification of the restored orders was 59.8 seconds, excluding initial provisioning, import, snapshot creation and the final full-catalog comparison. Two COD orders retained their unpaid balances, sourcing and packing details, one mock receipt and one queued shipment. The heartbeat ran once. One later order, a later edit to an earlier order and a later edit to a brand remained on the source. The recovered copy retained the original warranty and manufacturer link. Tests ran against two fresh local databases with outbound integrations disabled.

**Next acceptance step.** Once private staging and an approved independent backup destination exist, repeat retrieval with the authorized key holder and measure backup age and end-to-end recovery time. Include the private import ledger, its trusted checksum, store configuration and photo manifest in the operator's recovery inventory. Hosting, retention and key custody are open launch gates.

## Campaign report access after recovery

The WC-021 catalog and campaign handovers are on the private GitHub branch at b2c285c. Local test commit 98102c7 extends the encrypted drill for Commerce 0.12.1 and later. Reproduce with `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -BundleCommit b2c285c -EncryptedRecovery`. It checks nine WordPress roles, then revokes campaign-report access for the synthetic content role on the source after the backup.

Before reopening a restored admin area, compare staff access with changes approved since the backup. Reapply later revocations and verify the affected roles in the recovered store. The database backup only represents the roles at its cutoff.

TEST-WC023-008 passed on 9 December 2026. The restore reproduced all nine roles at the cutoff. Four had campaign-report access, five did not. The later removal of content-role access remained effective on the source. Both synthetic COD orders, their mock shipment states and 78 hashed files passed verification in a 50.6-second restore interval. Hosting and off-site retrieval are still open.
