<?php
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_DB_PASSWORD') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE'))) {
    WP_CLI::error('Disposable MariaDB fixture required.');
}
$p = new WC_Product_Simple();
$p->set_name('Reservation fixture');
$p->set_regular_price(100);
$p->set_manage_stock(true);
$p->set_stock_quantity(1);
$p->save();
$order = wc_create_order();
$order->add_product($p, 1);
$order->save();
wc_reserve_stock_for_order($order);
if ((int)wc_get_held_stock_quantity($p) !== 1) WP_CLI::error('Missing initial reservation.');
global $wpdb;
try {
    // Advance only this disposable SQL connection; Woo compares its expiry against NOW().
    $wpdb->query('SET SESSION timestamp = UNIX_TIMESTAMP() + 86400');
    if ((int)wc_get_held_stock_quantity($p) !== 0 || (int)wc_get_product($p->get_id())->get_stock_quantity() !== 1) {
        throw new RuntimeException('Expired reservation still blocked stock or changed inventory.');
    }
} finally {
    $wpdb->query('SET SESSION timestamp = DEFAULT');
    wc_release_stock_for_order($order);
}
WP_CLI::success('Expired reservation no longer blocks the unsold unit.');
