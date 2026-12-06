<?php
/**
 * Plugin Name: StockifyBD Courier
 * Description: Offline mock parcel integration for the StockifyBD development store.
 * Version: 0.5.0
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

require_once __DIR__ . '/provider.php';
require_once __DIR__ . '/finance.php';
require_once __DIR__ . '/finance-screen.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/jobs.php';
require_once __DIR__ . '/sync-events.php';
require_once __DIR__ . '/polling.php';
require_once __DIR__ . '/dispatch.php';
require_once __DIR__ . '/staff-bookings.php';
require_once __DIR__ . '/tracking-access.php';
require_once __DIR__ . '/tracking.php';

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});
add_action(JOB, __NAMESPACE__ . '\\process_mock', 10, 1);

register_deactivation_hook(__FILE__, static function () {
    if (function_exists('as_unschedule_all_actions')) {
        as_unschedule_all_actions(POLL_CLOCK, [], POLL_GROUP);
        as_unschedule_all_actions(POLL_WAKE, [], POLL_GROUP);
    }
});
register_activation_hook(__FILE__, static function () {
    if (Tracking\enabled() && did_action('action_scheduler_init')) ensure_poll_clock();
});

// Explicit local operator commands. Activation, checkout and packing never enqueue a shipment.
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd courier install', static function () {
        install_schema();
        ensure_poll_clock();
        \WP_CLI::success('Mock courier schema ready.');
    });
    \WP_CLI::add_command('stockifybd courier queue', static function ($args, $options) {
        if (count($args) !== 1 || !ctype_digit($args[0]) || (int)$args[0] < 1) {
            \WP_CLI::error('Supply one synthetic order ID.');
        }
        $id = queue_mock((int)$args[0], $options['profile'] ?? 'status');
        \WP_CLI::success('Mock shipment ' . $id . ' recorded.');
    });
}
