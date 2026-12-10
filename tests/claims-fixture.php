<?php
use StockifyBD\Commerce\Claims as Cases;

if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline store required.');

$phase=$args[0] ?? '';
if ($phase==='seed') {
    WC_Install::create_pages();
    \StockifyBD\Commerce\Staff\install_roles();
    $users=[];
    foreach (['buyer'=>'customer','other'=>'customer','support'=>'sbd_support','finance'=>'sbd_finance','report'=>'sbd_reporting'] as $name=>$role) {
        $users[$name]=wp_insert_user(['user_login'=>'fixture_case_'.$name,'user_pass'=>getenv('SBD_TEST_PASSWORD'),'role'=>$role]);
        if (is_wp_error($users[$name])) WP_CLI::error('Synthetic user creation failed.');
    }
    $product=new WC_Product_Simple();
    $product->set_name('Source after ordering fixture');
    $product->set_regular_price('500');
    $product->save();
    $result=['product'=>$product->get_id()];
    foreach (['buyer','guest'] as $name) {
        $o=wc_create_order(['customer_id'=>$users[$name] ?? 0]);
        $o->set_currency('BDT');
        $o->set_payment_method('cod');
        $line=$o->add_product($product,2);
        $o->calculate_totals();
        $o->set_status('on-hold');
        $o->save();
        $result[$name]=['order'=>$o->get_id(),'line'=>$line,'url'=>$name==='guest'?$o->get_checkout_order_received_url():$o->get_view_order_url()];
    }
    update_option('sbd_claim_fixture',$result,false);
    echo wp_json_encode($result);
    return;
}
$fixture=get_option('sbd_claim_fixture');
$buyer=wc_get_order($fixture['buyer']['order']);
$guest=wc_get_order($fixture['guest']['order']);
if ($phase==='refunds') {
    foreach (['buyer'=>$buyer,'guest'=>$guest] as $name=>$order) {
        if ($order->get_total_refunded()!=0 || $order->get_status()!=='on-hold') WP_CLI::error('Claim changed order/refund.');
        $refund=wc_create_refund(['order_id'=>$order->get_id(),'amount'=>'100','reason'=>'Disposable bookkeeping fixture','refund_payment'=>false,'restock_items'=>false]);
        if (is_wp_error($refund)) WP_CLI::error('Fixture refund creation failed.');
        $ids[$name]=$refund->get_id();
    }
    echo wp_json_encode($ids);
    return;
}
if ($phase==='verify') {
    $product=wc_get_product($fixture['product']);
    if ($product->get_manage_stock() || $product->get_stock_quantity()!==null || $buyer->get_total_refunded()!=100 ||
        count(Cases\cases($buyer->get_id()))!==1 || count(Cases\cases($guest->get_id()))!==1) WP_CLI::error('Unexpected stock, refund or case count.');
    $type=get_post_type_object(Cases\TYPE);
    if ($type->public || $type->show_in_rest || !$type->exclude_from_search) WP_CLI::error('Case visibility mismatch.');
    $guest_case=Cases\cases($guest->get_id())[0]->ID;
    $buyer_case=Cases\cases($buyer->get_id())[0]->ID;
    WC_Privacy_Erasers::remove_order_personal_data($guest);
    if (get_post($guest_case) || Cases\cases($guest->get_id()) || !Cases\cases($buyer->get_id())) WP_CLI::error('Anonymization failed to remove only guest case.');
    $id=$buyer->get_id();
    $buyer->delete(true);
    if (get_post($buyer_case) || Cases\cases($id)) WP_CLI::error('Permanent order deletion left private case.');
    echo 'PASS privacy erasure, order deletion, refund and unmanaged stock invariants';
    return;
}
WP_CLI::error('Unknown fixture phase.');
