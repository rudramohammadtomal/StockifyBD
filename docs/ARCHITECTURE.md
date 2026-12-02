# Architecture working record

Status: initial direction only. Complete during WC-001 through WC-003. Master guide sections 4, 7, 10 and 12 are requirements. ADR-0001 records fixed platform/budget decisions; other details are provisional until inspection.

## Initial design

- Browser -> Nginx/Apache + PHP-FPM -> WordPress + WooCommerce -> MySQL/MariaDB. Optional free CDN/host cache for public pages only; dynamic private cart, checkout, account and tracking bypass.
- Custom theme renders store, content and native tracking view. Core plugin supplies business rules and roles; courier plugin owns booking/events/tracking/settlement; marketing plugin owns consent and event outbox. SEO uses one coherent source. No separate SPA/commerce database or required paid service.
- Woo CRUD + HPOS for order access; Woo stock/checkout authoritative. Custom indexed tables only where durable shipment/outbox/access uniqueness needed. Document migration versions and rollback before implementation.
- Action Scheduler + verified cron; background provider calls; local cache; fail closed in mock/staging. External APIs never needed for product browsing or checkout persistence.
- Single store initially; future multi-store is separate decision. No automatic table sharing.

## Observed environment (fill after inspection)

| Component | Value / evidence |
| --- | --- |
| Repo root, base branch, commit | TBD |
| Deployment root / web server | TBD |
| WP/Woo/PHP/DB versions | TBD |
| Required PHP extensions | TBD |
| Existing theme/plugin list and compatibility | TBD |
| HPOS / checkout mode | TBD |
| Disk / inode quota, free counts | TBD |
| Cron / worker limits | TBD |
| Mail / backups included | TBD |
| Local mock transport / fixtures | TBD |

## Interface and schema inventory (populate with actual code paths)

| Interface / module | Owner / code path | Data authority | Tests |
| --- | --- | --- | --- |
| Catalog and inventory | TBD | Woo | TBD |
| Checkout and shipping | TBD | Woo + custom shipping rules | TBD |
| Shipment booking | TBD | Courier adapter + durable intent | TBD |
| Tracking access/timeline | TBD | Plugin-owned sanitized cache | TBD |
| Payout reconciliation | TBD | Verified carrier records + staff review | TBD |
| Marketing event outbox | TBD | Consent + Woo milestone | TBD |
| SEO metadata | TBD | One selected provider | TBD |
| Media/inode audit | TBD | WP attachment metadata + filesystem counts | TBD |

Document table names (dynamic prefix), schema version, unique constraints/indexes, migration safety, status mapping and failure/recovery paths here or link code/ADR. No fabricated schema claims. Proposed schema in master guide, not implemented.
