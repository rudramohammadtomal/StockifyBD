# StockifyBD project status

WC-001 through WC-008 are READY_FOR_REVIEW. The final WC-008 implementation, screenshots and test evidence at `9224677` are on the private branch `feat/WC-008-staff-orders`, based on WC-007 `50973e9`. Start WC-009 from the head of that branch in your own clone and record your claim in [the task board](TASKS.md). [Draft PR #6](https://github.com/rudramohammadtomal/StockifyBD/pull/6).

The staff order desk was exercised through WordPress admin on HPOS, including manual phone COD, supplier verification for an uncounted item, confirmation, packing, role denials, private notes and retry behavior. Local reporting access omits customer delivery information. The storefront now uses the owner's orange and navy Stockify branding.

The local demo contains all 9,698 supplied catalog rows, including 294 variations. The final comparison checked source IDs, prices, stock, SKU, parent/variation choices, categories, tags, brands and image order with zero differences. The 6,585 original image links that returned HTTP 404 are listed in the private import folder. Their associated products each still had a usable primary image. Seven simple products arrived without any image URL and 113 variations arrived without a separate image. No production release. See [handover and restart instructions](handover/20261204-WC-008-staff-catalog.md) and [test log](TEST_LOG.md).

Next ticket is WC-009 for the courier contract inventory and mock adapter. Independent review and representative staging remain required. Online payments remain deferred.
