# Current project status

WC-001 through WC-007 are READY_FOR_REVIEW on stacked private GitHub branches. WC-007 is implemented at `929d3a7` on `feat/WC-007-checkout-retries` from WC-006 `e710ee6`. The customer can order products with no defined quantity. Last-unit enforcement applies to counted products and variations with backorders disabled. Native COD checkout starts On hold with cash due on delivery.

The local two-worker HPOS run accepted both independent source-to-order purchases, exactly one final-unit purchase per counted item, and one order on duplicate submission. Repeated cancellation restored counted inventory once and left undefined quantities blank. Dhaka and outside-Dhaka shipping remain configurable at the WC-006 defaults of ৳70 and ৳130. [Test log](TEST_LOG.md), [handover and receipt](handover/20261204-WC-007-cod-stock.md), [draft PR #5](https://github.com/rudramohammadtomal/StockifyBD/pull/5).

Independent review and representative staging remain open. Next ticket is WC-008 for staff confirmation, manual orders and operations. Production releases require separate authorization. Online payments remain deferred.
\nWC-008 is IN_PROGRESS on feat/WC-008-staff-orders. See docs/handover/20261204-WC-008-staff-catalog.md for resumable local catalog and image processing, staff operations and verification.
