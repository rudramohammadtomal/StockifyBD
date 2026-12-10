<?php
/**
 * Plugin Name: Stockify Manager
 * Description: StockifyBD store management, staff order desk and WooCommerce storefront controls.
 * Version: 0.13.0
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce
 * Text Domain: stockifybd-commerce
 * License: GPL-2.0-or-later
 */
namespace StockifyBD\Commerce;

defined('ABSPATH') || exit;

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

// Woo creates missing pages; existing page IDs and merchant edits stay under Woo's control.
add_filter('woocommerce_create_pages', static function (array $pages): array {
    foreach (['cart', 'checkout'] as $page) {
        if (isset($pages[$page])) {
            $pages[$page]['content'] = '[woocommerce_' . $page . ']';
        }
    }
    return $pages;
});

add_filter('woocommerce_available_payment_gateways', static function (array $gateways): array {
    return array_intersect_key($gateways, ['cod' => true]);
}, PHP_INT_MAX);

// Optional source tracking stays off until the consent integration is implemented.
add_filter('pre_option_woocommerce_feature_order_attribution_enabled',static fn()=>'no');
require_once __DIR__ . '/store-pages.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/home-collection.php';
require_once __DIR__ . '/product-formatting.php';
require_once __DIR__ . '/bd-checkout.php';
require_once __DIR__ . '/cod-attempt.php';

require_once __DIR__ . '/staff-orders.php';
require_once __DIR__ . '/staff-screen.php';
register_activation_hook(__FILE__, 'StockifyBD\Commerce\Staff\install_roles');

require_once __DIR__ . '/seo.php';

require_once __DIR__ . '/shopping.php';
require_once __DIR__ . '/cache-policy.php';

require_once __DIR__ . '/media.php';

require_once __DIR__ . '/claims.php';
