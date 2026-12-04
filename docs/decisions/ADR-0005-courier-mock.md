# ADR-0005 — Steadfast mock transport and shipment storage

WC-009, 2026-12-04. Implemented for local development on the WC-029 base.

The courier is a separate project plugin. Mock records have their own tables, invoice namespace and Action Scheduler group. Customer channels, stock, collections and settlement continue to use their existing owners. The plugin has no HTTP client, webhook route or provider credentials. A real adapter needs its own authorization and recovery workflow.

Activation registers the plugin and CLI commands. The operator explicitly runs the installer in a supported mock environment. Schema v1 uses two InnoDB tables with the current site prefix. `sbd_mock_shipments` stores one intent per order and parcel sequence, with a unique invoice, fixed-decimal COD snapshot and eventual fixture receipt. `sbd_mock_events` keys events by shipment and fixture event ID. The installer checks the engine, unique indexes and required columns before granting the schema version. Future versions must preserve existing records. See [rollback and local setup](../handover/20261204-WC-009-mock-courier.md).

The operator explicitly queues a packed, unpaid, fixture-marked BDT COD order. Persist the intent before enqueueing a numeric shipment ID. After the intent commits, a short row lock serializes checking and inserting its job in the bundled scheduler. A failed schedule can be repaired with the same command. A worker locks the shipment, rechecks eligibility and writes the fixture receipt and events in one database transaction. A repeated worker sees the completed state. This transaction may wrap in-memory fixture operations only. WC-010 must implement the separate pre-dispatch and ambiguous-outcome states before attempting a network-backed design.

Status-only fixtures have an observation time and no history rows. History fixtures expose only their supplied statuses and timestamps; the event source is always `mock`. [API requirements](../STEADFAST_API.md) record merchant evidence needed for future integrations.
