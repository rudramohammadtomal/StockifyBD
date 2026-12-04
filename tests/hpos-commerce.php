<?php
use Automattic\WooCommerce\Utilities\OrderUtil;
use Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore;

function sbd_expect($value, $name) {
    if (!$value) WP_CLI::error($name);
    WP_CLI::log('PASS ' . $name);
}
sbd_expect(wp_get_environment_type() === 'local' && DB_NAME === 'stockifybd_hpos_fixture' &&
    getenv('SBD_LAB_DB_PASSWORD') && realpath(ABSPATH) === realpath(getenv('SBD_LAB_SITE')) &&
    is_file(dirname(ABSPATH) . '/fixture-marker'), 'isolated MariaDB fixture');
sbd_expect(is_plugin_active('stockifybd-commerce/stockifybd-commerce.php') && get_stylesheet() === 'stockifybd', 'commerce plugin and custom theme active');
sbd_expect(OrderUtil::custom_orders_table_usage_is_enabled() && WC_Data_Store::load('order')->get_current_class_name() === OrdersTableDataStore::class, 'HPOS authoritative order store');
sbd_expect(get_option('woocommerce_custom_orders_table_data_sync_enabled') !== 'yes', 'legacy sync off');
foreach (['cart','checkout'] as $key) {
    sbd_expect(has_shortcode(get_post_field('post_content', wc_get_page_id($key)), 'woocommerce_' . $key), 'assigned classic ' . $key);
}
sbd_expect(get_option('woocommerce_enable_guest_checkout') === 'yes', 'guest checkout enabled');
$gateway = WC()->payment_gateways()->payment_gateways()['cod'];
sbd_expect($gateway instanceof WC_Gateway_COD && $gateway->enabled === 'yes', 'native cash on delivery enabled');
sbd_expect(is_wp_error(wp_remote_get('https://fixture.invalid/test')) && wp_mail('fixture@example.invalid','Fixture','Fixture') === false, 'HTTP and mail blocked');
wc_load_cart();
$product = new WC_Product_Simple();
$product->set_name('Synthetic HPOS fixture');
$product->set_regular_price('125');
$product->set_virtual(true);
$product->set_status('publish');
$product->save();
sbd_expect((bool) WC()->cart->add_to_cart($product->get_id(), 2), 'fixture added to Woo cart');
WC()->cart->calculate_totals();
sbd_expect(str_contains(do_shortcode('[woocommerce_cart]'), 'Synthetic HPOS fixture'), 'classic cart renders product');
sbd_expect(str_contains(do_shortcode('[woocommerce_checkout]'), 'woocommerce-checkout'), 'classic checkout form renders');
$available = WC()->payment_gateways()->get_available_payment_gateways();
sbd_expect(array_keys($available) === ['cod'], 'only native COD available');
$order_id = WC()->checkout()->create_order(['payment_method'=>'cod','billing_country'=>'BD']);
sbd_expect(is_numeric($order_id) && $order_id > 0, 'Woo checkout creates guest order');
$order = wc_get_order($order_id);
sbd_expect($order->get_customer_id() === 0 && $order->get_payment_method() === 'cod' &&
    $order->get_currency() === 'BDT' && (float)$order->get_total() === 250.0, 'HPOS guest order reload with COD, currency and total');
$order->update_meta_data('_stockifybd_fixture', 'roundtrip');
$order->save();
sbd_expect(wc_get_order($order_id)->get_meta('_stockifybd_fixture') === 'roundtrip', 'CRUD metadata round trip');
sbd_expect(in_array((int)$order_id, wc_get_orders(['include'=>[$order_id],'return'=>'ids']), true), 'Woo order query returns fixture');
sbd_expect(wc_get_order($order_id)->get_date_paid() === null, 'order creation does not record cash collection');
