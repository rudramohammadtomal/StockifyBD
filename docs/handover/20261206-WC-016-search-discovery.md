# WC-016 search and product discovery · 6 December 2026

## What is on each branch

Main at 8be717c contains WC-012, WC-014, WC-015, WC-030 and WC-031. See the [main integration](20261206-main-integration.md). WC-016 began on that commit. Its feature branch is feat/WC-016-search-discovery, with implementation 3c72cf2 and the redirect-cache regression fix a92be80. The ticket is ready for integration review. The preceding tickets were merged first as requested.

## What editors can use

Search and sharing settings appear in the native product, page, post, category and brand editors. The public preview derives from the catalog or the editor’s override. Woo handles the structured data. A sourced product can show the actual price while omitting an unsupported on-hand claim. Staff can link a manufacturer manual. Articles show their author and updated date. [Editing and audit instructions](../SEARCH_DISCOVERY.md)

The sitemap uses WordPress core. The project excludes checkout and account pages, legacy shopping forms, previews, hidden products, canonical duplicates and excluded content. Search and filter variations stay out of public metadata. An exact old URL can point to the current object; subsequent slug changes do not add hops. Automated slug history starts with this feature. Map older historical URLs or descendant paths when a parent moves.

## Evidence and outstanding work

See TEST-20261206-005 in [the test log](../TEST_LOG.md). Use the two PowerShell fixture commands there separately. The catalog sample is an editorial starting point: 22 missing primary-image alt texts and three duplicate-description entries among 25 products; all ten sampled brand archives needed an original description. These are sample counts. Imported content and stock were preserved. The guide describes how to check the next batch.

No new subscription, external API, database table, image derivative or deployment. Existing local demos remain noindex. The production operator should check cache headers, canonical URLs, the actual public sitemap and approved policy copy on the real host before public indexing. No Search Console registration or submission was performed. Live Steadfast bookings remain disabled and online gateways deferred. Rollback is documented in [deployment](../DEPLOYMENT.md).

WC-017 is the next independent roadmap ticket for media and inode budgets. WC-013 still requires a verified merchant contract and separate live authorization.
