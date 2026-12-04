<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

function read_shipment(int $id): object {
    global $wpdb;
    [$table] = tables();
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id));
    if (!$row) throw new \RuntimeException('Unknown mock shipment.');
    return $row;
}

function mark_outcome(int $id, string $state, string $code): void {
    global $wpdb;
    [$table] = tables();
    write_query($wpdb->query($wpdb->prepare("UPDATE $table SET state=%s,outcome_code=%s
        WHERE id=%d AND state IN ('sending','ambiguous')", $state, $code, $id)));
}

function save_receipt(object $row, array $receipt, MockCourierProvider $provider): void {
    global $wpdb;
    if (($receipt['invoice'] ?? '') !== $row->invoice || empty($receipt['consignment']) || empty($receipt['tracking_code'])) {
        throw new MockUnclear('Incomplete mock receipt.');
    }
    $snapshot = $provider->tracking($row->invoice);
    [$shipments,$events] = tables();
    write_query($wpdb->query('START TRANSACTION'));
    try {
        $state = $wpdb->get_var($wpdb->prepare("SELECT state FROM $shipments WHERE id=%d FOR UPDATE", $row->id));
        if (in_array($state,['sending','ambiguous'],true)) {
            $received = gmdate('Y-m-d H:i:s');
            foreach ($snapshot['events'] as $event) {
                write_query($wpdb->insert($events, ['shipment_id'=>$row->id,'event_id'=>$event['id'],'source'=>$snapshot['source'],
                    'raw_status'=>$event['status'],'event_utc'=>$event['utc'],'received_utc'=>$received]));
            }
            write_query($wpdb->update($shipments, ['state'=>'mock_booked','outcome_code'=>'receipt_verified',
                'consignment'=>$receipt['consignment'],'tracking_code'=>$receipt['tracking_code'],
                'raw_status'=>$snapshot['status'],'observed_utc'=>$received], ['id'=>$row->id]));
        }
        write_query($wpdb->query('COMMIT'));
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        throw $error;
    }
}

function reconcile_mock(int $id): void {
    require_schema();
    $row = read_shipment($id);
    if (!in_array($row->state, ['sending','ambiguous'], true)) return;
    $provider = new MockCourierProvider($row->profile, $row->scenario);
    $receipt = $provider->lookup($row->invoice);
    if ($receipt) {
        save_receipt($row, $receipt, $provider);
    } else {
        mark_outcome($id, 'ambiguous', 'receipt_unverified');
    }
}

function process_mock(int $id): void {
    global $wpdb;
    require_schema();
    [$table] = tables();
    $row = read_shipment($id);
    if ($row->state !== 'queued') {
        reconcile_mock($id);
        return;
    }
    try {
        $order = eligible_fixture((int)$row->order_id);
        if (cod_snapshot((string)$order->get_total()) !== $row->cod_amount) throw new \RuntimeException('Order total changed since the mock was queued.');
        if ($row->payload_hash !== '' && !hash_equals($row->payload_hash,payload_hash($order))) throw new \RuntimeException('Delivery details changed.');
    } catch (\RuntimeException $error) {
        write_query($wpdb->query($wpdb->prepare("UPDATE $table SET state='skipped',outcome_code='eligibility_changed' WHERE id=%d AND state='queued'", $id)));
        throw $error;
    }
    $provider = new MockCourierProvider($row->profile, $row->scenario);
    // Autocommit this one-way claim before touching the independent carrier ledger.
    $claim = $wpdb->query($wpdb->prepare("UPDATE $table SET state='sending',attempted_utc=%s WHERE id=%d AND state='queued'", gmdate('Y-m-d H:i:s'), $id));
    write_query($claim);
    if ($claim !== 1) return;
    try {
        do_action('stockifybd_mock_dispatch_claimed',$id);
        $receipt = $provider->book($row->invoice);
        save_receipt($row,$receipt,$provider);
    } catch (MockRefusal $error) {
        mark_outcome($id, 'failed', 'carrier_declined');
    } catch (MockUnclear $error) {
        mark_outcome($id, 'ambiguous', 'reply_unclear');
        reconcile_mock($id);
    } catch (\Throwable $error) {
        mark_outcome($id, 'ambiguous', 'worker_interrupted');
        throw $error;
    }
}
