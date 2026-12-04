<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

function staff_access(): bool {
    return current_user_can('sbd_orders_book') && current_user_can('sbd_orders_details') && current_user_can('sbd_orders_view');
}

function booking_url(array $args = []): string {
    return add_query_arg(['page'=>'sbd-courier'] + $args, admin_url('admin.php'));
}

function booking_ready(): bool {
    if (!staff_access()) return false;
    try { require_schema(); } catch (\RuntimeException $error) { return false; }
    return true;
}

function enforce_staff_access(): void {
    if (!staff_access()) wp_die('Booking permission required.', '', ['response'=>403]);
    nocache_headers();
    try { require_schema(); } catch (\RuntimeException $error) {
        wp_die(esc_html($error->getMessage()), '', ['response'=>409]);
    }
}

add_action('admin_menu', static function () {
    if (!staff_access()) return;
    $page = add_submenu_page('sbd-orders', 'Mock courier bookings', 'Mock courier bookings', 'sbd_orders_book', 'sbd-courier', __NAMESPACE__.'\\booking_screen');
    add_action('load-'.$page, static function () {
        enforce_staff_access();
        // Validate selections before wp-admin sends the page header and commits an HTTP 200.
        if (isset($_GET['order'])) selected_orders([$_GET['order']]);
        elseif (isset($_POST['orders'])) selected_orders($_POST['orders']);
    });
}, 25);

function detail_link(\WC_Order $order): void {
    if (booking_ready() && $order->get_meta('_sbd_courier_fixture') === 'yes') {
        printf('<p><a class="button" href="%s">Review mock courier booking</a></p>', esc_url(booking_url(['order'=>$order->get_id()])));
    }
}
add_action('stockifybd_order_desk_detail', __NAMESPACE__.'\\detail_link');
add_action('woocommerce_admin_order_data_after_order_details', __NAMESPACE__.'\\detail_link');
add_action('stockifybd_order_desk_bulk', static function () {
    if (booking_ready()) printf('<p><button type="submit" class="button" formnovalidate formaction="%s">Preview selected mock bookings</button></p>',esc_url(booking_url()));
});

function selected_orders($raw): array {
    if (!is_array($raw) || count($raw) > 25) wp_die('Select up to 25 orders.', '', ['response'=>400]);
    $ids = [];
    foreach ($raw as $value) {
        if (!is_scalar($value) || !ctype_digit((string)$value) || (int)$value < 1 || (string)(int)$value !== (string)$value) {
            wp_die('Invalid order selection.', '', ['response'=>400]);
        }
        $ids[(int)$value] = (int)$value;
    }
    return array_values($ids);
}

function order_shipment(int $id): ?object {
    global $wpdb;
    [$table] = tables();
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE order_id=%d AND parcel_seq=1", $id));
}

function state_label(string $state): string {
    return ['queued'=>'Queued', 'sending'=>'Dispatch started — check receipt', 'mock_booked'=>'Booked in mock',
        'failed'=>'Failed — mock carrier declined', 'ambiguous'=>'Unclear — review required',
        'skipped'=>'Skipped — order details changed'][$state] ?? 'Review required';
}

function signed_preview(int $id, string $hash): string {
    return 'sbd_approve_booking_'.$id.'_'.$hash;
}

function booking_screen(): void {
    enforce_staff_access();
    echo '<div class="wrap"><h1>Mock courier bookings</h1>';
    tracking_health();
    $batch = is_string($_GET['batch'] ?? null) ? sanitize_key(wp_unslash($_GET['batch'])) : '';
    if ($batch) {
        $items = wp_is_uuid($batch,4) ? get_transient('sbd_book_'.get_current_user_id().'_'.$batch) : false;
        echo '<h2>Booking results</h2>';
        if ($items) {
            echo '<table class="widefat striped"><thead><tr><th>Order</th><th>Result</th><th>Merchant invoice</th><th>Mock tracking code</th></tr></thead><tbody>';
            foreach ($items as $id=>$message) {
                $row = order_shipment((int)$id);
                printf('<tr><td><a href="%s">#%d</a></td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_url(booking_url(['order'=>$id])), $id,
                    esc_html($message ?: ($row ? state_label($row->state) : 'Review required')), esc_html($row->invoice ?? '—'), esc_html($row->tracking_code ?? '—'));
            }
            echo '</tbody></table><p><a class="button" href="'.esc_url(booking_url(['batch'=>$batch])).'">Refresh results</a></p>';
        } else echo '<p>This results link expired. Reopen the order to check its saved booking.</p>';
    } else {
        $ids = isset($_GET['order']) ? selected_orders([$_GET['order']]) : selected_orders($_POST['orders'] ?? []);
        if ($ids) render_preview($ids);
        else echo '<p>Select up to 25 orders in the Order desk, then choose <strong>Preview selected mock bookings</strong>.</p>';
    }
    echo '<p><a href="'.esc_url(admin_url('admin.php?page=sbd-orders')).'">Back to Order desk</a></p></div>';
}

