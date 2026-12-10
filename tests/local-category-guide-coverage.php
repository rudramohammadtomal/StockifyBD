<?php
// Check the editorial import against real Woo terms on the guarded local preview.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    home_url() !== 'http://127.0.0.1:8895' || !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite') {
    WP_CLI::error('Use the local StockifyBD SQLite preview.');
}
$guides = json_decode(file_get_contents(__DIR__.'/../scripts/local-category-descriptions.json'), true, 512, JSON_THROW_ON_ERROR);
$terms = get_terms(['taxonomy'=>'product_cat', 'hide_empty'=>false, 'get'=>'all']);
if (is_wp_error($terms)) WP_CLI::error($terms->get_error_message());
$checked = 0;
foreach ($terms as $term) {
    // Woo can pad a parent archive with descendants during a term-list query.
    if (!(int)get_term_field('count', $term->term_id, 'product_cat', 'raw')) continue;
    $guide = $guides[$term->slug] ?? null;
    $stored = get_term_field('description', $term->term_id, 'product_cat', 'raw');
    if (!$guide || $stored !== $guide['en']."\n\n".$guide['bn']) {
        WP_CLI::error('Review missing or edited guide for '.$term->slug);
    }
    $html = apply_filters('woocommerce_taxonomy_archive_description_raw', $stored, $term);
    if (!preg_match('/<p\b[^>]*\blang=["\']bn["\'][^>]*>(.*?)<\/p>/su', $html, $match) ||
        html_entity_decode(wp_strip_all_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') !== $guide['bn']) {
        WP_CLI::error('Bangla paragraph mismatch for '.$term->slug);
    }
    if (in_array($term->slug, ['smartwatches','earphone','grooming'], true)) WP_CLI::log(get_term_link($term));
    ++$checked;
}
if (!$checked) WP_CLI::error('Empty preview catalog.');
WP_CLI::success("Verified both stored paragraphs and rendered Bangla markup on $checked active categories.");
