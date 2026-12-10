<?php
use StockifyBD\Marketing as M;
use StockifyBD\Commerce\Staff;

$marker = dirname(ABSPATH).'/fixture-marker';
if (!defined('WP_CLI') || !WP_CLI || !M\ready() || DB_NAME !== 'stockifybd_hpos_fixture' ||
    wp_get_environment_type() !== 'local' || realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON || !is_file($marker) ||
    trim(file_get_contents($marker)) !== 'stockifybd-wc002-offline-v1') WP_CLI::error('Disposable offline store required.');

if ($args === ['roles']) {
    if (!getenv('SBD_TEST_PASSWORD')) WP_CLI::error('Fixture password required.');
    foreach (['administrator','shop_manager','sbd_reporting','sbd_content','sbd_support'] as $role) {
        $created = wp_insert_user(['user_login'=>'fixture_campaign_'.$role, 'user_pass'=>getenv('SBD_TEST_PASSWORD'), 'role'=>$role]);
        if (is_wp_error($created)) WP_CLI::error('Could not create test role.');
        get_role($role)->remove_cap('sbd_view_campaign_report');
    }
    update_option('sbd_staff_version',4,false);
    return;
}
if ($args === ['check-upgrade']) {
    foreach (['administrator','shop_manager','sbd_reporting','sbd_content'] as $role) {
        if (!get_role($role)->has_cap('sbd_view_campaign_report')) WP_CLI::error("Report missing for $role.");
    }
    if ((int)get_option('sbd_staff_version') !== 5 || get_role('sbd_support')->has_cap('sbd_view_campaign_report') ||
        get_role('sbd_content')->has_cap('sbd_orders_details')) WP_CLI::error('Unexpected role changes.');
    return;
}
global $wpdb;
[$grants,$events] = M\tables();
$id = absint($args[1] ?? 0);
$order = wc_get_order($id);
if (!$order instanceof WC_Order || $order->get_payment_method() !== 'cod' || (float)$order->get_total() !== 1070.0) {
    WP_CLI::error('Expected the isolated COD order.');
}
switch ($args[0]) {
    case 'confirm':
        wp_set_current_user(1);
        $items = array_values($order->get_items());
        $items[0]->set_total('950');
        $items[0]->save();
        $order->calculate_totals();
        Staff\transition($id,'confirm',true);
        do_action('stockifybd_first_cod_confirmation',wc_get_order($id));
        $updated=wc_get_order($id);
        if ($updated->get_date_paid() || (float)$updated->get_total() !== 1020.0) WP_CLI::error('Unexpected cash or confirmation total.');
        break;
    case 'expire':
        $changed = $wpdb->query($wpdb->prepare("UPDATE $grants g JOIN $events e ON e.grant_id=g.grant_id
            SET g.expires=0 WHERE e.event_name='OrderPlaced' AND e.order_id=%d",$id));
        if ($changed !== 1) WP_CLI::error('Missing fixture grant.');
        break;
    default:
        WP_CLI::error('Unknown report fixture operation.');
}
