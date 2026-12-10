<?php
namespace StockifyBD\Commerce\Media;

defined('ABSPATH') || exit;

const PRODUCT_SIZES = ['woocommerce_gallery_thumbnail','woocommerce_thumbnail','woocommerce_single'];

function product_sizes(array $sizes,array $metadata,int $attachment): array {
    $parent = wp_get_post_parent_id($attachment);
    $catalog = str_starts_with((string)get_post_meta($attachment,'_wp_attached_file',true),'catalog/');
    if (!$catalog && (!$parent || !in_array(get_post_type($parent),['product','product_variation'],true))) return $sizes;
    return array_intersect_key($sizes,array_flip(PRODUCT_SIZES));
}
add_filter('intermediate_image_sizes_advanced',__NAMESPACE__.'\product_sizes',99,3);
add_filter('wp_get_missing_image_subsizes',__NAMESPACE__.'\product_sizes',99,3);
// A storefront read or theme/settings change must not start a catalog-wide image write.
add_filter('woocommerce_resize_images','__return_false');
add_filter('woocommerce_background_image_regeneration','__return_false');

if (defined('WP_CLI') && WP_CLI) require_once __DIR__.'/media-cli.php';
