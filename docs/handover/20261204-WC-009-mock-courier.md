# WC-009 mock courier handover

Branch `feat/WC-009-mock-courier` starts from the reviewed WC-029 branch at `acf652d`. The public API inventory starts at `99f3e41`. The first plugin implementation is `1f8558c`. Review the [contract ledger](../STEADFAST_API.md), [storage decision](../decisions/ADR-0005-courier-mock.md) and TEST-20261204-005 in [the test log](../TEST_LOG.md). Continue development from the head of the [private ticket branch](https://github.com/rudramohammadtomal/StockifyBD/tree/feat/WC-009-mock-courier).

## Verified outcome

The final offline HPOS suite exited 0 on the implementation at `026b062`. Five eligible parcels had five distinct pending actions and five mock receipts. Full-history fixtures supplied two events apiece and status-only fixtures supplied zero. Duplicate queue requests and duplicate workers preserved the same shipment. The tests forced an interrupted write, rejected a cancelled order and an edited COD total, repaired a missing job, and retained receipts after deactivation and reinstallation. No courier account or shipment endpoint was contacted. The production-mode gate was tested in a standalone PHP process.

## Run locally

From the StockifyBD root use `./scripts/test-hpos.ps1 -Courier`. It starts a fresh loopback MariaDB with a random test database password, installs the pinned WordPress/WooCommerce packages, activates the project plugins, runs the commerce baseline and creates synthetic unpaid COD orders. WordPress HTTP, mail, automatic cron and the async queue runner are blocked in the fixture. Test logs contain synthetic references. The persistent storefront and its imported catalog are separate.

The fixture exercises the same operator commands that WC-010 can build on:

1. `wp stockifybd courier install` explicitly creates or repairs schema v1 in a mock local/staging MariaDB database with WooCommerce active. Activation itself only registers the component. The SQLite storefront lacks the required row locking.
2. `wp stockifybd courier queue <synthetic-order-id> --profile=history` queues a marked, packed, unpaid BDT COD order. Use `--profile=status` for a current observation with no history. The fixture sets the private synthetic-order marker. Standard storefront and staff orders do not receive it.
3. `wp action-scheduler run --hooks=stockifybd_process_mock_shipment --batch-size=20 --batches=1` runs the dedicated mock hook in the fixture. Its actions belong to `stockifybd-courier-mock`. Hook selection works while a fresh Woo install still has a legacy scheduler store. There is no recurring courier task.
4. If queue insertion fails after the intent is saved, repeat the same queue command. If a worker stops partway, its transaction rolls back. Inspect the changed order before requeueing a rejected intent. A complete intent returns its existing ID. Mock receipts cannot be used on the public tracking portal.

## Boundaries and rollback

The two private tables use the WordPress site prefix. They store the synthetic order ID, parcel sequence, invoice, exact BDT snapshot, mock identifiers, status and observation time. Events have a composite key and explicit mock provenance. They store neither delivery contact details nor raw API bodies. Only a known mock configuration permits installation or execution. The supported deployment constants are `STORE_EXTERNAL_MODE` (default string `mock`) and `STORE_STEADFAST_ENABLED` (default boolean `false`). Production, unknown mode, and an enabled live flag fail closed. WC-009 does not register a public route.

For this ticket's disposable test, the harness cleans up the entire marked database after stopping its own server. In a retained local/staging copy, pause the queue runner and deactivate the courier plugin to roll back code. Deactivation preserves both tables, the non-autoloaded version marker and order records. Before any future migration, take a consistent backup of Woo, WordPress options, the courier tables and Action Scheduler together. Rehearse restoring to a separate offline database with runners paused. Inspect pending jobs before resuming; an older installer refuses a newer schema. Host backups, live cron and staging restore are release work.

## Continue with WC-010

Implement staff-authorized single/bulk booking previews, eligibility, per-item outcomes and durable ambiguous-result review against mocks. Keep real dispatch disabled. WC-011 owns the private customer tracking UI and WC-012 owns provider event ingestion and polling. Merchant-specific payloads, scopes, webhook verification, fee terms and read-only test authorization belong to WC-013. A redacted merchant API document can be supplied separately. Keep credentials in restricted configuration outside Git.
