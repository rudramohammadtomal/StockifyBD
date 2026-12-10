<?php
use StockifyBD\Courier as C;
use StockifyBD\Courier\Tracking as T;
global $wpdb;
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) ||
    trim((string)file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON || !T\enabled()) WP_CLI::error('Disposable offline fixture required.');
$phase = $args[0] ?? '';
if ($phase === 'seed') {
    $users = [];
    foreach (['buyer','other'] as $name) {
        $users[$name] = wp_insert_user(['user_login'=>'fixture_'.$name,'user_pass'=>getenv('SBD_TEST_PASSWORD'),'role'=>'customer']);
        if (is_wp_error($users[$name])) WP_CLI::error('Fixture user creation failed.');
    }
    \WC_Install::create_pages();
    // Even with Reading visibility enabled, the local environment must suppress sitemap HTTP output.
    update_option('blog_public', 1);
    $result = [];
    foreach (['guest','buyer','other','unbooked','cancelled'] as $name) {
        $order = wc_create_order(['customer_id'=>$users[$name] ?? (in_array($name,['unbooked','cancelled'],true)?$users['buyer']:0)]);
        $order->set_date_created('2025-12-31T08:00:00Z');
        $order->set_status($name==='cancelled'?'cancelled':'on-hold');
        $order->set_currency('BDT');
        $order->set_payment_method('cod');
        $order->set_billing_first_name('PRIVATE_FIXTURE_RECIPIENT');
        $order->set_billing_address_1('PRIVATE_FIXTURE_ADDRESS');
        $order->set_customer_note('PRIVATE_FIXTURE_NOTE');
        $order->set_total('1173.81');
        $order->update_meta_data('_sbd_courier_fixture','yes');
        if (!in_array($name,['unbooked','cancelled'],true)) {
            $order->update_meta_data('_sbd_ops_stage','packed');
            $order->update_meta_data('_sbd_confirmed_utc','2025-12-31T10:05:00Z');
            $order->update_meta_data('_sbd_packed_utc','2025-12-31T12:30:00Z');
        }
        $order->save();
        if (in_array($name,['guest','buyer','other'],true)) {
            $parcel = C\queue_mock($order->get_id(), $name==='buyer'?'status':'history');
            C\process_mock($parcel);
        }
        $result[$name] = $order->get_id();
    }
    update_option('sbd_tracking_fixture', $result,false);
    $result['receipt'] = wc_get_order($result['guest'])->get_checkout_order_received_url();
    $result['account'] = wc_get_account_endpoint_url('orders');
    echo wp_json_encode($result);
    return;
}
$ids = get_option('sbd_tracking_fixture');
$id = (int)$ids['guest'];
[$ship] = C\tables();
$access = $wpdb->prefix.'sbd_tracking_access';
switch ($phase) {
    case 'expire-token': $wpdb->update($access,['token_until'=>time()-1],['order_id'=>$id]); break;
    case 'expire-session': $wpdb->update($access,['session_until'=>time()-1],['order_id'=>$id]); break;
    case 'reassign':
        $order=wc_get_order($id); $order->set_customer_id(get_user_by('login','fixture_other')->ID); $order->save(); break;
    case 'returned': $wpdb->update($ship,['raw_status'=>'returned','tracking_code'=>null],['order_id'=>$ids['buyer']]); break;
    case 'wake-count': echo count(as_get_scheduled_actions(['hook'=>C\POLL_WAKE,'group'=>C\POLL_GROUP,'status'=>'pending'])); break;
    case 'stale': $wpdb->update($ship,['observed_utc'=>'2026-01-01 09:00:00','poll_due'=>time()-1],['order_id'=>$ids['buyer']]); break;
    case 'ledger':
        $table=$wpdb->prefix.'sbd_mock_carrier_receipts';
        echo (int)$wpdb->get_var("SELECT SUM(calls) FROM $table");
        break;
    default: WP_CLI::error('Unexpected fixture phase.');
}
