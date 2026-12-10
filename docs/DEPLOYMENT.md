# Deployment, recovery and operational runbook

Initial template. Actual host/path, runtime, commands, cron and backup location must be inspected and filled in by WC-001/WC-023. No deployment performed. Do not execute commands against production from this document without explicit owner approval.

## Environment matrix

| Environment | Access / data | External mode | Verified URL/path |
| --- | --- | --- | --- |
| Local | developer, synthetic DB | mock only | TBD |
| Staging | protected/authenticated, synthetic/redacted authorized clone, noindex | mock; read-only/sandbox only with permission | TBD |
| Production | authorized staff, real DB | explicit feature flags and owner approval | TBD |

## Preflight

- Record repo commit, PHP/WP/Woo/DB versions, HPOS mode, active plugins/theme, current migrations and any pending jobs. Check host quotas, `df -h` and `df -i` if available (read-only), PHP worker limits, cron and backup availability. Inspect actual plan via provider if shared hosting.
- Verify TLS/DNS, private cache bypass for cart/checkout/account/track/REST, upload permissions, secret config and debug settings. Do not expose Git/docs/backups in docroot. No credentials in deployment log.
- Create approved encrypted backups of DB, uploads, custom code and version/config manifest. Off-server destination with access control, capacity and retention. Restore test in isolated environment with external calls disabled. Record measured RPO/RTO and limits rather than promises.
- Confirm owner approval for real fees, contact/branding, legal/policy pages, merchant contracts, consent and launch scope. Payment gateway off. Approve any one-time purchase separately.

## Deployment steps (replace TBD with actual tested commands)

1. Identify exact environment and authorized release commit; no dirty unrelated work. Confirm backup and rollback point.
2. Build/package project-owned plugins and theme; include only deployable required assets, no development cache/vendors beyond necessary runtime, dumps or test data. Record artifact hashes/version if applicable.
3. Stage upgrade, run migrations in controlled order, test representative pages and critical flows. Validate HPOS and extension compatibility. Avoid maintenance window assumptions; agree window if needed.
4. Apply authorized release to production only after review; keep live integration flags off until individually approved. Activate/update only intended components. Never overwrite live uploads/stock/orders or import dev DB.
5. Validate HTTP responses, TLS, admin roles, public browse, cart, no-store tracking/checkout, sitemap/404, cron/queue health, disk/inodes and error logs. Synthetic checkout in staging; production side effect tests separately approved. Record actual results and signoff.

## Cron / queue

Use Woo bundled Action Scheduler. Verify system cron or approved shared-host scheduler, actual command/interval, user and log location. Disable visit-triggered WP-Cron only once alternative works. Document last-run health and action group backlog, locking and retry behavior. Disable live jobs when cloning/restoring staging; ensure stale jobs cannot create duplicate bookings or conversions.

## Rollback and restore

- Trigger conditions: checkout failure, stock inconsistency, critical security leak, duplicate parcel risk, severe availability/performance issue. Pause affected integration/job first if safe and authorized, preserve evidence and avoid replay.
- Roll back compatible code artifact/commit; schema changes may require restore or forward-fix. Never assume code rollback restores order data. Do not blindly restore old DB over newer live orders. Owner-approved reconciliation plan for orders after backup, media and external side effects.
- Restore rehearsal: provision isolated site, disable all external jobs/credentials, restore DB/uploads/custom code, verify counts and representative orders/HPOS/custom tables, run smoke tests and document elapsed time and missing data. Record test run.

## Deployment record template

- Date/UTC, operator, owner authorization, environment, commit/artifact:
- Backup reference and verified restore evidence (no access secrets):
- Commands actually run and outcomes:
- Migration/version/flag changes:
- Smoke/TEST_LOG evidence:
- External actions explicitly approved or none:
- Rollback availability / known issues / signoff:

WC-002 development only: local loopback demo on 8895, test installations are CLI-only. Never copy .local/, wordpress/wp-config.php or stockifybd-local.php to hosting. Use a representative isolated MySQL/MariaDB environment for later release evidence. No staging or production host, rollback exercise, external cron or deployment was accessed.

