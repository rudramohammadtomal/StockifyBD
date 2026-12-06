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
    if (!function_exists('StockifyBD\\Commerce\\Staff\\needs_supply_check')) throw new \RuntimeException('Enable the matching StockifyBD commerce plugin before dispatch.');
    if (\StockifyBD\Commerce\Staff\needs_supply_check($order)) throw new \RuntimeException('Verify supplier availability for the current order lines before dispatch.');
    return $order;
}

function booked_lines(\WC_Order $order): array {
    $lines=[];
    foreach ($order->get_items() as $id=>$item) {
        $lines[$id]=['product'=>$item->get_product_id(),'variation'=>$item->get_variation_id(),'ordered'=>(int)$item->get_quantity()];
    }
    ksort($lines,SORT_NUMERIC);
    return $lines;
}

function destination(\WC_Order $order): array {
    if (!function_exists('StockifyBD\\Commerce\\Checkout\\mobile')) throw new \RuntimeException('Enable the StockifyBD commerce plugin for staff booking.');
    $states = WC()->countries->get_states('BD');
    $address = [
        'recipient'=>trim($order->get_billing_first_name().' '.$order->get_billing_last_name()),
        'phone'=>$order->get_billing_phone(), 'street'=>$order->get_billing_address_1(),
        'area'=>$order->get_billing_city(), 'district'=>$states[$order->get_billing_state()] ?? '',
    ];
    if ($order->get_billing_country() !== 'BD' || in_array('', $address, true) ||
        !\StockifyBD\Commerce\Checkout\mobile($address['phone'])) throw new \RuntimeException('Check the delivery address and Bangladesh mobile.');
    $address['landmark'] = $order->get_billing_address_2();
    $address['district_code'] = $order->get_billing_state();
    return $address;
}

function payload_hash(\WC_Order $order): string {
    $values = [$order->get_id(), destination($order), cod_snapshot((string)$order->get_total()), $order->get_currency()];
    return hash_hmac('sha256', wp_json_encode($values), wp_salt('auth'));
}

function queue_mock(int $order_id, string $profile, string $approved_hash = '', int $actor = 0): int {
    global $wpdb;
    require_schema();
    $order = eligible_fixture($order_id);
    $scenario = (string)$order->get_meta('_sbd_mock_outcome') ?: 'accepted';
    new MockCourierProvider($profile, $scenario);
    if ($actor && (!$approved_hash || !hash_equals(payload_hash($order), $approved_hash))) {
        throw new \RuntimeException('Delivery details changed. Preview again.');
    }
    $amount = cod_snapshot((string)$order->get_total());
    if (!did_action('action_scheduler_init') || !function_exists('as_enqueue_async_action')) {
        throw new \RuntimeException('WooCommerce Action Scheduler is unavailable.');
    }
    [$table] = tables();
    $invoice = sprintf('MOCK-%d-%d-1', get_current_blog_id(), $order_id);
    write_query($wpdb->query($wpdb->prepare("INSERT INTO $table
        (order_id,parcel_seq,invoice,profile,state,cod_amount,currency,created_utc,payload_hash,actor_id,scenario,booked_items)
        VALUES (%d,1,%s,%s,'queued',%s,'BDT',%s,%s,%d,%s,%s) ON DUPLICATE KEY UPDATE id=id",
        $order_id, $invoice, $profile, $amount, gmdate('Y-m-d H:i:s'), $approved_hash, $actor, $scenario, wp_json_encode(booked_lines($order)))));
    // The intent is already durable. Serialize scheduler lookup and insertion even on Woo's hybrid store.
    write_query($wpdb->query('START TRANSACTION'));
    try {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE order_id=%d AND parcel_seq=1 AND invoice=%s FOR UPDATE", $order_id, $invoice));
        if (!$row || $row->profile !== $profile || $amount !== $row->cod_amount || ($actor && $row->payload_hash !== $approved_hash)) {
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
