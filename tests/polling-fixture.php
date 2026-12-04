<?php
use StockifyBD\Courier as C;

global $wpdb;
if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' || !getenv('SBD_LAB_SITE') ||
    realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) || trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline fixture required.');

function check_poll($condition, string $label): void {
    if (!$condition) WP_CLI::error($label);
}
$phase = $args[0] ?? '';
if ($phase==='v3') {
    require dirname(ABSPATH).'/wc011-provider.php';
    require dirname(ABSPATH).'/wc011-storage.php';
    C\install_schema();
    check_poll(C\VERSION===3,'Expected archived v3.');
}
[$ship,$events] = C\tables();
$access = $wpdb->prefix.'sbd_tracking_access';
$receipts = $wpdb->prefix.'sbd_mock_carrier_receipts';
if ($phase==='v3') {
    foreach (['history','status'] as $profile) {
        $order = wc_create_order();
        $order->set_status('on-hold');
        $order->set_payment_method('cod');
        $order->set_currency('BDT');
        $order->set_total(1070);
        $order->save();
        $invoice='MOCK-1-'.$order->get_id().'-1';
        $tracking='T-'.$invoice;
        C\write_query($wpdb->insert($ship,['order_id'=>$order->get_id(),'parcel_seq'=>1,'invoice'=>$invoice,'profile'=>$profile,'state'=>'mock_booked',
            'cod_amount'=>'1070','currency'=>'BDT','created_utc'=>gmdate('Y-m-d H:i:s'),'tracking_code'=>$tracking,'consignment'=>'C-'.$invoice,
            'raw_status'=>'pending','observed_utc'=>'2026-01-01 09:01:00']));
        $ids[$profile]=(int)$wpdb->insert_id;
        C\write_query($wpdb->insert($receipts,['invoice'=>$invoice,'evidence'=>'receipt','calls'=>1,'consignment'=>'C-'.$invoice,'tracking_code'=>$tracking]));
        if ($profile==='history') C\write_query($wpdb->insert($events,['shipment_id'=>$ids[$profile],'event_id'=>'fixture-2','source'=>'mock',
            'raw_status'=>'pending','event_utc'=>'2026-01-01 09:00:00','received_utc'=>'2026-01-01 09:01:00']));
        $proof=hash('sha256',random_bytes(32));
        C\write_query($wpdb->insert($access,['order_id'=>$order->get_id(),'session_hash'=>$proof,'session_until'=>time()+1800]));
        $proofs[$order->get_id()]=$proof;
    }
    update_option('wc012_ids',$ids,false);
    update_option('wc012_proofs',$proofs,false);
    return;
}
C\require_schema();
$ids=get_option('wc012_ids');
$h=$ids['history'];
$s=$ids['status'];
$row=static fn(int $id)=>C\read_shipment($id);
$count=static fn(int $id)=>(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $events WHERE shipment_id=%d",$id));
function release_budget(): void {
    global $wpdb;
    $wpdb->delete($wpdb->options,['option_name'=>C\ACCOUNT_COOLDOWN]);
}
function due_sample(int $id, string $sample): void {
    global $wpdb;
    [$table]=C\tables();
    $wpdb->update($table,['poll_due'=>time()-1,'poll_sample'=>$sample],['id'=>$id]);
}
function clock_count(string $hook): int {
    return count(as_get_scheduled_actions(['hook'=>$hook,'group'=>C\POLL_GROUP,'status'=>'pending','per_page'=>10]));
}
switch ($phase) {
case 'seed':
    check_poll(clock_count(C\POLL_CLOCK)===1 && $row($h)->status_utc==='2026-01-01 09:00:00' && $row($s)->poll_due<=time() && $count($s)===1,'Legacy schedule, history or observation mismatch.');
    foreach(get_option('wc012_proofs') as $oid=>$digest) check_poll($wpdb->get_var($wpdb->prepare("SELECT session_hash FROM $access WHERE order_id=%d",$oid))===$digest,'Guest access changed during upgrade.');
    echo wp_json_encode($ids);
    break;
case 'wake':
    C\wake_poll(); C\wake_poll();
    check_poll(clock_count(C\POLL_WAKE)===1,'Expected one customer/staff wake.');
    break;
case 'first':
    check_poll($row($h)->raw_status==='in_transit' && $count($h)===4 && $row($s)->raw_status==='hold' && $count($s)===2,'First scheduled poll did not merge scans and observations.');
    $view=C\Tracking\snapshot(wc_get_order($row($h)->order_id));
    check_poll($view['location']==='Dhaka hub' && $view['history'][3][3]==='Chattogram hub' && array_column($view['history'],1)===array_values(array_unique(array_column($view['history'],1))),'Supplied location or timeline mismatch.');
    check_poll($row($h)->poll_due>=time()+590 && $row($s)->poll_due>=time()+3550,'Active/held intervals too short.');
    release_budget();
    due_sample($h,'in_transit'); due_sample($s,'hold');
    WP_CLI::success('Real scheduled action, repeated native and fingerprint IDs, supplied hubs and separate status observations.');
    break;
case 'hold-lock':
    C\locked_poll_work('account',static function () {
        $dir=dirname(ABSPATH);
        touch($dir.'/wc012-lock-ready');
        for($i=0;$i<400 && !is_file($dir.'/wc012-release-lock');$i++) { usleep(100000); clearstatcache(); }
    });
    break;
case 'locked':
    check_poll((int)$row($h)->poll_attempts===1 && (int)$row($s)->poll_attempts===1,'Busy account let another worker read.');
    WP_CLI::success('Concurrent worker yielded while account lock was held.');
    break;
case 'replay':
    check_poll($count($h)===4 && $count($s)===2 && (int)$row($h)->poll_attempts===2 && (int)$row($s)->poll_attempts===2,'Concurrent replay duplicated reads or events.');
    release_budget(); C\poll_due_batch();
    check_poll((int)$row($h)->poll_attempts===2,'TTL not honored.');
    WP_CLI::success('Concurrent replay, unchanged status, deduplication and per-parcel TTL.');
    break;
case 'failures':
    $last=$row($h)->observed_utc;
    due_sample($h,'throttled'); due_sample($s,'unknown');
    C\poll_due_batch();
    check_poll(C\account_ready_at()>=time()+1790 && $row($h)->poll_due>=time()+1790 && (int)$row($s)->poll_attempts===2,'Retry-After did not pause account and parcel.');
    C\poll_due_batch();
    check_poll((int)$row($h)->poll_attempts===3 && (int)$row($s)->poll_attempts===2,'Repeated wake bypassed Retry-After.');
    release_budget(); due_sample($h,'outage'); C\poll_due_batch();
    check_poll($row($h)->poll_problem==='provider_unavailable' && (int)$row($h)->poll_failures===2 && $row($h)->poll_due>=time()+590 &&
        $row($h)->observed_utc===$last && $count($h)===4,'Failure cleared cache or skipped backoff.');
    $status_view=C\Tracking\snapshot(wc_get_order($row($s)->order_id));
    check_poll($row($s)->raw_status==='unmapped_fixture' && $status_view['title']==='Courier status needs review' && $status_view['status_only'] && !$status_view['location'],'Unknown status leaked or acquired a location.');
    release_budget(); due_sample($h,'late'); C\poll_due_batch();
    check_poll($row($h)->raw_status==='in_transit' && $row($h)->poll_problem==='older_snapshot' && $count($h)===5,'Late scan did not backfill safely.');
    WP_CLI::success('Account Retry-After, exponential backoff, stale cache, unknown state review and late backfill.');
    break;
case 'terminal':
    release_budget(); due_sample($h,'delivered'); due_sample($s,'delivered'); C\poll_due_batch();
    check_poll($row($h)->terminal_since && $row($s)->terminal_since,'Terminal window missing.');
    release_budget(); due_sample($h,'unknown'); due_sample($s,'hold');
    $wpdb->update($ship,['terminal_since'=>time()-DAY_IN_SECONDS-1],['id'=>$s]);
    C\poll_due_batch();
    check_poll($row($h)->raw_status==='delivered' && $row($s)->raw_status==='delivered' && $row($s)->poll_due===null && $count($s)===4,'Terminal status regressed or polling never stopped.');
    foreach($ids as $id) {
        $o=wc_get_order($row($id)->order_id);
        check_poll($o->has_status('on-hold') && !$o->get_date_paid() && (float)$o->get_total()===1070.0,'Tracking changed COD order.');
    }
    check_poll((int)$wpdb->get_var("SELECT SUM(calls) FROM $receipts")===2,'Polling booked a parcel.');
    WP_CLI::success('Terminal immutability with newer conflicting input, bounded reconciliation and unchanged unpaid COD.');
    break;
case 'limits':
    $saved=$count($h);
    $snapshot=(new C\MockCourierProvider('history'))->tracking($row($h)->invoice);
    foreach(['invoice','large','collision'] as $case) {
        $bad=$snapshot;
        if ($case==='invoice') $bad['invoice']='MOCK-1-987654-1';
        elseif ($case==='large') $bad['events']=array_fill(0,101,$snapshot['events'][0]);
        else {
            $bad['events'][0]['id']='first-before-conflict';
            $bad['events'][1]['status']='hold';
        }
        $wpdb->query('START TRANSACTION');
        try { C\apply_mock_snapshot($row($h),$bad,time()); WP_CLI::error('Invalid snapshot was accepted.'); }
        catch(C\MockTrackingFailure $e) { $wpdb->query('ROLLBACK'); }
        check_poll($count($h)===$saved,'Partial event committed.');
    }
    for($i=0;$i<6;$i++) {
        $o=wc_create_order();
        $wpdb->insert($ship,['order_id'=>$o->get_id(),'parcel_seq'=>1,'invoice'=>'MOCK-1-'.$o->get_id().'-1','profile'=>'status','state'=>'mock_booked',
            'cod_amount'=>'0','currency'=>'BDT','created_utc'=>gmdate('Y-m-d H:i:s'),'poll_due'=>1]);
    }
    release_budget(); C\poll_due_batch();
    check_poll((int)$wpdb->get_var("SELECT COUNT(*) FROM $ship WHERE poll_due=1")===1,'Batch exceeded five.');
    WP_CLI::success('Mismatched invoice, oversized history, rollback on conflicting event and five-parcel batch budget.');
    break;
default: WP_CLI::error('Unexpected fixture phase.');
}
