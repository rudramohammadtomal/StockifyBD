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

$description = "StockifyBD fixture with a six-month service warranty.\n\nপরীক্ষার পণ্য।";
$brand_copy = "Recovery brand guide.\n\nব্র্যান্ডের পরিচিতি।";
$late_brand_copy = $brand_copy."\n\nEdited after backup.";
$source_url = 'https://manufacturer.example.invalid/recovery-model';

// Older release packages predate the campaign dashboard permission.
$commerce = get_file_data(WP_PLUGIN_DIR.'/stockifybd-commerce/stockifybd-commerce.php', ['version'=>'Version']);
$has_campaign_roles = version_compare($commerce['version'], '0.12.1', '>=');
$campaign_cap = 'sbd_view_campaign_report';

if ($phase==='seed') {
    wp_set_current_user((int)get_users(['role'=>'administrator','fields'=>'ID','number'=>1])[0]);
    $product=new WC_Product_Simple();
    $brand = wp_insert_term('Recovery fixture brand','product_brand',['description'=>$brand_copy]);
    if (is_wp_error($brand)) WP_CLI::error('Could not create recovery fixture brand.');
    $product->set_brand_ids([(int)$brand['term_id']]);
    $product->set_description($description);
    $product->update_meta_data('_sbd_search_source',$source_url);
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
    $brand = get_term_by('slug','recovery-fixture-brand','product_brand');
    if (!$brand || is_wp_error(wp_update_term($brand->term_id,'product_brand',['description'=>$late_brand_copy]))) {
        WP_CLI::error('Could not exercise the later merchant edit.');
    }
    if ($has_campaign_roles) {
        get_role('sbd_content')->remove_cap($campaign_cap);
    }
    echo (int)$late->get_id();
    return;
} elseif (!in_array($phase,['verify','verify-source'],true)) WP_CLI::error('Unexpected recovery phase.');

[$orders,$upload]=get_option('sbd_recovery_sample');
[$table,$events]=Courier\tables();
$snapshot=['orders'=>[], 'order_ids'=>wc_get_orders(['type'=>'shop_order','return'=>'ids','limit'=>-1,'orderby'=>'ID','order'=>'ASC'])];
if ($has_campaign_roles) {
    $allowed = ['administrator', 'shop_manager', 'sbd_reporting'];
    if ($phase !== 'verify-source') {
        $allowed[] = 'sbd_content';
    }
    foreach (['administrator','shop_manager','sbd_content','sbd_reporting','sbd_support',
              'sbd_inventory','sbd_fulfillment','sbd_finance','customer'] as $slug) {
        $role = get_role($slug);
        if (!$role || $role->has_cap($campaign_cap) !== in_array($slug, $allowed, true)) {
            WP_CLI::error("Campaign report permission mismatch for $slug in $phase.");
        }
        $snapshot['campaign_access'][$slug] = $role->has_cap($campaign_cap);
    }
}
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
$booked_order = wc_get_order($orders['booked']);
$line = array_values($booked_order->get_items())[0];
$catalog_product = $line->get_product();
$brand_ids = $catalog_product ? $catalog_product->get_brand_ids('edit') : [];
if (count($brand_ids)!==1) WP_CLI::error('Restored product brand relationship mismatch.');
$brand = get_term((int)$brand_ids[0], 'product_brand', OBJECT, 'raw');
$expected_brand_copy = $phase==='verify-source' ? $late_brand_copy : $brand_copy;
if (!$brand || is_wp_error($brand) || $brand->slug!=='recovery-fixture-brand' ||
    $brand->description!==$expected_brand_copy || $catalog_product->get_description('edit')!==$description ||
    $catalog_product->get_meta('_sbd_search_source')!==$source_url || $catalog_product->get_manage_stock()) {
    WP_CLI::error('Restored merchant copy, manufacturer source or unmanaged stock mismatch.');
}
$snapshot['catalog'] = [$catalog_product->get_id(),$brand->term_id,$brand->description,
    $catalog_product->get_description('edit'),$catalog_product->get_meta('_sbd_search_source')];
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
