<?php
namespace StockifyBD\Theme;

// Mark the language of whole paragraphs, including text split by editor links or emphasis.
add_filter('woocommerce_taxonomy_archive_description_raw', static function ($description, $term) {
    if (!in_array($term->taxonomy, ['product_brand', 'product_cat'], true) || !preg_match('/\p{Bengali}/u', $description)) {
        return $description;
    }
    $markup = wpautop($description);
    $reader = new \WP_HTML_Tag_Processor($markup);
    $paragraph = -1;
    $in_paragraph = false;
    $text = [];
    while ($reader->next_token()) {
        if ($reader->get_tag() === 'P') {
            $in_paragraph = !$reader->is_tag_closer();
            if ($in_paragraph) {
                ++$paragraph;
                if ($reader->get_attribute('lang') === null) $text[$paragraph] = '';
            }
        } elseif ($in_paragraph && isset($text[$paragraph])) {
            if ($reader->get_token_type() === '#text') {
                $text[$paragraph] .= $reader->get_modifiable_text();
            } elseif ($reader->get_attribute('lang') !== null) {
                unset($text[$paragraph]); // Respect a language explicitly chosen inside the paragraph.
            }
        }
    }
    $writer = new \WP_HTML_Tag_Processor($markup);
    $changed = false;
    for ($index = 0; $writer->next_tag('P'); ++$index) {
        $value = $text[$index] ?? '';
        if (preg_match_all('/\p{Bengali}/u', $value) > preg_match_all('/[A-Za-z]/', $value)) {
            $writer->set_attribute('lang', 'bn');
            $changed = true;
        }
    }
    return $changed ? $writer->get_updated_html() : $description;
}, 10, 2);

add_action('woocommerce_archive_description', static function () {
    if (!is_product_category() || !function_exists('StockifyBD\\Commerce\\Search\\target')) return;
    $archive = get_queried_object();
    if (!in_array($archive->slug, ['power-bank','powerbank'], true)) return;
    $reference = (string)get_term_meta($archive->term_id, '_sbd_search_canonical', true);
    if (!$reference) return;
    $collection = \StockifyBD\Commerce\Search\target($reference);
    if (!$collection instanceof \WP_Term || $collection->taxonomy !== 'product_cat' ||
        $collection->term_id === $archive->term_id || get_term_meta($collection->term_id, '_sbd_search_canonical', true) ||
        !\StockifyBD\Commerce\Search\listed($collection)) return;
    $url = get_term_link($collection);
    if (!is_wp_error($url)) {
        printf('<p><a href="%s">%s</a></p>', esc_url($url),
            esc_html(sprintf(__('Browse the full %s collection', 'stockifybd'), $collection->name)));
    }
});

