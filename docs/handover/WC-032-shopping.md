# Shopping experience and product discovery audit

Local branch feat/WC-032-shopping-experience starts at WC-016 commit 9777912. WordPress 7.1.5, WooCommerce 11.3.1. No live bookings, external analytics, mandatory service or hosting change.

## Merchant controls and verification

- Browse defaults to Shop. Tick **Show in Browse** when editing or adding a product category. It appears once it has products. Use Appearance → Menus → Browse dropdown for other destinations, including a New arrivals page or Offers collection. Use meaningful labels.
- WordPress Settings → Permalinks → Post name gives readable page/product/category paths. The local demo changed from plain permalinks using WP-CLI rewrite structure and a soft rewrite flush, after confirming the loopback home URL. The account now lives at /my-account/ and the shop at /shop/. The old numeric account URL resolves to the named page. On hosting, verify rewrite support and old URLs in staging before release. Restore the prior permalink structure and flush rewrites to roll back.
- Native COD and Woo cart quantities remain authoritative. Cart cookies are session-scoped by default. A separate cart preference lets the shopper explicitly remember the basket on this device within Woo’s lifetime or switch back. It grants no marketing consent. Browser session recovery can restore a prior browsing session. Keep hosting caches bypassed for Woo cart/session cookies.
- Browser tests use real Woo pages. Run node tests/storefront-preview.cjs --shopping for English/Bangla suggestions, keyboard selection, six suggestions and all results, default Browse, account login, quantity changes, remember/revoke and exact scroll position after reload and Back. Desktop and mobile screenshots are in screenshots/wc032-*.png. HPOS account and checkout verification uses powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Shopping -CheckoutRace.
- No catalog file downloads on initial search rendering. Typing is debounced, stale requests are cancelled, and the page issues no suggestion request before two characters. The results stay capped at six and query counts are bounded. Three local Anker requests under concurrent testing took 0.85–1.36 seconds before the input debounce; Bangla alias fallback took 2.20 seconds. Real-host latency and cache policies need staging measurements. Search text and scroll positions are not logged by the feature; access logs on hosting are a separate configuration.

## SEO and AI discovery

The local technical foundation is in place. Editorial differentiation is the larger launch gap. Run python tests/catalog-discovery-audit.py against the local SQLite demo. It reads public product records and product taxonomies, never customer orders. The audit covered 9,334 published, non-password-protected parent products, including the demo fixtures. It excludes variations as independent landing pages. Duplicate counts compare normalized stored text prefixes and are a diagnostic proxy for rendered descriptions.

| Finding | Evidence | Action |
| --- | --- | --- |
| Repeated product previews | 6,506 duplicate description prefixes beyond the first occurrence before WC-032; two duplicate title entries. | The default preview now identifies the product and uses its own description, preserving merchant overrides. Start original comparisons with the strongest product families. |
| Thin collection pages | All 209 in-use categories and 218 brands lack stored introductory copy. | Start with collections customers actually shop. Explain compatibility, the differences between price tiers and which models suit each use case. Link these guides from Browse and the relevant products. |
| Photo descriptions | 9,324 primary attachments have blank stored alt text; seven products have no primary photo. | The main product image now falls back to the visible product name. Write photo-specific alt text for useful views and add verified photos where missing. |
| Factual sourcing | No products use the dedicated manufacturer-reference field. Other links in imported copy were outside this count. | Add the exact manufacturer manual, model/revision and verified compatibility to priority listings. Check Bangla as well as English buyer questions. |

The site is deliberately noindex on loopback. Public impressions, leads, AI mentions, backlinks and field Core Web Vitals are unmeasured. After an approved launch, use Search Console to group queries and landing pages by product family. Prioritize pages already receiving relevant impressions in positions 8–20, check clicks and resulting orders, and compare the same query set monthly. Sample real buyer questions in Bangla and English across assistants; record which URLs and facts appear. Separate Google search eligibility, OpenAI search crawler access and Apple search discovery. Each service selects its own results. Consistent first-page rankings and AI recommendations cannot be guaranteed.

[Google AI search guidance](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) · [OpenAI crawler controls](https://platform.openai.com/docs/bots) · [Applebot](https://support.apple.com/en-us/119829)

Local checkpoint: the full catalog comparison measured 2 repeated normalized default preview prefixes after the change, down from 6,506. Signed-in customer dashboard screenshots passed at desktop and mobile sizes, including an administrator-selected populated Browse category. HPOS guest COD creation passed. Two-worker tests passed for the final counted unit, duplicate submission, variation stock and uncounted sourced products. Cancellation restored counted inventory once. Both sourced orders stayed on hold with no quantity assigned. The fixture and post-fix browser check each exited 0.

[Desktop search](wc032-search-desktop.png) · [Mobile search](wc032-search-mobile.png) · [Desktop customer dashboard](wc032-dashboard-desktop.png) · [Mobile customer dashboard](wc032-dashboard-mobile.png) · [Mobile cart](wc032-cart-mobile.png)

## Variation SKU search

Commerce 0.12.2 matches a variation SKU prefix from two normalized characters in both suggestions and the full results. A parent appears once even if two options match. Published options follow the WooCommerce stock-visibility setting and their parent must be searchable. Bangla and English digits work with the same SKU. Existing exact SKU ranking and parent product links are preserved. TEST-WC032-004 exercised desktop and mobile typing and the See all results link in a disposable HPOS store. Reproduce with `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Shopping`.
