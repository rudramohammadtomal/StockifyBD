<?php
namespace StockifyBD\Manager\SEO;

use StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

function product_check(): void {
    echo '<h2>Check a product by SKU</h2><form method="get" action="' . esc_url(admin_url('admin.php')) . '">';
    echo '<input type="hidden" name="page" value="sbd-search-visibility">';
    wp_nonce_field('sbd_visibility_audit', '_wpnonce', false);
    $input = $_GET['sku'] ?? '';
    $sku = is_string($input) ? sanitize_text_field(wp_unslash($input)) : '';
    echo '<label for="sbd-product-sku">Exact product or variation SKU</label> ';
    printf('<input id="sbd-product-sku" name="sku" maxlength="100" required value="%s"> ', esc_attr($sku));
    submit_button('Check product', 'secondary', 'inspect', false);
    echo '</form>';
    if (!isset($_GET['inspect'])) return;

    $id = $sku !== '' && strlen($sku) <= 400 ? wc_get_product_id_by_sku($sku) : 0;
    $product = $id ? wc_get_product($id) : false;
    if (!$product || $product->get_status() !== 'publish' || !current_user_can('edit_post', $id)) {
        echo '<p>No published product available to review for this SKU.</p>';
        return;
    }
    $parent = $product->is_type('variation') ? wc_get_product($product->get_parent_id()) : $product;
    if (!$parent || $parent->get_status() !== 'publish' || !current_user_can('edit_post', $parent->get_id())) {
        echo '<p>No published product available to review for this SKU.</p>';
        return;
    }
    $post = get_post($parent->get_id());
    $price = $product->get_price_html();
    $ids = array_unique(array_filter(array_merge([$product->get_image_id(), $parent->get_image_id()], $parent->get_gallery_image_ids())));
    $described = 0;
    foreach ($ids as $image_id) {
        if (trim((string) get_post_meta($image_id, '_wp_attachment_image_alt', true)) !== '') ++$described;
    }
    $listed = Search\listed($post);
    $alternate = Search\meta($post, 'canonical');
    $facts = [
        'SKU' => $product->get_sku(),
        'Store currency' => get_woocommerce_currency(),
        'Stock quantity' => $product->managing_stock() ? (string) $product->get_stock_quantity() : 'Unspecified. Staff confirm availability before dispatch.',
        'Product page' => $listed ? ($alternate ? 'Points to another canonical page.' : 'Eligible under product-level discovery rules.') : 'Excluded by product-level discovery rules.',
        'Photos with descriptions' => sprintf('%d of %d', $described, count($ids)),
        'Search description' => Search\description($post),
    ];
    echo '<h3>' . esc_html($product->get_name()) . '</h3><dl>';
    echo '<dt>Catalog price</dt><dd>' . ($price !== '' ? wp_kses_post($price) : 'Price missing') . '</dd>';
    foreach ($facts as $label => $value) {
        echo '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd>';
    }
    echo '</dl><a href="' . esc_url(get_permalink($parent->get_id())) . '">View product page</a>';
    echo ' &middot; <a href="' . esc_url(get_edit_post_link($parent->get_id(), 'raw')) . '">Edit product information</a>';
}