add_action('after_setup_theme', static function () {
    foreach (['title-tag', 'woocommerce', 'post-thumbnails', 'wc-product-gallery-zoom', 'wc-product-gallery-lightbox', 'wc-product-gallery-slider'] as $feature) {
        add_theme_support($feature);
    }
    add_post_type_support('page', 'excerpt');
    register_nav_menus(['primary' => __('Store navigation', 'stockifybd'), 'footer' => __('Footer links', 'stockifybd')]);
});
add_action('wp_enqueue_scripts', static function () {
    wp_enqueue_style('stockifybd', get_stylesheet_uri(), [], filemtime(get_stylesheet_directory() . '/style.css'));
    // A touch device can enlarge photos on demand. Avoid fetching a full-size hover lens on page load.
    if (function_exists('is_product') && is_product()) {
        wp_add_inline_script('wc-single-product',
            "if (window.wc_single_product_params && window.matchMedia('(hover: none)').matches) { window.wc_single_product_params.zoom_enabled = false; }",
            'before'
        );
    }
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

// WooCommerce includes the visible product title in this same link.
add_action('wp', static function () {
    if (!has_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title')) return;
    if (remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10)) {
        add_action('woocommerce_before_shop_loop_item_title', static function () {
            echo woocommerce_get_product_thumbnail('woocommerce_thumbnail', ['alt'=>'']);
        }, 10);
    }
});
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

// Keep Woo's editable product data and purchase forms, including variation handling.
add_action('wp', static function () {
    if (!function_exists('is_product') || !is_product()) return;
    remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
    add_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 35);

    add_action('woocommerce_before_single_product_summary', static function () {
        global $product;
        echo '<header class="product-heading">';
        woocommerce_show_product_sale_flash();
        $model = $product->get_meta('_stockifybd_model');
        if (is_string($model) && $model !== '') {
            echo '<p class="product-model">' . esc_html__('Model', 'stockifybd') . ' ' . esc_html($model) . '</p>';
        }
        woocommerce_template_single_title();
        woocommerce_template_single_price();
        woocommerce_template_single_rating();
        echo '</header>';
    }, 8);
});

// The product name immediately follows this path. All parent categories stay navigable.
add_filter('woocommerce_get_breadcrumb', static function ($crumbs) {
    if (!is_product() || count($crumbs) < 2 || untrailingslashit($crumbs[0][1]) !== untrailingslashit(home_url())) return $crumbs;
    $shop = wc_get_page_id('shop');
    if ($shop > 0 && get_post_status($shop) === 'publish') {
        $shop_url = get_permalink($shop);
        if ($crumbs[1][1] === $shop_url) {
            array_shift($crumbs);
        } else {
            $crumbs[0] = [__('Shop', 'stockifybd'), $shop_url];
        }
    }
    return $crumbs;
});

add_filter('woocommerce_gallery_image_html_attachment_image_params', static function ($attrs, $id, $size, $main) {
    if (!is_product()) return $attrs;
    if ($main) {
        $attrs['loading'] = 'eager';
        $attrs['fetchpriority'] = 'high';
    } else {
        $attrs['loading'] = 'lazy';
    }
    $width = (int) ($attrs['data-large_image_width'] ?? 0);
    $height = (int) ($attrs['data-large_image_height'] ?? 0);
    $mobile_size = $width && $width <= $height ? 'clamp(11rem, 62vw, 19rem)' : 'calc(100vw - 1.75rem)';
    $attrs['sizes'] = '(max-width: 760px) ' . $mobile_size . ', (max-width: 1440px) 44vw, 38rem';
    return $attrs;
}, 10, 4);

add_filter('wc_add_to_cart_message_html', static function ($message) {
    if (get_option('woocommerce_cart_redirect_after_add') === 'yes' || wc_get_page_id('checkout') < 1) return $message;
    return $message . ' <a class="notice-checkout" href="' . esc_url(wc_get_checkout_url()) . '">' .
        esc_html__('Checkout', 'stockifybd') . '</a>';
});

add_action('woocommerce_before_quantity_input_field', static function () {
    if (is_product()) echo '<span class="quantity-caption" aria-hidden="true">' . esc_html__('Qty', 'stockifybd') . '</span>';
});

add_action('woocommerce_single_product_summary', static function () {
    if (!function_exists('StockifyBD\\Commerce\\Pages\\page_links')) return;
    ob_start();
    \StockifyBD\Commerce\Pages\page_links(['delivery-and-payment','returns-and-refunds']);
    $links = trim(ob_get_clean());
    if ($links === '') return;
    global $product;
    echo '<details class="purchase-help"><summary>' . esc_html__('Delivery and returns', 'stockifybd') . '</summary>';
    if ($product->is_type('simple') && !$product->managing_stock() && $product->get_stock_status() === 'instock' && $product->is_purchasable()) {
        echo '<p>' . esc_html__('For items sourced to order, we confirm availability before dispatch.', 'stockifybd') . '</p>';
    }
    echo '<p>' . esc_html__('Choose your district at checkout to see the delivery charge.', 'stockifybd') . '</p>' . $links . '</details>';
}, 34);

require_once __DIR__ . '/shopping.php';
