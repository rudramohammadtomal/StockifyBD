<?php
use StockifyBD\Courier as C;
global $wpdb;
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) ||
    trim((string)file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline fixture required.');
$before = ($args[0] ?? '') === 'before';
if ($before) {
    require dirname(ABSPATH).'/wc010-provider.php';
    require dirname(ABSPATH).'/wc010-storage.php';
    C\install_schema();
    if (C\VERSION !== 2) WP_CLI::error('Expected historical WC-010 installer.');
}
[$ship,$events] = C\tables();
$receipts = $wpdb->prefix.'sbd_mock_carrier_receipts';
if ($before) {
    $order = wc_create_order();
    $invoice = 'MOCK-1-'.$order->get_id().'-1';
    $values = ['order_id'=>$order->get_id(),'parcel_seq'=>1,'invoice'=>$invoice,'profile'=>'history','state'=>'mock_booked',
        'cod_amount'=>'1000','currency'=>'BDT','created_utc'=>'2026-01-01 12:00:00','tracking_code'=>'T-'.$invoice,'consignment'=>'C-'.$invoice];
    C\write_query($wpdb->insert($ship,$values));
    $id = $wpdb->insert_id;
    C\write_query($wpdb->insert($events,['shipment_id'=>$id,'event_id'=>'historical','source'=>'mock','raw_status'=>'pending',
        'event_utc'=>'2026-01-01 12:00:00','received_utc'=>'2026-01-01 12:00:00']));
    C\write_query($wpdb->insert($receipts,['invoice'=>$invoice,'consignment'=>'C-'.$invoice,'tracking_code'=>'T-'.$invoice,'calls'=>1,'evidence'=>'receipt']));
}
$rows = array_map(static fn($name)=>$wpdb->get_results("SELECT * FROM $name", ARRAY_A), [$ship,$events,$receipts]);
if ($before) update_option('sbd_tracking_prior_rows',$rows,false);
else {
    $prior = get_option('sbd_tracking_prior_rows');
    foreach ($prior as $table=>$old_rows) {
        if (count($old_rows)!==count($rows[$table])) WP_CLI::error('WC-010 row count changed.');
        foreach ($old_rows as $index=>$old) {
            if (array_intersect_key($rows[$table][$index],$old)!==$old) WP_CLI::error('WC-010 fields changed.');
        }
    }
    if ((int)get_option(C\VERSION_OPTION)!==C\VERSION) WP_CLI::error('Upgrade marker missing.');
}
