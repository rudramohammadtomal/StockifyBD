<?php
/**
 * Plugin Name: StockifyBD local transport guard
 * Description: Development-only. Keep this file out of deployment packages.
 */
namespace StockifyBD\Local;

defined('ABSPATH') || exit;
if (wp_get_environment_type() !== 'local') {
    return;
}
add_filter('pre_http_request', static function () {
    return new \WP_Error('stockifybd_offline', 'External requests are disabled in local development.');
}, PHP_INT_MAX);
add_filter('pre_wp_mail', '__return_false', PHP_INT_MAX);
add_filter('woocommerce_available_payment_gateways', static function ($gateways) {
    return array_intersect_key($gateways, ['cod' => true]);
}, PHP_INT_MAX);
add_filter('action_scheduler_allow_async_request_runner', '__return_false');
