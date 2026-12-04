<?php
// Helpers and assertions for the short-lived MariaDB created by scripts/test-hpos.ps1 -Courier.
use StockifyBD\Courier as Courier;

global $wpdb;
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) ||
    trim((string)file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline fixture required.');

function expect_courier($value, string $message): void {
    if (!$value) WP_CLI::error($message);
}
function denied_courier(callable $operation, string $expected): void {
    try {
        $operation();
    } catch (RuntimeException | InvalidArgumentException $e) {
        expect_courier(str_contains($e->getMessage(), $expected), 'Unexpected failure: '.$e->getMessage());
        return;
    }
    WP_CLI::error('Expected refusal: '.$expected);
}
add_filter('pre_http_request', static function () {
    throw new RuntimeException('Unexpected HTTP request in mock test.');
}, -1000);

[$shipments, $events] = Courier\tables();
$phase = $args[0] ?? '';
if ($phase === 'seed') {
    expect_courier(\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(), 'HPOS required.');
    expect_courier(get_option(Courier\VERSION_OPTION) === false, 'Activation should not install tables.');
    denied_courier(fn()=>Courier\queue_mock(1, 'history'), 'schema');
    $ids = [];
    foreach (['history', 'status', 'race', 'repair', 'cancel', 'changed', 'unmarked', 'unpacked', 'rollback'] as $name) {
        $order = wc_create_order();
        $order->set_status('on-hold');
        $order->set_currency('BDT');
        $order->set_payment_method('cod');
        $order->set_total('1070.25');
        if ($name !== 'unmarked') $order->update_meta_data('_sbd_courier_fixture','yes');
        $order->update_meta_data('_sbd_ops_stage', $name === 'unpacked' ? 'confirmed' : 'packed');
        $order->save();
        $ids[$name] = $order->get_id();
    }
    update_option('sbd_test_courier_ids', $ids, false);
    echo wp_json_encode($ids);
    return;
}
$ids = get_option('sbd_test_courier_ids');
$row_for = static fn($name) => $wpdb->get_row($wpdb->prepare("SELECT * FROM $shipments WHERE order_id=%d", $ids[$name]));
if ($phase === 'checks') {
    expect_courier((int)$wpdb->get_var("SELECT COUNT(*) FROM $shipments") === 0, 'Orders auto-queued parcels.');
    expect_courier(Courier\cod_snapshot('001070.25') === '1070.25000000' &&
        Courier\cod_snapshot('9007199254740993.19') === '9007199254740993.19000000', 'Decimal amount lost precision.');
    denied_courier(fn()=>Courier\cod_snapshot('-0.01'), 'total');
    foreach (['unmarked', 'unpacked'] as $name) denied_courier(fn()=>Courier\queue_mock($ids[$name], 'status'), 'synthetic');
    denied_courier(fn()=>Courier\queue_mock($ids['status'], 'unknown'), 'profile');
    $provider = new Courier\MockCourierProvider('history');
    expect_courier($provider->supports('history') && $provider->supports('status') && $provider->supports('book') &&
        !$provider->supports('webhook') && !$provider->supports('payout') && !(new Courier\MockCourierProvider('status'))->supports('history'), 'Capability discovery failed.');
    denied_courier(fn()=>$provider->book('ordinary-invoice'), 'mock parcel');
    add_filter('pre_as_enqueue_async_action', '__return_zero');
    denied_courier(fn()=>Courier\queue_mock($ids['repair'], 'status'), 'Intent saved');
    remove_filter('pre_as_enqueue_async_action', '__return_zero');
    $saved = $row_for('repair');
    expect_courier($saved && $saved->state === 'queued' && Courier\queue_mock($ids['repair'], 'status') === (int)$saved->id, 'Queue repair changed intent.');
    foreach (['cancel','changed'] as $name) {
        $sid = Courier\queue_mock($ids[$name], 'status');
        $order = wc_get_order($ids[$name]);
        if ($name === 'cancel') $order->set_status('cancelled');
        else $order->set_total('1200.19');
        $order->save();
        denied_courier(fn()=>Courier\process_mock($sid), $name === 'cancel' ? 'synthetic' : 'total changed');
        expect_courier($row_for($name)->state === 'skipped' && !$row_for($name)->consignment, 'Ineligible job produced a receipt.');
        as_unschedule_all_actions(Courier\JOB, [$sid], Courier\GROUP);
    }
    $id = Courier\queue_mock($ids['rollback'], 'history');
    // A conflicting second event forces an actual write failure after the first insertion.
    expect_courier($wpdb->insert($events,['shipment_id'=>$id,'event_id'=>'fixture-2','source'=>'mock','raw_status'=>'hold',
        'event_utc'=>'2026-01-01 09:00:00','received_utc'=>'2026-01-01 09:00:00']) === 1, 'Could not inject fixture conflict.');
    $prior = $wpdb->suppress_errors();
    try { denied_courier(fn()=>Courier\process_mock($id), 'event_conflict'); }
    finally { $wpdb->suppress_errors($prior); }
    expect_courier((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $events WHERE shipment_id=%d",$id)) === 1 &&
        $row_for('rollback')->state === 'ambiguous' && !$row_for('rollback')->tracking_code, 'Partial receipt escaped rollback.');
    $wpdb->delete($events,['shipment_id'=>$id,'event_id'=>'fixture-2']);
    WP_CLI::success('Eligibility, capabilities, missing scheduler receipt, stale order and transactional rollback.');
    return;
}
if ($phase === 'pending') {
    $actions = as_get_scheduled_actions(['hook'=>Courier\JOB, 'group'=>Courier\GROUP, 'status'=>'pending','per_page'=>20]);
    $scheduled = [];
    foreach ($actions as $action) {
        expect_courier($action->get_group() === Courier\GROUP, 'Wrong courier action group.');
        $scheduled[] = $action->get_args()[0];
    }
    expect_courier(count($scheduled) === 5 && count(array_unique($scheduled)) === 5, 'Expected exactly one pending job per eligible parcel.');
    foreach (['history','status','race','repair','rollback'] as $name) {
        expect_courier(in_array((int)$row_for($name)->id, $scheduled, true), 'Missing queued shipment: '.$name);
    }
    WP_CLI::success('Pending shipments use the dedicated courier hook and group on '.get_class(ActionScheduler::store()).'.');
    return;
}
if ($phase === 'race') {
    // Two independent CLI workers exercise the registered job callback against the same intent.
    do_action(Courier\JOB, (int)$row_for('race')->id);
    return;
}
if ($phase === 'verify') {
    foreach (['history'=>2,'status'=>0,'repair'=>0,'race'=>2,'rollback'=>2] as $name=>$count) {
        $row = $row_for($name);
        expect_courier($row && $row->state === 'mock_booked' && $row->raw_status === 'pending' && $row->observed_utc &&
            $row->tracking_code === 'T-'.$row->invoice && $row->consignment === 'C-'.$row->invoice &&
            $row->cod_amount === '1070.25000000' && $row->currency === 'BDT', 'Receipt mismatch: '.$name);
        $found = $wpdb->get_results($wpdb->prepare("SELECT * FROM $events WHERE shipment_id=%d AND source='mock' ORDER BY event_utc", $row->id));
        expect_courier(count($found) === $count, 'Event count: '.$name);
        if ($count) expect_courier($found[0]->source === 'mock' && $found[0]->raw_status === 'in_review' &&
            $found[1]->raw_status === 'pending' && $found[1]->event_utc === '2026-01-01 09:00:00', 'History mismatch.');
        $order = wc_get_order($ids[$name]);
        expect_courier($order->has_status('on-hold') && $order->get_date_paid() === null && $order->get_meta('_sbd_ops_stage') === 'packed', 'Courier changed order.');
        expect_courier(Courier\queue_mock($ids[$name], $row->profile) === (int)$row->id &&
            !as_has_scheduled_action(Courier\JOB, [(int)$row->id], Courier\GROUP), 'Completed parcel queued again.');
    }
    denied_courier(fn()=>Courier\queue_mock($ids['history'], 'status'), 'conflicts');
    expect_courier((int)$wpdb->get_var("SELECT COUNT(*) FROM $shipments") === 7 && (int)$wpdb->get_var("SELECT COUNT(*) FROM $events WHERE source='mock'") === 6 && (int)$wpdb->get_var("SELECT COUNT(*) FROM $events WHERE source='observation'") === 2, 'Unexpected persisted footprint.');
    WP_CLI::success('History, status only, replay, recovery, order state and fixed row counts.');
    return;
}
if ($phase === 'mode' || $phase === 'liveflag') {
    $phase === 'mode' ? define('STORE_EXTERNAL_MODE', 'live') : define('STORE_STEADFAST_ENABLED', true);
    denied_courier(fn()=>Courier\install_schema(), 'disabled');
    denied_courier(fn()=>Courier\queue_mock($ids['history'], 'history'), 'disabled');
    denied_courier(fn()=>Courier\process_mock(1), 'disabled');
    WP_CLI::success('Configuration rejected at install, queue and execution.');
    return;
}
if ($phase === 'version') {
    update_option(Courier\VERSION_OPTION, Courier\VERSION + 1);
    denied_courier(fn()=>Courier\install_schema(), 'schema');
    denied_courier(fn()=>Courier\process_mock(1), 'schema');
    expect_courier((int)get_option(Courier\VERSION_OPTION) === Courier\VERSION + 1, 'Downgrade changed marker.');
    update_option(Courier\VERSION_OPTION, Courier\VERSION);
    return;
}
WP_CLI::error('Unknown fixture phase.');