WC-010 has an explicit mock-only v1-to-v2 schema upgrade. Stop the isolated queue and back up Woo, options, Action Scheduler and both courier ledgers before migration on a retained copy. Restore into a separate offline copy for rollback; inspect all sending and ambiguous invoices before any worker runs. The disposable migration check and commands are in the [WC-010 handover](handover/20261204-WC-010-staff-bookings.md).

### WC-015 customer pages and error handling

Use `wp stockifybd pages setup` on an authorized staging installation for seven editable drafts. Publish through Pages after reviewing the terms, translations, returns, support details and refund arrangements. The `--local-preview` flag is restricted to loopback and labels local previews with noindex. Keep those flags and the demo DB on the development machine.

For nginx include [the server snippet](store-errors.nginx.conf) inside the site's server block with its root pointing at WordPress. It preserves the status and can serve static errors when PHP is down. Configure upstream error interception only for appropriate storefront HTML routes. Retain API/private responses and WordPress's recoverable 404. On a different host map its native 403/429/500/503 error handling to the four corresponding static files, preserve each HTTP status and verify response headers on staging. Roll back by removing the snippet and reloading a validated configuration. No live host changes have been made.

### WC-014 mock finance schema v5

On an authorized disposable MariaDB installation run `wp stockifybd courier install`. The operator command checks the mock guard, table engines and keys before enabling the version. Local SQLite browsing does not install these tables. An administrator visit upgrades staff capabilities; finance, administrators and shop managers receive the reconciliation capability. Finance can work without access to addresses or private order notes.

Before upgrading a retained staging copy, pause mock workers and back up Woo/HPOS, role and schema options, Action Scheduler and all courier tables. Preserve later finance evidence separately if rolling back after staff have recorded reviews. Restore the pre-upgrade database and matching plugin versions together in isolation, verify receipt IDs, events, access records and worker settings, then resume. Do not erase reviews or lower the version option on an active database. The disposable test restores an actual v4 logical dump of the four courier tables under another prefix and compares checksums; a full hosting restore remains a release task.

## WC-016 public-site preflight and rollback

Review the [search checklist](SEARCH_DISCOVERY.md). Check the WordPress environment, Reading visibility, Woo coming-soon setting, sitemap XML and privacy rules before allowing public indexing. Keep staging access-controlled. Confirm actual pretty URLs and cache headers on the host. If rolling back, disable the optional SEO schedule before restoring the preceding plugin and theme; the previous code ignores the new metadata. Preserve old URL mappings and reconcile any slugs changed since deployment before removing the new redirect handler. No schema migration is involved.

Apply the [WC-022 cache bypass rules and acceptance checks](handover/WC-022-cache-and-performance.md) at the host before enabling a shared cache. The PHP plugin alone cannot control responses a proxy serves before WordPress runs.

The [local recovery drill and rollback sequence](handover/WC-023-offline-recovery.md) cover hybrid file/database recovery and prevention of side-effect replay. Record actual hosting and merchant evidence before release.

Review the [WC-025 package and acceptance record](handover/WC-025-release-readiness.md) before proposing staging work. The generated ZIP contains only the project theme and three plugins. Runtime and data are separate.

For a public Nginx origin, the optional [static catalog photo and dynamic cache configuration](store-cache.nginx.conf) was exercised with two guests and an edited product in a disposable local store. Apply only after reviewing the eventual host’s server root, active locations and inherited caching. [Rehearsal and limitations](handover/WC-022-cache-and-performance.md).

The local WC-024/WC-023 rehearsal verified the full product-only catalog across import, resume and restore. Repeat the cutoff and restore drill with the actual staging host before scheduling public cutover. [Local measurements](handover/WC-023-offline-recovery.md).

WC-016 release content includes native term descriptions and product source fields saved in the WordPress database. Rehearse the approved content transfer and recheck the real archive URLs on staging. The runtime ZIP alone contains no catalog copy. [Editorial coverage, source records and pending imported warranty review](handover/WC-016-collection-descriptions.md).

WC-023 · The encrypted recovery rehearsal uses a single envelope containing the dump, site files and manifest. Verify the independent digest, decrypt to staging, check authentication and inventory, then import into the empty isolated target. [Local reproduction and outstanding hosting checks](handover/WC-023-offline-recovery.md).
