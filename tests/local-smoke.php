<?php
use Automattic\WooCommerce\Utilities\OrderUtil;

function stockifybd_check($condition, $name) {
    if (!$condition) {
        WP_CLI::error($name);
    }
    WP_CLI::log('PASS ' . $name);
}
stockifybd_check(wp_get_environment_type() === 'local' && defined('FQDBDIR') && is_file(dirname(FQDBDIR, 1) . '/fixture-marker'), 'isolated lab database');
stockifybd_check(get_bloginfo('version') === '7.1.5' && WC_VERSION === '11.3.1', 'pinned WordPress and Woo');
stockifybd_check(get_stylesheet() === 'stockifybd', 'original theme active');
stockifybd_check(get_woocommerce_currency() === 'BDT' && wp_timezone_string() === 'Asia/Dhaka', 'BDT and Dhaka');
stockifybd_check(get_option('blog_public') === '0' && DISABLE_WP_CRON, 'indexing and scheduled cron disabled');
$blocked = wp_remote_get('https://fixture.invalid/example');
stockifybd_check(is_wp_error($blocked) && $blocked->get_error_code() === 'stockifybd_offline', 'HTTP intercepted before transport');
stockifybd_check(wp_mail('fixture@example.invalid', 'Fixture', 'Fixture') === false, 'mail suppressed');
stockifybd_check(array_keys(apply_filters('woocommerce_available_payment_gateways', ['cod'=>true, 'test_online'=>true])) === ['cod'], 'online methods excluded');
stockifybd_check(!wp_doing_cron(), 'ordinary CLI request');
WP_CLI::log('HPOS enabled: ' . (OrderUtil::custom_orders_table_usage_is_enabled() ? 'yes' : 'no'));
