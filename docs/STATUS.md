# StockifyBD project status

WC-001 through WC-008 and the WC-029 storefront follow-up are on the local review branch `feat/WC-029-mobile-shop`. The owner assigned review to Codex. The recorded pre-merge status is READY_FOR_REVIEW. See [review evidence and run instructions](handover/20261204-WC-029-mobile-storefront.md) and [the test log](TEST_LOG.md).

The local store uses the owner's orange and navy branding, a mobile filter sheet, a desktop sidebar and the original project-owned theme. The order desk supports staff permissions, phone COD, supplier verification, confirmation, packing and private notes. The local catalog comparison matched all 9,698 source rows, including 294 variations. The [WC-008 handover](handover/20261204-WC-008-staff-catalog.md) records import exceptions. The shared WC-008 base is `b6a66f5` on `feat/WC-008-staff-orders`. [Private draft PR #6](https://github.com/rudramohammadtomal/StockifyBD/pull/6).

WC-009 is READY_FOR_REVIEW on `feat/WC-009-mock-courier`, based on WC-029 at `acf652d`. Codex self-reviewed and tested the mock courier implementation at `026b062`. The final offline HPOS run passed with five unique queued mock parcels, status-only and history fixtures, and unchanged unpaid COD orders. See the [WC-009 handover](handover/20261204-WC-009-mock-courier.md) and [Steadfast merchant requirements](STEADFAST_API.md).

Next is WC-010, covering authorized single/bulk staff actions and ambiguous booking recovery against mocks. Start from the head of the private WC-009 branch. The merchant-specific contract, representative staging and production release remain pending. Online gateways are deferred.
