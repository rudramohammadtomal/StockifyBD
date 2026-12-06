<?php
namespace StockifyBD\Courier\Tracking;

defined('ABSPATH') || exit;

function field(array $source, string $name): string {
    $value = $source[$name] ?? '';
    return is_string($value) ? trim(wp_unslash($value)) : '';
}

function language(): string {
    return field($_GET, 'lang') === 'bn' ? 'bn' : 'en';
}

function label(string $english, string $bangla): string {
    return language() === 'bn' ? $bangla : $english;
}

function track_link(\WC_Order $order): string {
    return add_query_arg('order', $order->get_id(), route_url());
}

add_filter('woocommerce_my_account_my_orders_actions', static function ($actions, $order) {
    if (enabled() && owned_order($order->get_id())) $actions['sbd-track'] = ['url'=>track_link($order),'name'=>'Track order'];
    return $actions;
}, 10, 2);

add_action('woocommerce_view_order', static function ($id) {
    if (enabled() && ($order = owned_order((int)$id))) echo '<p><a class="button" href="'.esc_url(track_link($order)).'">Track order</a></p>';
});

add_action('woocommerce_thankyou', static function ($id) {
    if (!enabled() || !is_order_received_page()) return;
    if ($order = owned_order((int)$id)) {
        echo '<p><a class="button" href="'.esc_url(track_link($order)).'">Track order</a></p>';
        return;
    }
    $order = guest_order((int)$id);
    $key = field($_GET, 'key');
    if (is_user_logged_in() || !$order || $key === '' || !hash_equals($order->get_order_key(), $key)) return;
    echo '<form method="post" action="'.esc_url(route_url()).'"><input type="hidden" name="intent" value="issue"><input type="hidden" name="order" value="'.esc_attr($id).'"><input type="hidden" name="receipt" value="'.esc_attr($key).'">';
    wp_nonce_field('sbd_issue_'.$key, 'proof', false);
    echo '<button class="button" type="submit">Get private tracking link</button></form>';
});

add_action('stockifybd_tracking_navigation', static function () {
    if (enabled()) echo '<a href="'.esc_url(route_url()).'">Track order</a>';
});

function delivery_status(string $value): string {
    return match ($value) {
        'pending'=>label('Pending with courier','কুরিয়ারের কাছে অপেক্ষমাণ'),
        'in_review'=>label('Under review','পর্যালোচনাধীন'),
        'in_transit'=>label('In transit','পরিবহন চলছে'),
        'delivered_approval_pending','partial_delivered_approval_pending','cancelled_approval_pending'=>label('Awaiting approval','অনুমোদনের অপেক্ষায়'),
        'delivered'=>label('Delivered','ডেলিভারি সম্পন্ন'),
        'partial_delivered'=>label('Partially delivered','আংশিক ডেলিভারি'),
        'cancelled'=>label('Cancelled','বাতিল'),
        'hold'=>label('On hold','স্থগিত'),
        'refused'=>label('Delivery refused','গ্রাহক পার্সেল গ্রহণ করেননি'),
        'returned'=>label('Returned','ফেরত এসেছে'),
        default=>label('Courier status needs review','কুরিয়ারের অবস্থা যাচাই করা হচ্ছে'),
    };
}

