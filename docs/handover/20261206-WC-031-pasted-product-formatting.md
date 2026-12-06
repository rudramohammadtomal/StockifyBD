# WC-031 · Pasted product formatting

Store staff can paste product copy with HTML tags into the product description or short description in WordPress. The storefront renders supported formatting when the saved text contains literal tags. Variation descriptions use the same formatter. The KZ AZ09 Pro ear hooks product was verified through the normal storefront route. [Open the local product](http://127.0.0.1:8895/?product=kz-az09-pro-tws-high-definition-bluetooth-ear-hooks)

The change affects display. The original product copy remains editable as stored. Ordinary comparison signs and deliberately marked code examples stay readable. The formatter permits product-copy markup, filters attributes, limits pasted images to the store origin and omits active content and document metadata. Product identifiers, prices and checkout fields do not use the formatter.

The feature is in the project-owned commerce plugin on the existing WC-015 review branch. The [test log](../TEST_LOG.md) records TEST-20261206-003. No database change or hosting deployment is required to review the local demo. To roll back a release, restore the preceding plugin build.
