# Search and product content at StockifyBD

## Editing a page

Open **Products → Edit product** or edit a page or post. For a brand or category, edit the existing term. The **Search and sharing** fields use the visible title, copy and featured image until an editor supplies an override. Use the attachment ID of an existing Media Library image for a different sharing image. Edit its alt text in the Media Library. The WordPress permalink setting controls the slug. On a product, the optional HTTPS manufacturer link appears below the purchase details. Customers can open it themselves. StockifyBD does not fetch the source.

When a second page genuinely covers the same content, paste the preferred page’s exact URL into the canonical field. Choose a published, searchable page, product or nonempty product category/brand on this store. Clear the field to restore its own URL. Use the exclusion checkbox to remove a page from discovery. Private WooCommerce routes and local policy previews have stricter defaults. The Storefront should have one metadata provider active. Keep native WooCommerce structured data and the WordPress sitemap enabled for an approved public release.

Changing an individual product, page or term slug records its former public address. For a known older URL, enter it in **Previous store URL** on the intended replacement. Verify the former address returns one HTTP 301 to the current page. To remove a mistaken mapping, open the destination item and enter its previous URL in the removal field. If retiring a product without a genuine equivalent, leave the missing URL as a 404. Test descendant URLs separately after changing a parent category or page. Map any formerly public descendant URLs in the replacement editor before a migration. URL history starts when this version is installed. Plain WordPress page-ID URLs stay stable when a title or slug changes.

## What customers and search engines can see

| Content | Search behavior on an approved public store |
| --- | --- |
| Homepage, product, published guide and nonempty brand/category | One canonical and sharing preview. WooCommerce supplies product prices, currency and breadcrumbs from the catalog. |
| Shop archive and page two onward | Each page has its own canonical URL. Use a curated category or brand archive with original copy for a useful landing page. |
| Counted, sold-out item | The product can remain in the sitemap with its visible stock status. A source-to-order item has no on-hand quantity claim in the offer. |
| Search, filters, sort and unknown query parameters | Excluded from indexing and social metadata. Share the clean URL for the product or collection. |
| Cart, checkout, account, tracking and order links | Excluded from public discovery. Access to orders still goes through WooCommerce and the tracking permission checks. |
| Drafts, hidden products, password-protected content, local policy previews and merchant exclusions | Omitted from the sitemap. Draft content follows native WordPress access rules. |
| Staging and local previews | No public sitemap and a noindex directive. Protect the staging server with access controls before exposing it on the internet. |

## Writing product answers

Start with the buying question a staff member actually hears. Give the answer in the first sentence. A useful headphone compatibility note identifies the exact connector, the model printed on the box, and which revision the manufacturer tested. Link the exact manual or manufacturer product page in the product editor. If a specification is unverified, leave it out. Use your own comparison and indicate which models or units you checked. A copied specification list on its own gives customers little help choosing.

For a sourced item, a useful answer is “You can place a COD order for this model. Our staff will confirm availability before dispatch.” In Bangla, “এই মডেলটি ক্যাশ অন ডেলিভারিতে অর্ডার করতে পারবেন। পাঠানোর আগে আমাদের কর্মীরা সরবরাহ নিশ্চিত করবেন।” Only add a delivery date when the store has confirmed it. For delivery charges, link to the current approved delivery policy and let checkout calculate the selected district. For warranty coverage, identify the exact product, the applicable policy and any manufacturer-specific exception.

Before publishing, check the SKU, exact model, visible price in BDT, quantity or sourcing status, source document, photo rights and alt text. Add a short original category introduction that helps a buyer choose between its products. Link to the relevant product or guide using its actual name. For buying guides, assign the staff author who reviewed the content. WordPress shows the byline and last edit date. Review both English and Bangla passages when specifications change. Keep genuine reviews on their own product. Record only verified locations, business details and warranty promises.

Google describes its ordinary search eligibility and people-first content guidance as applicable to AI search features. StockifyBD uses visible HTML and factual structured data. There is no special AI file, citation, ranking or indexing guarantee. [Google’s guidance for generative AI search features](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide)

## Checking a batch

Run `wp stockifybd seo audit --type=product --limit=25 --offset=0` using WP-CLI for the intended environment. Use the returned next offset for the next batch. Supported types are product, page, post, product_cat and product_brand. Each call examines at most 100 entries and 15 stored links per entry. It reports duplicate effective metadata within the batch, unresolved internal content links for manual review, missing image alt text, stale canonical targets and a sample of old URL mappings. A root/path can belong to an intentional custom route. Open a flagged link before changing it. Reports exclude customer data, source URLs and request details. The seven UTC buckets count recent missing-page requests approximately. Use `wp stockifybd seo schedule enable` to register one daily WordPress event. Each run checks up to 25 objects and stores its latest report. `wp stockifybd seo schedule status` shows the next UTC Unix timestamp and last report. `wp stockifybd seo schedule disable` removes the event. A host cron runner is needed when WordPress cron is disabled. No request to a manufacturer, search engine or customer is part of the audit.

Before launch, render representative URLs with real hosting and verify one canonical, current BDT offers, genuine availability, a single JSON-LD graph when applicable, and real 301/404 responses. Check the sitemap XML from the public site and inspect private page headers. Verify any existing SEO plugin is disabled before enabling this provider. Test a public sample with the Rich Results Test or Search Console only after the owner authorizes public access. [Product markup](https://developers.google.com/search/docs/appearance/structured-data/product) · [Canonical URLs](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls) · [WordPress sitemap query filters](https://developer.wordpress.org/reference/hooks/wp_sitemaps_posts_query_args/)
