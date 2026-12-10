<?php
// Read the same Woo products, feed rows and sitemap query arguments used by the storefront.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    home_url() !== 'http://127.0.0.1:8895' || !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite') {
    WP_CLI::error('Use the local StockifyBD catalog.');
}
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
foreach (['1more-comfobuds-mini-hybrid-active-noise-cancelling-earbuds'=>'1MORE','noisefit-halo-3-smartwatch'=>'Noise'] as $slug=>$maker) {
    $page = get_page_by_path($slug, OBJECT, 'product');
    if (!$page) WP_CLI::error('Missing fixture product '.$slug);
    $product = wc_get_product($page->ID);
    $row = \StockifyBD\Marketing\Feed\row($product);
    if (!is_array($row) || ($row['brand'] ?? '') !== $maker ||
        $product->managing_stock() || $row['availability'] !== 'available for order') {
        WP_CLI::error('Unexpected feed manufacturer or availability for '.$slug);
    }
}
$archives = ['power-banks','power-bank','powerbank'];
$brand_term = get_term_by('slug','1more','product_brand');
$sample = '<p>Compare fit.</p><p>কেনার আগে <strong>মাপ</strong> দেখুন।</p><p lang="bn-BD">বাংলা</p>';
$tagged = apply_filters('woocommerce_taxonomy_archive_description_raw', $sample, $brand_term);
$reader = new WP_HTML_Tag_Processor(wc_format_content(wp_kses_post($tagged)));
$langs = [];
while ($reader->next_tag('P')) $langs[] = $reader->get_attribute('lang');
if ($langs !== [null,'bn','bn-BD'] || !str_contains($tagged, '<strong>মাপ</strong>')) {
    WP_CLI::error('Mixed editor markup lost language or formatting.');
}
$listed = get_terms(apply_filters('wp_sitemaps_taxonomies_query_args',
    ['taxonomy'=>'product_cat','slug'=>$archives,'hide_empty'=>true,'fields'=>'slugs'],'product_cat'));
if ($listed !== ['power-banks']) WP_CLI::error('Unexpected power-bank sitemap candidates.');
$fallback = get_term_by('id',get_option('default_product_cat'),'product_cat');
if (!$fallback || (int)$fallback->count !== 0) WP_CLI::error('Published products remain in the default category.');
$preferred = get_term_by('slug','power-banks','product_cat');
foreach (['power-bank','powerbank'] as $slug) {
    $old = get_term_by('slug',$slug,'product_cat');
    $uncovered = get_posts(['post_type'=>'product','post_status'=>'publish','fields'=>'ids','numberposts'=>1,
        'tax_query'=>[['taxonomy'=>'product_cat','terms'=>[$old->term_id],'include_children'=>false],
            ['taxonomy'=>'product_cat','terms'=>[$preferred->term_id],'include_children'=>false,'operator'=>'NOT IN']]]);
    if ($uncovered) WP_CLI::error('Missing a published product from '.$slug);
}
WP_CLI::success('Reviewed manufacturers and sourced availability in feed, empty default category and complete preferred power-bank archive with one sitemap candidate.');
