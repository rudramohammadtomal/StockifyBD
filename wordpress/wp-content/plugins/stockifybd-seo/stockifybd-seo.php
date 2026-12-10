<?php
/**
 * Plugin Name: Stockify SEO
 * Description: Bangladesh catalog search diagnostics for Stockify Manager.
 * Requires Plugins: woocommerce, stockifybd-commerce
 * Requires PHP: 8.3
 * Version: 0.1.0
 * License: GPL-2.0-or-later
 */
namespace StockifyBD\Manager\SEO;

use StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_action('admin_menu', static function () {
    if (function_exists('StockifyBD\Commerce\Search\audit_batch') && current_user_can('sbd_orders_view')) {
        $hook = add_submenu_page('sbd-orders', 'Search visibility', 'Search visibility', 'manage_woocommerce', 'sbd-search-visibility', __NAMESPACE__ . '\screen');
        if ($hook) {
            add_action('load-' . $hook, static function () {
                if (isset($_GET['review']) || isset($_GET['inspect'])) {
                    $token = $_GET['_wpnonce'] ?? '';
                    if (!is_string($token) || !wp_verify_nonce(wp_unslash($token), 'sbd_visibility_audit')) {
                        wp_die('Reload Search visibility and start the review again.', '', ['response' => 403]);
                    }
                }
            });
        }
    }
}, 30);

const PAGE_SIZE = 25;
const TYPES = ['product' => 'Products', 'product_cat' => 'Categories', 'product_brand' => 'Brands', 'page' => 'Pages', 'post' => 'Posts'];

function screen(): void {
    if (!current_user_can('manage_woocommerce') || !current_user_can('sbd_orders_view')) {
        wp_die('Store manager access is required.', '', ['response' => 403]);
    }
    $public = Search\public_site(wp_get_environment_type());
    $currency = get_woocommerce_currency();
    $country = WC()->countries->get_base_country();
    echo '<div class="wrap"><h1>Search visibility</h1><h2>Bangladesh storefront</h2>';
    echo '<p>Store country and currency: <strong>' . esc_html($country . ' / ' . $currency) . '</strong>. ';
    echo ($country === 'BD' && $currency === 'BDT') ? 'Matches the Bangladesh catalog.' : 'Review the store location and currency in WooCommerce settings.';
    echo '</p><p>Sales and shipping: ';
    $bd_only = array_keys(WC()->countries->get_allowed_countries()) === ['BD']
        && array_keys(WC()->countries->get_shipping_countries()) === ['BD'];
    echo $bd_only ? 'Bangladesh only.' : 'Review the selling and shipping countries for this Bangladesh-only store.';
    echo '</p><p>' . ($public ? 'Public indexing is enabled in store settings.' : 'Indexing is disabled for this environment.') . ' ';
    echo wp_sitemaps_get_server()->sitemaps_enabled() ? 'The WordPress sitemap is enabled.' : 'The WordPress sitemap is disabled.';
    echo '</p><h2>Catalog checks</h2><p>Review up to 25 entries for missing descriptions, image text, duplicate copy and internal link problems.</p>';
    $raw_type = $_GET['collection'] ?? 'product';
    $type = is_string($raw_type) && isset(TYPES[$raw_type]) ? $raw_type : 'product';
    echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '"><input type="hidden" name="page" value="sbd-search-visibility">';
    wp_nonce_field('sbd_visibility_audit', '_wpnonce', false);
    echo '<label for="sbd-collection">Content to review</label> <select id="sbd-collection" name="collection">';
    foreach (TYPES as $key => $label) {
        printf('<option value="%s"%s>%s</option>', esc_attr($key), selected($key, $type, false), esc_html($label));
    }
    echo '</select> ';
    submit_button('Review entries', 'secondary', 'review', false);
    echo '</form>';
    if (isset($_GET['review'])) {
        $offset = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        render_report($type, (int) $offset);
    }
    require_once __DIR__ . '/product-check.php';
    product_check();
    echo '<h2>Product information for Bangladesh</h2><p>Keep the model number searchable in English. Use natural Bangla buying questions alongside verified specifications. Show the BDT price, COD delivery terms and whether staff must confirm availability before dispatch.</p>';
    echo '<h2>After launch</h2><p>Submit the public sitemap in Google Search Console. Inspect a category and individual product URLs, then filter search performance by Bangladesh, mobile device and query. Local checks cannot report indexing or AI citations.</p></div>';
}

function render_report(string $type, int $offset): void {
    $report = Search\audit_batch($type, PAGE_SIZE, $offset);
    printf('<h3>%s review</h3><p>Checked %d entries starting at position %d.</p>', esc_html(TYPES[$type]), (int) $report['scanned'], $offset + 1);
    foreach ($report['configuration_issues'] as $issue) {
        echo '<p>' . esc_html($issue) . '</p>';
    }
    if (!$report['findings']) {
        echo '<p>No content issues reported in this batch.</p>';
    } else {
        echo '<ul class="ul-disc">';
        foreach ($report['findings'] as [$ref, $issue]) {
            $object = Search\target($ref);
            $label = $object instanceof \WP_Post ? $object->post_title : ($object->name ?? $ref);
            $link = $object instanceof \WP_Post ? get_edit_post_link($object->ID, 'raw') : ($object instanceof \WP_Term ? get_edit_term_link($object->term_id, $object->taxonomy) : null);
            echo '<li>' . ($link ? '<a href="' . esc_url($link) . '">' . esc_html($label) . '</a>' : esc_html($label)) . ' &mdash; ' . esc_html($issue) . '</li>';
        }
        echo '</ul>';
    }
    foreach (['Previous batch' => $offset - PAGE_SIZE, 'Next batch' => $report['next_offset']] as $label => $next) {
        if ($next < 0 || ($label === 'Next batch' && $report['scanned'] < PAGE_SIZE)) continue;
        $url = add_query_arg(['page' => 'sbd-search-visibility', 'collection' => $type, 'review' => 1, 'offset' => $next, '_wpnonce' => wp_create_nonce('sbd_visibility_audit')], admin_url('admin.php'));
        printf('<a class="button" href="%s">%s</a> ', esc_url($url), esc_html($label));
    }
}
