<?php
use StockifyBD\Courier as C;
use StockifyBD\Courier\Finance as F;
use StockifyBD\Commerce\Staff as S;

if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline site required.');

function verify_finance($ok,string $msg): void { if (!$ok) throw new RuntimeException($msg); }

global $wpdb;
$phase=$args[0] ?? '';
if ($phase==='v4') {
    require dirname(ABSPATH).'/wc012-provider.php';
    require dirname(ABSPATH).'/wc012-storage.php';
    C\install_schema();
    verify_finance(C\VERSION===4,'Archived installer required');
    [$table]=C\tables();
    $old=['order_id'=>987654,'parcel_seq'=>1,'invoice'=>'MOCK-1-987654-1','profile'=>'history','state'=>'mock_booked',
        'cod_amount'=>'9.75','currency'=>'BDT','consignment'=>'C-MOCK-1-987654-1','raw_status'=>'delivered','created_utc'=>'2026-01-01 09:00:00',
        'terminal_since'=>1767261600,'poll_due'=>null];
    C\write_query($wpdb->insert($table,$old));
    update_option('sbd_finance_legacy',(int)$wpdb->insert_id,false);
    return;
}
C\require_schema();
if ($phase==='seed') {
    $old=C\read_shipment((int)get_option('sbd_finance_legacy'));
    verify_finance($old->cod_amount==='9.75000000' && $old->consignment==='C-MOCK-1-987654-1' && $old->poll_due===null &&
        $old->booked_items===null && !F\latest($old->id),'Legacy booking changed or inferred finances');
    S\install_roles();
    foreach (['sbd_finance','sbd_fulfillment','sbd_reporting'] as $role) {
        $id=wp_insert_user(['user_login'=>'fixture_'.$role,'user_pass'=>getenv('SBD_TEST_PASSWORD'),'role'=>$role]);
        verify_finance(!is_wp_error($id) && !user_can($id,'manage_options'),'Expected isolated roles');
    }
    wp_set_current_user(get_user_by('login','fixture_sbd_fulfillment')->ID);
    $p=new WC_Product_Simple();
    $p->set_name('Source on request fixture');
    $p->set_regular_price('500.25');
    $p->save();
    $counted=new WC_Product_Simple();
    $counted->set_name('Counted return fixture');
    $counted->set_regular_price('500.25');
    $counted->set_manage_stock(true);
    $counted->set_stock_quantity(20);
    $counted->save();
    $ids=[];
    foreach (['delivered','refused','partial_delivered'] as $case) {
        $order=wc_create_order();
        $order->set_currency('BDT');
        $order->set_payment_method('cod');
        $order->set_billing_country('BD');
        $order->set_billing_state('BD-13');
        $order->set_billing_first_name('Fixture');
        $order->set_billing_phone('01700000000');
        $order->set_billing_address_1('Fixture road');
        $order->set_billing_city('Fixture area');
        $order->update_meta_data('_sbd_courier_fixture','yes');
        $line=$order->add_product($p,1);
        $second=$order->add_product($counted,1);
        $delivery=new WC_Order_Item_Shipping();
        $delivery->set_method_title('Fixture delivery');
        $delivery->set_total('70');
        $order->add_item($delivery);
        $order->calculate_totals();
        $order->update_status('on-hold');
        $oid=$order->get_id();
        try { S\transition($oid,'confirm',false); throw new RuntimeException('Missing supply check accepted'); }
        catch (DomainException $e) { verify_finance(str_contains($e->getMessage(),'supplier'),'Unexpected confirmation denial'); }
        S\transition($oid,'confirm',true);
        S\transition($oid,'pack',false);
        if ($case==='delivered') {
            $item=$order->get_item($line);
            $item->set_quantity(2);
            $item->save();
            try { C\queue_mock($oid,'history'); throw new LogicException('Changed quantity was dispatched'); }
            catch (RuntimeException $e) { verify_finance(str_contains($e->getMessage(),'supplier'),'Unexpected dispatch denial'); }
            $item->set_quantity(1);
            $item->save();
        }
        $id=C\queue_mock($oid,'history');
        C\process_mock($id);
        [$table]=C\tables();
        C\write_query($wpdb->update($table,['poll_due'=>time()-1,'poll_sample'=>$case],['id'=>$id]));
        C\poll_one($id,time());
        $row=C\read_shipment($id);
        verify_finance($row->state==='mock_booked' && $row->raw_status===$case && !F\latest($id),'Tracking created financial evidence or failed');
        $ids[$case]=['id'=>$id,'order'=>$oid,'consignment'=>$row->consignment,'lines'=>[$line,$second]];
    }
    update_option('wc014_test_ids',$ids,false);
    update_option('wc014_products',[$p->get_id(),$counted->get_id(),wc_get_product($counted->get_id())->get_stock_quantity()],false);
    echo wp_json_encode($ids);
    return;
}
$ids=get_option('wc014_test_ids');
if ($phase==='return') {
    $id=$ids['refused']['id'];
    [$table]=C\tables();
    C\write_query($wpdb->update($table,['poll_due'=>time()-1,'poll_sample'=>'returned'],['id'=>$id]));
    C\poll_one($id,time());
    verify_finance(C\read_shipment($id)->raw_status==='returned' && F\latest($id)->revision==2,'Carrier return changed finance');
    return;
}
if ($phase==='verify') {
    $expect=['delivered'=>[2,107050,7000,100050],'refused'=>[3,0,13000,-13000],'partial_delivered'=>[4,57025,7000,50025]];
    foreach ($ids as $case=>$case_data) {
        $v=F\latest($case_data['id']);
        [$number,$cash,$fees,$net]=$expect[$case];
        verify_finance((int)$v->revision===$number && (int)$v->booked===107050 && (int)$v->collected===$cash &&
            (int)$v->fees===$fees && (int)$v->settled===$net && $v->result==='matched' &&
            (int)$v->actor_id===get_user_by('login','fixture_sbd_finance')->ID,'Unexpected final financial evidence');
        $o=wc_get_order($case_data['order']);
        verify_finance($o->has_status('on-hold') && !$o->get_date_paid() && S\stage($o)==='packed','Order state changed');
    }
    [$uncounted,$counted,$remaining]=get_option('wc014_products');
    verify_finance(wc_get_product($uncounted)->get_stock_quantity()===null && wc_get_product($counted)->get_stock_quantity()===$remaining &&
        (int)$remaining===17,'Inventory changed after finance/return or counted stock never reduced');
    echo "PASS BDT ledger, correction history, unpaid HPOS orders, uncounted inventory and no duplicate restock\n";
}
