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