function snapshot(\WC_Order $order): array {
    global $wpdb;
    [$shipments,$events] = \StockifyBD\Courier\tables();
    // WC-010 creates exactly one parcel per order, sequence 1.
    $row = $wpdb->get_row($wpdb->prepare("SELECT id,state,profile,tracking_code,raw_status,observed_utc,poll_due,poll_problem FROM $shipments
        WHERE order_id=%d AND parcel_seq=1", $order->get_id()));
    if ($wpdb->last_error) throw new \RuntimeException('Shipment read unavailable.');
    $history = [];
    if ($row) {
        $source = $row->profile === 'status' ? 'observation' : 'mock';
        $history = $wpdb->get_results($wpdb->prepare("SELECT raw_status,event_utc,hub,next_hub FROM $events WHERE shipment_id=%d AND source=%s ORDER BY event_utc DESC,event_id DESC LIMIT 51", $row->id,$source));
        if ($wpdb->last_error) throw new \RuntimeException('Event read unavailable.');
    }
    $milestones = [];
    $created = $order->get_date_created();
    if ($created) $milestones[] = [label('Order received','অর্ডার গৃহীত'), $created->getTimestamp()];
    foreach (['confirmed'=>label('Confirmed','নিশ্চিত'), 'packed'=>label('Packed','প্যাক সম্পন্ন')] as $stage=>$title) {
        $stamp = $order->get_meta('_sbd_'.$stage.'_utc');
        if ($stamp && ($time = strtotime($stamp)) !== false) $milestones[] = [$title, $time];
    }
    $booked = $row && $row->state === 'mock_booked';
    $title = $booked ? delivery_status((string)$row->raw_status) : label('Awaiting courier booking','কুরিয়ার বুকিংয়ের অপেক্ষায়');
    if ($row && !$booked) $title = label('Awaiting courier confirmation','কুরিয়ারের নিশ্চিতকরণের অপেক্ষায়');
    if ($order->has_status('cancelled')) $title = label('Order cancelled','অর্ডার বাতিল');
    $observed = $row && $row->observed_utc ? strtotime($row->observed_utc.' UTC') : null;
    $partial = count($history)>50;
    $history = array_reverse(array_slice($history,0,50));
    $stale = $observed && time()-$observed > DAY_IN_SECONDS;
    if ($stale && $booked && $row->poll_due !== null && (int)$row->poll_due <= time()) \StockifyBD\Courier\wake_poll();
    $places = ['dhaka'=>label('Dhaka hub','ঢাকা হাব'),'chattogram'=>label('Chattogram hub','চট্টগ্রাম হাব')];
    $location = $history ? end($history)->hub : null;
    return ['ref'=>'•••'.substr((string)$order->get_order_number(), -2), 'title'=>$title,
        'code'=>$row ? (string)$row->tracking_code : '', 'booked'=>$booked, 'store'=>$milestones,
        'observed'=>$observed,'stale'=>$stale,'sync_problem'=>$row && !in_array($row->poll_problem,['','unknown_status'],true),
        'status_only'=>$row && $row->profile==='status','partial'=>$partial,'location'=>$places[$location] ?? null,
        'history'=>array_map(static fn($event)=>[delivery_status($event->raw_status),strtotime($event->event_utc.' UTC'),
            $places[$event->hub] ?? null,$places[$event->next_hub] ?? null], $history)];
}

function handle(): void {
    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (untrailingslashit((string)$path) !== untrailingslashit(wp_parse_url(route_url(), PHP_URL_PATH))) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('Content-Type: text/html; charset=UTF-8');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $data = null;
    $link = '';
    $message = '';
    $target = language() === 'bn' ? add_query_arg('lang','bn',route_url()) : route_url();
    $order = null;
    $denied = label('Tracking access could not be verified. Open your order confirmation or sign in to your account.','ট্র্যাকিং যাচাই করা যায়নি। অর্ডার নিশ্চিতকরণ খুলুন অথবা অ্যাকাউন্টে প্রবেশ করুন।');
    $id = field($_GET, 'order');
    status_header(200);
    try {
        if (!in_array($method, ['GET','HEAD','POST'], true)) {
            status_header(405);
            header('Allow: GET, HEAD, POST');
            $message = $denied;
        } elseif (!enabled()) {
            status_header(503);
            $message = label('Tracking is temporarily unavailable. Please try again later.','ট্র্যাকিং সাময়িকভাবে বন্ধ। পরে আবার চেষ্টা করুন।');
        } elseif ($method === 'POST') {
            $origin = get_http_origin();
            $site_origin = wp_parse_url(route_url());
            $expected = $site_origin['scheme'].'://'.$site_origin['host'].(isset($site_origin['port']) ? ':'.$site_origin['port'] : '');
            $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            // A no-referrer form may send an opaque origin even on this page.
            $same_origin = $origin === $expected || ($origin === 'null' && $site === 'same-origin');
            if (($origin && !$same_origin) || $site === 'cross-site') {
                status_header(403);
                $message = $denied;
            } elseif (!allow_post()) {
                status_header(429);
                header('Retry-After: 300');
                $message = label('Too many attempts. Please try again in five minutes.','অনেকবার চেষ্টা হয়েছে। পাঁচ মিনিট পরে চেষ্টা করুন।');
            } elseif (!is_user_logged_in() && field($_POST,'intent') === 'issue') {
                $key = field($_POST,'receipt');
                $source = field($_POST,'order');
                $guest = ctype_digit($source) ? guest_order((int)$source) : null;
                if ($guest && $key !== '' && hash_equals($guest->get_order_key(), $key) && wp_verify_nonce(field($_POST,'proof'), 'sbd_issue_'.$key)) {
                    $link = route_url().'#t='.issue($guest->get_id());
                } else $message = $denied;
            } elseif (!is_user_logged_in() && field($_POST,'intent') === 'exchange' && exchange(field($_POST,'access'))) {
                wp_safe_redirect($target, 303);
                exit;
            } else $message = $denied;
        } elseif (array_key_exists('order', $_GET)) {
            $order = ctype_digit($id) ? owned_order((int)$id) : null;
            if (!$order) $message = $denied;
        } elseif (!is_user_logged_in() && isset($_COOKIE[COOKIE_NAME])) {
            $order = session_order(field($_COOKIE,COOKIE_NAME));
            if (!$order) $message = $denied;
        }
        if ($order) $data = snapshot($order);
    } catch (\RuntimeException $error) {
        status_header(503);
        $message = label('Tracking is temporarily unavailable. Please try again later.','ট্র্যাকিং সাময়িকভাবে বন্ধ। পরে আবার চেষ্টা করুন।');
    }
    $template = locate_template('tracking.php');
    if (!$template) status_header(503);
    elseif ($method !== 'HEAD') require $template;
    exit;
}

add_action('parse_request', __NAMESPACE__.'\\handle', 0);
