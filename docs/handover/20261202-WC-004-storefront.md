# WC-004 storefront handover

Codex, 2026-12-02 UTC. Branch feat/WC-004-storefront, base d53a0c4, claim 1ba4996. Private remote origin. Use git log -1 for the final checkpoint. Review against feat/WC-003-commerce. No merge or production deployment.

The front-page template renders the assigned WordPress page title, excerpt, featured media and page blocks. On this local demo use Pages → Everyday tech essentials. Products are a native Woo shortcode block; prices, availability and stock come from Woo. Appearance → Menus supports primary and footer locations, with an automatic category fallback. Category/brand/product routes use the Woo main query and product templates. The local seed classifies the three sample SKUs, reuses the existing image attachment and saves the former Reading settings in stockifybd_prior_front_page. Reruns keep editor changes. To undo the demo front-page assignment, restore the former Reading settings. No order schema changes or new plugins.

Run the local seed and browser check in README. Preview images are local, ignored artifacts at screenshots/wc004-*.png. Tested on Windows Chrome at two widths, using synthetic simple products. Variable products, physical mobile devices, screen readers, advanced filtering, and production indexing remain unverified. No payment or provider tests needed for the presentation changes. Next WC-005, after branch review.
