<?php
use StockifyBD\Commerce\Staff;
use StockifyBD\Courier;

global $wpdb;
$phase=$args[0] ?? '';
$database=in_array($phase,['seed','after-backup','verify-source'],true) ? 'stockifybd_hpos_fixture' : 'stockifybd_recovery_fixture';
if (DB_NAME!==$database || wp_get_environment_type()!=='local' || !getenv('SBD_LAB_SITE') ||
    realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1') WP_CLI::error('Isolated fixture required.');
Courier\require_mock_mode();

if ($phase==='seed') {
    wp_set_current_user((int)get_users(['role'=>'administrator','fields'=>'ID','number'=>1])[0]);
    $product=new WC_Product_Simple();
    $product->set_name('Recovery sample');
    $product->set_regular_price('129');
    $product->save();
    $orders=[];
    foreach (['booked','queued'] as $state) {
        $order=wc_create_order();
        $order->set_status('on-hold');
        $order->set_currency('BDT');
        $order->set_payment_method('cod');
        $order->add_product($product,2);
        $order->calculate_totals();
        $order->update_meta_data('_sbd_courier_fixture','yes');
        $order->save();
        Staff\transition($order->get_id(),'confirm',true);
        Staff\transition($order->get_id(),'pack',false);
        $shipment=Courier\queue_mock($order->get_id(),'status');
        if ($state==='booked') {
            // Consume only this synthetic booking. Leave the second order's job pending.
            as_unschedule_action(Courier\JOB,[$shipment],Courier\GROUP);
            Courier\process_mock($shipment);
        }
        $orders[$state]=$order->get_id();
    }
    $upload=wp_upload_bits('recovery-proof.txt',null,'Synthetic recovery evidence.');
    if ($upload['error']) WP_CLI::error($upload['error']);
    update_option('sbd_recovery_sample',[$orders,_wp_relative_upload_path($upload['file'])],false);
    wp_schedule_single_event(time()-10,'sbd_recovery_heartbeat');
} elseif ($phase==='after-backup') {
    [$orders]=get_option('sbd_recovery_sample');
    $prior=wc_get_order($orders['booked']);
    $items=array_values($prior->get_items());
    $late=wc_create_order();
    $late->set_status('on-hold');
    $late->set_currency('BDT');
    $late->set_payment_method('cod');
    $late->add_product($items[0]->get_product(),1);
    $late->calculate_totals();
    $late->save();
    $prior->update_meta_data('_sbd_recovery_late_edit','post-backup');
    $prior->save();
    echo (int)$late->get_id();
    return;
} elseif (!in_array($phase,['verify','verify-source'],true)) WP_CLI::error('Unexpected recovery phase.');

[$orders,$upload]=get_option('sbd_recovery_sample');
[$table,$events]=Courier\tables();
$snapshot=['orders'=>[], 'order_ids'=>wc_get_orders(['type'=>'shop_order','return'=>'ids','limit'=>-1,'orderby'=>'ID','order'=>'ASC'])];
foreach ($orders as $state=>$id) {
    $order=wc_get_order($id);
    if (!$order || ! $order->has_status('on-hold') || $order->get_date_paid() || $order->get_payment_method()!=='cod' ||
        $order->get_meta('_sbd_ops_stage')!=='packed' || Staff\needs_supply_check($order) ||
        (float)$order->get_total()!==258.0 || $order->get_item_count()!==2) WP_CLI::error('Order data mismatch.');
    $row=$wpdb->get_row($wpdb->prepare("SELECT id,invoice,state FROM $table WHERE order_id=%d",$id),ARRAY_A);
    if (!$row || $row['state']!==($state==='booked'?'mock_booked':'queued')) WP_CLI::error('Durable shipment state mismatch.');
    $row['calls']=(int)$wpdb->get_var($wpdb->prepare("SELECT calls FROM {$wpdb->prefix}sbd_mock_carrier_receipts WHERE invoice=%s",$row['invoice']));
    $row['pending']=(bool)as_has_scheduled_action(Courier\JOB,[(int)$row['id']],Courier\GROUP);
    if ($row['calls']!==($state==='booked'?1:0) || $row['pending']!==($state==='queued')) WP_CLI::error('Unexpected mock receipt or queue state.');
    $row['lines']=[];
    foreach ($order->get_items() as $item) {
        $row['lines'][]=[$item->get_product_id(),$item->get_variation_id(),$item->get_quantity(),$item->get_total()];
    }
    $row['late_edit']=$order->get_meta('_sbd_recovery_late_edit');
    $snapshot['orders'][$id]=$row;
}
$snapshot['events']=(int)$wpdb->get_var("SELECT COUNT(*) FROM $events");
$snapshot['media']=hash_file('sha256',wp_get_upload_dir()['basedir'].'/'.$upload);
$snapshot['currency']=get_woocommerce_currency();
$snapshot['theme']=get_stylesheet();
if (!\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ||
    $snapshot['currency']!=='BDT' || $snapshot['theme']!=='stockifybd' ||
    !$snapshot['media'] || ($phase==='seed' && !wp_next_scheduled('sbd_recovery_heartbeat')) ||
    !is_wp_error(wp_remote_get('https://fixture.invalid/')) || wp_mail('fixture@example.invalid','Fixture','Fixture')!==false)
    WP_CLI::error('Store or offline guard mismatch.');
echo wp_json_encode($snapshot);
