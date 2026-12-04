# ADR-0006 — Staff approval and uncertain courier bookings

WC-010, 2026-12-04. The project courier plugin continues to run exclusively on the mock transport.

## Approval

Fulfillment staff, shop managers and administrators with booking, order-view and delivery-detail capabilities can preview up to 25 synthetic orders at once. The courier plugin owns the forms and booking decisions. The commerce plugin owns the roles and supplies the entry points in Order desk. The recipient, phone, street, landmark, area, district, currency and exact COD amount are approved for each order. A user/session-bound WordPress nonce covers the fingerprint. The server checks the order again at confirmation and before dispatch. The intent stores its actor and keyed fingerprint. The results link belongs to the submitting user. Its one-day cache holds IDs and outcomes; the shipment is the durable record.

## One dispatch with an independent receipt

The existing unique order/parcel and merchant invoice keys remain authoritative. Bulk submission fans out to one job per eligible order. An atomic database update claims the queued row and persists `sending` before the mock carrier is called. A competing worker or repeated submission cannot claim it again. The carrier fixture has a separate invoice ledger and counts every submission. The job saves a verified receipt and any supplied fixture events atomically.

| Durable state | Meaning | Permitted next action |
| --- | --- | --- |
| queued | Staff or CLI intent exists; dispatch has not started | Repair missing job, or claim once |
| skipped | Order or approved details changed before dispatch | Staff inspects the order |
| sending | Worker took the dispatch claim; the parcel may already exist | Check the original invoice |
| ambiguous | No complete invoice-matched receipt is available | Repeat read-only receipt lookup or leave for manual review |
| failed | Mock carrier explicitly refused this parcel | Review the refusal |
| mock_booked | Matching invoice, consignment and tracking code were saved | Display the existing receipt |

A partial bulk result is reported per order. A timeout after acceptance can recover through invoice lookup. A status-only answer or absent receipt provides insufficient evidence for another booking. A worker crash before or after acceptance follows the same read-only recovery path. WC-010 provides no resend, reship, replacement, return or live dispatch action. A future approved replacement needs a distinct parcel sequence and an audit link to the original. Stock, payment, settlement and packing stages remain Woo and Order desk responsibilities.

## Schema and migration

Schema v2 adds actor, approved payload fingerprint, scenario, attempted UTC and an outcome code to the shipment row. The private simulated carrier ledger holds a unique invoice and mock response evidence. The installer is explicit. Its v1 migration preserves completed receipts and queued CLI intents; legacy records retain actor zero and an empty fingerprint. The v1 schema already scoped every intent to a synthetic order. See [migration rehearsal and rollback](../handover/20261204-WC-010-staff-bookings.md).
