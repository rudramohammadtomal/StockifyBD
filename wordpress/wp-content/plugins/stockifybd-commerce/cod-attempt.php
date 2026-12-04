<?php
namespace StockifyBD\Commerce\COD;

defined('ABSPATH') || exit;

// A new cart after successful checkout is a new purchase, even with the same items.
function attempt(): string {
    $token = WC()->session->get('stockifybd_cod_attempt');
    if (!$token) {
        $token = wp_generate_uuid4();
        WC()->session->set('stockifybd_cod_attempt', $token);
    }
    return $token;
}
add_action('woocommerce_add_to_cart', __NAMESPACE__ . '\\attempt');
add_action('woocommerce_cart_emptied', static function () {
    if (WC()->session) WC()->session->__unset('stockifybd_cod_attempt');
});
add_action('woocommerce_after_checkout_billing_form', static function () {
    printf('<input type="hidden" name="stockifybd_cod_attempt" value="%s">', esc_attr(attempt()));
});

function attempt_key(string $token): string {
    return hash_hmac('sha256', WC()->session->get_customer_id() . ':' . $token, wp_salt('nonce'));
}

function lock_attempt(string $key): bool {
    global $wpdb;
    if (defined('DB_ENGINE') && DB_ENGINE === 'sqlite') {
        // SQLite is supported only in the single-host local fixture. Bound file count.
        if (wp_get_environment_type() !== 'local' || !defined('FQDBDIR')) return false;
        $file = fopen(trailingslashit(FQDBDIR) . 'sbd-checkout-' . substr($key, 0, 2) . '.lock', 'c');
        if (!$file) return false;
        if (!flock($file, LOCK_EX | LOCK_NB)) { fclose($file); return false; }
        register_shutdown_function(static function () use ($file) { fclose($file); });
        return true;
    }
    // Session-level database lock spans Woo's independent order/stock writes.
    $name = 'sbd-cod-' . substr($key, 0, 48);
    if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $name)) !== 1) return false;
    register_shutdown_function(static function () use ($wpdb,$name) {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $name));
    });
    return true;
}

add_action('woocommerce_after_checkout_validation', static function ($data, $errors) {
    if ($errors->has_errors() || ($data['payment_method'] ?? '') !== 'cod' || !empty($data['woocommerce_checkout_update_totals'])) return;
    $token = $_POST['stockifybd_cod_attempt'] ?? '';
    if (!is_string($token) || !$token || !hash_equals((string)WC()->session->get('stockifybd_cod_attempt'), $token)) {
        $errors->add('sbd_refresh', 'Your cart has changed. Refresh checkout before placing your order.');
        return;
    }
    $key = attempt_key($token);
    if (!lock_attempt($key)) {
        $errors->add('sbd_busy', 'Your order submission is being checked. Please wait before trying again.');
        return;
    }
    $args = ['limit'=>1,'return'=>'ids','type'=>'shop_order'];
    if (\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
        $args['meta_query'] = [['key'=>'_stockifybd_cod_attempt','value'=>$key]];
    } else {
        $args['stockifybd_attempt'] = $key;
    }
    $matches = wc_get_orders($args);
    if ($matches) {
        $errors->add('sbd_repeat', 'This checkout already has an order. Check your order confirmation before trying again.');
        return;
    }
    add_action('woocommerce_checkout_create_order', static function ($order) use ($key) {
        $order->update_meta_data('_stockifybd_cod_attempt', $key);
    });
}, 100, 2);

// Woo fires this only inside create_order(), before handing the order to the gateway.
// Preserve the rejected record and prevent a pending, unreserved order from being paid later.
add_action('woocommerce_checkout_order_exception', static function ($order) {
    if ($order->get_id() && $order->has_status('pending') && $order->get_payment_method() === 'cod' &&
        $order->get_meta('_stockifybd_cod_attempt')) {
        $order->update_status('cancelled', 'Checkout stopped before the COD order was accepted.');
        if (WC()->session) WC()->session->__unset('stockifybd_cod_attempt');
    }
}, 20);

add_filter('woocommerce_cod_process_payment_order_status', static function ($status, $order) {
    return $order->get_total() > 0 ? 'on-hold' : $status;
}, 10, 2);
add_filter('woocommerce_thankyou_order_received_text', static function ($text, $order) {
    if ($order instanceof \WC_Order && $order->get_payment_method() === 'cod' && $order->has_status('on-hold') && !$order->get_date_paid()) {
        return __('Order received. Please pay the order total in cash when your delivery arrives.', 'stockifybd-commerce');
    }
    return $text;
}, 10, 2);

add_filter('woocommerce_order_data_store_cpt_get_orders_query', static function ($args,$vars) {
    if (isset($vars['stockifybd_attempt'])) {
        $args['meta_query'][] = ['key'=>'_stockifybd_cod_attempt','value'=>$vars['stockifybd_attempt']];
    }
    return $args;
}, 10, 2);
