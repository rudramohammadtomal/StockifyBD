<?php
namespace StockifyBD\Theme;

add_action('after_setup_theme', static function () {
    foreach (['title-tag', 'woocommerce', 'post-thumbnails', 'wc-product-gallery-zoom', 'wc-product-gallery-lightbox', 'wc-product-gallery-slider'] as $feature) {
        add_theme_support($feature);
    }
    add_post_type_support('page', 'excerpt');
    register_nav_menus(['primary' => __('Store navigation', 'stockifybd'), 'footer' => __('Footer links', 'stockifybd')]);
});
add_action('wp_enqueue_scripts', static function () {
    wp_enqueue_style('stockifybd', get_stylesheet_uri(), ['dashicons'], filemtime(get_stylesheet_directory() . '/style.css'));
    if (function_exists('is_shop') && (is_shop() || is_product_taxonomy() || is_post_type_archive('product') || (is_search() && get_query_var('post_type') === 'product'))) {
        wp_enqueue_script('stockifybd-filters',get_theme_file_uri('/assets/catalog-filters.js'),[],filemtime(get_theme_file_path('/assets/catalog-filters.js')),true);
    }
}, 20);

// Uncounted stock is sourced to order. Keep Woo's explicit unavailable/backorder states.
add_filter('woocommerce_get_availability_text', static function ($text, $product) {
    if (!$product->managing_stock() && $product->get_stock_status() === 'instock' && $product->is_purchasable()) {
        return __('Available to order', 'stockifybd');
    }
    return $text;
}, 10, 2);

add_action('woocommerce_after_shop_loop_item_title', static function () {
    global $product;
    if (!$product instanceof \WC_Product || !$product->is_in_stock()) return;
    // Positive availability is shown only when Woo reports the item can be purchased.
    if ($product->is_purchasable() && !$product->is_on_backorder()) {
        $label = $product->managing_stock() ? __('In stock', 'stockifybd') : __('Available to order', 'stockifybd');
        echo '<span class="availability">' . esc_html($label) . '</span>';
    }
}, 12);
add_action('woocommerce_single_product_summary', static function () {
    global $product;
    if ($product instanceof \WC_Product && $product->is_type('simple') && $product->is_purchasable() && $product->managing_stock() && $product->is_in_stock() && !$product->is_on_backorder() && wc_get_stock_html($product) === '') {
        echo '<p class="availability">' . esc_html__('In stock', 'stockifybd') . '</p>';
    }
}, 11);

// Use system glyphs for Woo gallery controls, including offline previews.
remove_action('wp_head', 'print_emoji_detection_script', 7);

add_action('wp_head', static function () {
    if (!has_site_icon()) {
        printf('<link rel="icon" sizes="32x32" href="%s"><link rel="apple-touch-icon" href="%s">', esc_url(get_theme_file_uri('/assets/favicon-32x32.png')), esc_url(get_theme_file_uri('/assets/apple-touch-icon.png')));
    }
});

add_action('woocommerce_shop_loop_item_title', static function () {
    global $product;
    if (!$product instanceof \WC_Product) return;
    $brands = get_the_terms($product->get_id(), 'product_brand');
    if ($brands && !is_wp_error($brands)) {
        printf('<span class="card-brand">%s</span>', esc_html($brands[0]->name));
    }
}, 5);
