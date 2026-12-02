# ADR-0001 — WordPress/WooCommerce, deferred gateway and cost policy

Date: 2026-12-02 | Status: accepted direction from owner; implementation details pending discovery

## Context

The owner wants a Bangladesh e-commerce site, originally proposed as a framework-neutral custom application. Owner explicitly selected WordPress and WooCommerce with Codex-generated custom theme and pages, optional future payment gateway, native Steadfast tracking and no required recurring software expense other than hosting.

## Decision

- Use WordPress and free WooCommerce core; original theme and project-owned modular plugins. No replacement commerce framework or mandatory premium theme/page builder.
- Launch native COD; payment gateway deferred, separate future approval.
- Integrate Steadfast via server-side adapter and native merchant-domain tracking UI. Prefer verified full timeline; fallback to verified status and official tracking link. Never fabricate locations/events or depend on scraping.
- No mandatory recurring paid software/usage dependencies. Any unavoidable one-time license needs owner approval and cost review. Operational fees may remain. Use local storage/resources first, bounded inode/file count, optional free enhancements only.
- Store collaboration state in versioned Markdown files and Git; tests and progress evidence, not claims from chat.

## Consequences

WooCommerce data/stock/order APIs and HPOS compatibility become mandatory. Theme cannot own order/credential logic. Custom development and maintenance replace paid extensions; native tracking detail depends on actual merchant API. Hosting, domain/courier/ads and future payment-processing fees are not eliminated. Exact theme implementation, runtime, plugin names, checkout mode and deployment plan are not finalized until repo discovery.
