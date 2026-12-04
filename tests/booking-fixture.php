<?php
use StockifyBD\Courier as C;

global $wpdb;
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) ||
    trim((string)file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Marked offline fixture required.');

$phase = $args[0] ?? '';
[$shipments,$events] = C\tables();
$carrier = $wpdb->prefix.'sbd_mock_carrier_receipts';
$ids = get_option('sbd_wc010_fixture_ids',[]);
function booking_assert($ok,string $message): void { if (!$ok) WP_CLI::error($message); }
function booking_fixture(string $name): WC_Order {
    $order = wc_create_order();
    $order->set_status('on-hold');
    $order->set_payment_method('cod');
    $order->set_currency('BDT');
    $order->set_total('1070.25');
    $order->set_billing_country('BD');
    $order->set_billing_state('BD-13');
    $order->set_billing_first_name('Fixture recipient');
    $order->set_billing_address_1('Fixture lane');
    $order->set_billing_city('নমুনা এলাকা');
    $order->set_billing_phone('01700000000');
    $order->update_meta_data('_sbd_ops_stage',$name === 'unpacked' ? 'confirmed' : 'packed');
    if ($name !== 'unmarked') $order->update_meta_data('_sbd_courier_fixture','yes');
    if (in_array($name,['timeout','unknown','status_only','rejected'],true)) $order->update_meta_data('_sbd_mock_outcome',$name);
    $order->save();
    return $order;
}
if ($phase === 'legacy') {
    booking_assert((int)get_option(C\VERSION_OPTION)===1,'Expected installed WC-009 schema.');
    foreach (['legacy_done','legacy_pending'] as $name) {
        $order = booking_fixture($name);
        $id = $order->get_id();
        $ids[$name]=$id;
        $invoice='MOCK-'.get_current_blog_id().'-'.$id.'-1';
        $values=['order_id'=>$id,'parcel_seq'=>1,'invoice'=>$invoice,'profile'=>'status',
            'state'=>'queued','cod_amount'=>'1070.25','currency'=>'BDT','created_utc'=>gmdate('Y-m-d H:i:s')];
        if ($name==='legacy_done') $values=array_merge($values,['state'=>'mock_booked','consignment'=>'C-'.$invoice,'tracking_code'=>'T-'.$invoice]);
        booking_assert($wpdb->insert($shipments,$values)===1,'Could not populate historical schema.');
    }
    update_option('sbd_wc010_fixture_ids',$ids,false);
    return;
}
if ($phase === 'seed') {
    booking_assert((int)get_option(C\VERSION_OPTION)===C\VERSION,'Migration marker missing.');
    foreach ($ids as $name=>$id) {
        $row=C\order_shipment($id);
        booking_assert($row->actor_id==0 && $row->payload_hash==='' && $row->scenario==='accepted','v1 intent changed.');
        C\process_mock((int)$row->id);
        $result=C\read_shipment((int)$row->id);
        booking_assert($result->state==='mock_booked' && $result->tracking_code==='T-'.$row->invoice,'Legacy receipt lost.');
    }
    foreach (['single','bulk','timeout','unknown','status_only','rejected','unmarked','unpacked','stale',
              'stale_worker','crash_before','crash_after','omitted'] as $name) $ids[$name]=booking_fixture($name)->get_id();
    update_option('sbd_wc010_fixture_ids',$ids,false);
    echo wp_json_encode($ids);
    return;
}
if ($phase==='edit') {
    $order=wc_get_order($ids[$args[1]]);
    $order->set_billing_address_1('Updated fixture lane');
    $order->save();
    return;
}
if ($phase==='crash') {
    $name=$args[1];
    $hook=$name==='crash_after' ? 'stockifybd_mock_carrier_recorded' : 'stockifybd_mock_dispatch_claimed';
    add_action($hook,static function () {exit(72);});
    C\process_mock((int)C\order_shipment($ids[$name])->id);
    WP_CLI::error('Crash point not reached.');
}
if ($phase==='verify') {
    $states=['single'=>'mock_booked','bulk'=>'mock_booked','timeout'=>'mock_booked','status_only'=>'ambiguous','unknown'=>'ambiguous',
        'rejected'=>'failed','stale_worker'=>'skipped','crash_before'=>'ambiguous','crash_after'=>'mock_booked',
        'legacy_pending'=>'mock_booked','legacy_done'=>'mock_booked'];
    $actor=get_user_by('login','fixture_sbd_fulfillment')->ID;
    foreach ($states as $name=>$state) {
        $row=C\order_shipment($ids[$name]);
        booking_assert($row && $row->state===$state,'Wrong state: '.$name);
        $count=(int)$wpdb->get_var($wpdb->prepare("SELECT calls FROM $carrier WHERE invoice=%s",$row->invoice));
        $expected=in_array($name,['stale_worker','crash_before','legacy_done'],true) ? 0 : 1;
        booking_assert($count===$expected,'Wrong outbound mock call count: '.$name);
        if (!str_starts_with($name,'legacy')) booking_assert((int)$row->actor_id===$actor && strlen($row->payload_hash)===64,'Missing approval.');
        booking_assert(($state==='mock_booked') === ($row->tracking_code==='T-'.$row->invoice),'Wrong receipt: '.$name);
        $order=wc_get_order($ids[$name]);
        booking_assert($order->get_date_paid()===null && $order->has_status('on-hold') && $order->get_meta('_sbd_ops_stage')==='packed','Order changed.');
    }
    foreach (['stale','omitted','unmarked','unpacked'] as $name) booking_assert(!C\order_shipment($ids[$name]),'Unexpected intent: '.$name);
    booking_assert((int)$wpdb->get_var("SELECT COUNT(*) FROM $shipments")===count($states),'Duplicate intent.');
    WP_CLI::success('Verified 11 unique invoices, exact mock submit counts, staff audit, crash recovery, v1 history and unpaid COD.');
    return;
}
WP_CLI::error('Unknown phase.');