function render_preview(array $ids): void {
    echo '<h2>Review delivery and COD</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    echo '<input type="hidden" name="action" value="sbd_submit_mock_bookings">';
    wp_nonce_field('sbd_submit_mock_bookings','booking_nonce');
    echo '<table class="widefat striped"><thead><tr><th>Order</th><th>Delivery details</th><th>COD</th><th>Booking</th></tr></thead><tbody>';
    $pending = false;
    $review = [];
    foreach ($ids as $id) {
        $row = order_shipment($id);
        $hash = '';
        printf('<tr><td>#%d<input type="hidden" name="orders[]" value="%d"></td>', $id, $id);
        try {
            $order = eligible_fixture($id);
            $address = destination($order);
            $hash = payload_hash($order);
            printf('<td>%s<br>%s<br>%s</td><td>%s</td>',esc_html($address['recipient']),esc_html($address['phone']),
                esc_html(implode(', ',array_filter([$address['street'],$address['landmark'],$address['area'],$address['district']]))),wp_kses_post($order->get_formatted_order_total()));

        } catch (\RuntimeException $error) {
            echo '<td>'.esc_html($error->getMessage()).'</td><td>—</td>';
        }
        echo '<td>'.esc_html($row ? state_label($row->state).' · '.$row->invoice : ($hash !== '' ? 'Ready to queue' : 'Skipped'));
        if ($hash !== '' && (!$row || $row->state === 'queued')) {
            printf('<input type="hidden" name="approval[%d]" value="%s">', $id, esc_attr(wp_create_nonce(signed_preview($id,$hash))));
            $pending = true;
        }
        echo '</td></tr>';
        if ($row && in_array($row->state,['sending','ambiguous'],true)) $review[$id]=$row;

    }
    echo '</tbody></table>';
    if ($pending) submit_button('Confirm mock bookings');
    echo '</form>';
    foreach ($review as $id=>$row) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sbd_check_mock_booking">';
        printf('<input type="hidden" name="order" value="%d">', $id);
        wp_nonce_field('sbd_check_mock_'.$id,'booking_nonce');
        submit_button('Check mock receipt for #'.$id,'secondary');
        echo '</form>';
    }
}

function tracking_health(): void {
    global $wpdb;
    [$table] = tables();
    $stats = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS total, SUM(poll_due<=%d) AS due,
        SUM(observed_utc IS NULL OR observed_utc<%s) AS stale, SUM(poll_failures>0) AS retrying, SUM(poll_problem IN ('unknown_status','terminal_conflict','event_conflict','invalid_snapshot','history_limit')) AS review,
        SUM(poll_attempts) AS attempts,SUM(poll_errors) AS failures,MAX(observed_utc) AS last_ok
        FROM $table WHERE state='mock_booked'",time(),gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS)));
    if (!$stats || $wpdb->last_error) return;
    $next = as_next_scheduled_action(POLL_CLOCK,[],POLL_GROUP);
    echo '<details><summary>Mock tracking health</summary>';
    printf('<p>%d booked · %d due · %d stale · %d retrying · %d need review · %d failed reads / %d attempts</p>',
        $stats->total,$stats->due,$stats->stale,$stats->retrying,$stats->review,$stats->failures,$stats->attempts);
    printf('<p>Last verified (UTC) %s · Next sweep (UTC) %s · Refresh queued %s</p>',esc_html($stats->last_ok ?? '—'),
        esc_html(is_int($next)?gmdate('Y-m-d H:i:s',$next):'—'),as_has_scheduled_action(POLL_WAKE,[],POLL_GROUP)?'yes':'no');
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sbd_wake_mock_tracking">';
    wp_nonce_field('sbd_wake_mock_tracking');
    submit_button('Refresh due mock tracking','secondary');
    echo '</form></details>';
}

add_action('admin_post_sbd_wake_mock_tracking', static function () {
    enforce_staff_access();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') wp_die('Use the tracking form.', '', ['response'=>405]);
    check_admin_referer('sbd_wake_mock_tracking');
    wake_poll();
    wp_safe_redirect(booking_url(),303);
    exit;
});

function show_batch(array $items): void {
    $batch = wp_generate_uuid4();
    set_transient('sbd_book_'.get_current_user_id().'_'.$batch,$items,DAY_IN_SECONDS);
    wp_safe_redirect(booking_url(['batch'=>$batch]),303);
    exit;
}

add_action('admin_post_sbd_submit_mock_bookings', static function () {
    enforce_staff_access();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') wp_die('Use the preview form.', '', ['response'=>405]);
    check_admin_referer('sbd_submit_mock_bookings','booking_nonce');
    $items = [];
    foreach (selected_orders($_POST['orders'] ?? []) as $id) {
        try {
            $existing = order_shipment($id);
            if ($existing && $existing->state !== 'queued') { $items[$id]=''; continue; }
            $order = eligible_fixture($id);
            $hash = payload_hash($order);
            $proof = $_POST['approval'][$id] ?? null;
            if (!is_string($proof) || !wp_verify_nonce(wp_unslash($proof),signed_preview($id,$hash))) {
                throw new \RuntimeException('Preview the current delivery details and COD again.');
            }
        } catch (\RuntimeException $error) {
            $items[$id]='Skipped — '.$error->getMessage();
            continue;
        }
        try {
            queue_mock($id, $existing->profile ?? 'status', $hash, get_current_user_id());
            $items[$id]='';
        } catch (\RuntimeException | \InvalidArgumentException $error) {
            $items[$id]='Failed to queue — '.$error->getMessage();
        }
    }
    show_batch($items);
});

add_action('admin_post_sbd_check_mock_booking', static function () {
    enforce_staff_access();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') wp_die('Use the receipt form.', '', ['response'=>405]);
    [$id] = selected_orders([$_POST['order'] ?? '']);
    check_admin_referer('sbd_check_mock_'.$id,'booking_nonce');
    $row = order_shipment($id);
    if (!$row) wp_die('Unknown mock shipment.', '', ['response'=>404]);
    reconcile_mock((int)$row->id);
    show_batch([$id=>'']);
});
