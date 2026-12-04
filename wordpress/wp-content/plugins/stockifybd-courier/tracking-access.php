<?php
namespace StockifyBD\Courier\Tracking;

defined('ABSPATH') || exit;

const COOKIE_NAME = 'sbd_private_tracking';

function route_url(): string {
    return home_url('/track-order/');
}

function enabled(): bool {
    try {
        \StockifyBD\Courier\require_schema();
        return function_exists('wc_get_order') && (is_ssl() || (wp_get_environment_type() === 'local'
            && in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost','127.0.0.1','::1'], true)));
    } catch (\RuntimeException $error) {
        return false;
    }
}

function digest(string $value): string {
    return hash_hmac('sha256', $value, wp_salt('secure_auth'));
}

function secret_format(string $value): bool {
    return (bool)preg_match('/\A[0-9a-f]{64}\z/', $value);
}

function guest_order(int $id): ?\WC_Order {
    $order = $id > 0 ? wc_get_order($id) : false;
    return $order instanceof \WC_Order && $order->get_type() === 'shop_order' && !$order->get_customer_id() ? $order : null;
}

function owned_order(int $id): ?\WC_Order {
    $user = get_current_user_id();
    $order = $user && $id > 0 ? wc_get_order($id) : false;
    return $order instanceof \WC_Order && $order->get_type() === 'shop_order'
        && (int)$order->get_customer_id() === $user ? $order : null;
}

function issue(int $order_id): string {
    global $wpdb;
    $table = $wpdb->prefix.'sbd_tracking_access';
    $token = bin2hex(random_bytes(32));
    \StockifyBD\Courier\write_query($wpdb->query($wpdb->prepare("INSERT INTO $table
        (order_id,token_hash,token_until) VALUES (%d,%s,%d) ON DUPLICATE KEY UPDATE
        token_hash=VALUES(token_hash),token_until=VALUES(token_until),session_hash=NULL,session_until=0",
        $order_id, digest($token), time()+7*DAY_IN_SECONDS)));
    return $token;
}

function revoke(int $id): void {
    global $wpdb;
    \StockifyBD\Courier\write_query($wpdb->delete($wpdb->prefix.'sbd_tracking_access', ['order_id'=>$id], ['%d']));
}

function session_order(string $cookie): ?\WC_Order {
    global $wpdb;
    if (!secret_format($cookie)) return null;
    $table = $wpdb->prefix.'sbd_tracking_access';
    $id = $wpdb->get_var($wpdb->prepare("SELECT order_id FROM $table WHERE session_hash=%s AND session_until>%d", digest($cookie), time()));
    return guest_order((int)$id);
}

function exchange(string $value): bool {
    global $wpdb;
    $prefix = route_url().'#t=';
    $token = str_starts_with($value, $prefix) ? substr($value, strlen($prefix)) : $value;
    if (!secret_format($token)) return false;
    $cookie = bin2hex(random_bytes(32));
    $until = time()+30*MINUTE_IN_SECONDS;
    $table = $wpdb->prefix.'sbd_tracking_access';
    $changed = $wpdb->query($wpdb->prepare("UPDATE $table SET token_hash=NULL,token_until=0,
        session_hash=%s,session_until=%d WHERE token_hash=%s AND token_until>%d",
        digest($cookie), $until, digest($token), time()));
    if ($changed !== 1 || !session_order($cookie)) return false;
    return setcookie(COOKIE_NAME, $cookie, ['expires'=>$until,'path'=>wp_parse_url(route_url(), PHP_URL_PATH),
        'secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Strict']);
}

// Woo already purges expired rows from its rate-limit table. A conditional decrement grants each slot once.
function allow_post(): bool {
    global $wpdb;
    $table = $wpdb->prefix.'wc_rate_limits';
    $key = 'sbd_tracking_'.digest((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $now = time();
    $created = $wpdb->query($wpdb->prepare("INSERT INTO $table (rate_limit_key,rate_limit_expiry,rate_limit_remaining)
        VALUES (%s,%d,20) ON DUPLICATE KEY UPDATE
        rate_limit_remaining=IF(rate_limit_expiry<=%d,20,rate_limit_remaining),
        rate_limit_expiry=IF(rate_limit_expiry<=%d,VALUES(rate_limit_expiry),rate_limit_expiry)", $key,$now+300,$now,$now));
    return $created !== false && $wpdb->query($wpdb->prepare("UPDATE $table SET rate_limit_remaining=rate_limit_remaining-1
        WHERE rate_limit_key=%s AND rate_limit_remaining>0 AND rate_limit_expiry>%d", $key,$now)) === 1;
}

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd tracking revoke', static function ($args) {
        \StockifyBD\Courier\require_schema();
        if (count($args) !== 1 || !ctype_digit($args[0]) || (int)$args[0] < 1) \WP_CLI::error('Supply one order ID.');
        revoke((int)$args[0]);
        \WP_CLI::success('Guest tracking access revoked.');
    });
}
