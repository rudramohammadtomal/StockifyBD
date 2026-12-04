<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

const JOB = 'stockifybd_process_mock_shipment';
const GROUP = 'stockifybd-courier-mock';

function cod_snapshot(string $total): string {
    if (!preg_match('/\A(\d{1,18})(?:\.(\d{1,8}))?\z/', $total, $parts)) {
        throw new \RuntimeException('Unsupported BDT total.');
    }
    $integer = ltrim($parts[1], '0');
    return ($integer === '' ? '0' : $integer) . '.' . str_pad($parts[2] ?? '', 8, '0');
}

function eligible_fixture(int $order_id): \WC_Order {
    if (!function_exists('wc_get_order')) throw new \RuntimeException('WooCommerce is unavailable.');
    $order = wc_get_order($order_id);
    if (!$order instanceof \WC_Order || $order->get_type() !== 'shop_order' ||
        $order->get_meta('_sbd_courier_fixture') !== 'yes' || $order->get_meta('_sbd_ops_stage') !== 'packed' ||
        !$order->has_status('on-hold') || $order->get_payment_method() !== 'cod' || $order->get_currency() !== 'BDT' ||
        $order->get_date_paid()) {
        throw new \RuntimeException('A packed, unpaid synthetic BDT COD order is required.');
    }
    return $order;
}

function queue_mock(int $order_id, string $profile): int {
    global $wpdb;
    require_schema();
    new MockCourierProvider($profile);
    $order = eligible_fixture($order_id);
    $amount = cod_snapshot((string)$order->get_total());
    if (!did_action('action_scheduler_init') || !function_exists('as_enqueue_async_action')) {
        throw new \RuntimeException('WooCommerce Action Scheduler is unavailable.');
    }
    [$table] = tables();
    $invoice = sprintf('MOCK-%d-%d-1', get_current_blog_id(), $order_id);
    write_query($wpdb->query($wpdb->prepare("INSERT INTO $table
        (order_id,parcel_seq,invoice,profile,state,cod_amount,currency,created_utc)
        VALUES (%d,1,%s,%s,'queued',%s,'BDT',%s) ON DUPLICATE KEY UPDATE id=id",
        $order_id, $invoice, $profile, $amount, gmdate('Y-m-d H:i:s'))));
    // The intent is already durable. Serialize scheduler lookup and insertion even on Woo's hybrid store.
    write_query($wpdb->query('START TRANSACTION'));
    try {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE order_id=%d AND parcel_seq=1 AND invoice=%s FOR UPDATE", $order_id, $invoice));
        if (!$row || $row->profile !== $profile || $amount !== $row->cod_amount) {
            throw new \RuntimeException('Existing mock intent conflicts with this request.');
        }
        $args = [(int)$row->id];
        if ($row->state === 'queued' && !as_has_scheduled_action(JOB, $args, GROUP)) {
            if (!as_enqueue_async_action(JOB, $args, GROUP, true) && !as_has_scheduled_action(JOB, $args, GROUP)) {
                throw new \RuntimeException('Intent saved. Repeat the queue command to repair scheduling.');
            }
        }
        write_query($wpdb->query('COMMIT'));
        return (int)$row->id;
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        throw $error;
    }
}

function process_mock(int $id): void {
    global $wpdb;
    require_schema();
    [$shipments, $events] = tables();
    // The mock is pure local computation. A live network call must never use this transaction.
    write_query($wpdb->query('START TRANSACTION'));
    try {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $shipments WHERE id=%d FOR UPDATE", $id));
        if (!$row) throw new \RuntimeException('Unknown mock shipment.');
        if ($row->state === 'queued') {
            $order = eligible_fixture((int)$row->order_id);
            if (cod_snapshot((string)$order->get_total()) !== $row->cod_amount) {
                throw new \RuntimeException('Order total changed since the mock was queued.');
            }
            $provider = new MockCourierProvider($row->profile);
            $receipt = $provider->book($row->invoice);
            $snapshot = $provider->tracking($row->invoice);
            $received = gmdate('Y-m-d H:i:s');
            foreach ($snapshot['events'] as $event) {
                write_query($wpdb->insert($events, ['shipment_id'=>$id, 'event_id'=>$event['id'], 'source'=>$snapshot['source'],
                    'raw_status'=>$event['status'], 'event_utc'=>$event['utc'], 'received_utc'=>$received]));
            }
            write_query($wpdb->update($shipments, ['state'=>'mock_booked', 'consignment'=>$receipt['consignment'],
                'tracking_code'=>$receipt['tracking_code'], 'raw_status'=>$snapshot['status'], 'observed_utc'=>$received], ['id'=>$id]));
        }
        write_query($wpdb->query('COMMIT'));
    } catch (\Throwable $e) {
        $wpdb->query('ROLLBACK');
        throw $e;
    }
}
