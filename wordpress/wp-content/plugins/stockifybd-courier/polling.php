<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

const POLL_CLOCK = 'stockifybd_mock_tracking_tick';
const POLL_WAKE = 'stockifybd_mock_tracking_wake';
const POLL_GROUP = 'stockifybd-tracking-mock';
const ACCOUNT_COOLDOWN = 'stockifybd_mock_tracking_not_before';

function poll_lock(string $purpose): string {
    global $wpdb;
    return 'sbd:'.substr(hash('sha256',DB_NAME.'|'.$wpdb->prefix.'|'.$purpose),0,56);
}

function locked_poll_work(string $purpose, callable $operation): void {
    global $wpdb;
    $key = poll_lock($purpose);
    if ((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)', $key)) !== '1') return;
    try { $operation(); }
    finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $key)); }
}

function account_ready_at(): int {
    global $wpdb;
    // Read the durable throttle inside the worker lock, including changes made by other processes.
    $value = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name=%s", ACCOUNT_COOLDOWN));
    if ($wpdb->last_error) throw new \RuntimeException('Tracking throttle unavailable.');
    return (int)$value;
}

function pause_account_until(int $until): void {
    global $wpdb;
    write_query($wpdb->query($wpdb->prepare("INSERT INTO $wpdb->options (option_name,option_value,autoload)
        VALUES (%s,%d,'off') ON DUPLICATE KEY UPDATE option_value=GREATEST(CAST(option_value AS UNSIGNED),%d)", ACCOUNT_COOLDOWN,$until,$until)));
}

function ensure_poll_clock(): void {
    require_schema();
    if (!function_exists('as_schedule_recurring_action') || !did_action('action_scheduler_init')) throw new \RuntimeException('Mock tracking scheduler unavailable.');
    locked_poll_work('schedule', static function () {
        if (!as_has_scheduled_action(POLL_CLOCK, [], POLL_GROUP) &&
            !as_schedule_recurring_action(time()+300,300,POLL_CLOCK,[],POLL_GROUP,true)) throw new \RuntimeException('Could not schedule mock tracking.');
    });
}

// Customers can wake a due worker only after ownership verification. Never shorten a TTL or backoff.
function wake_poll(): void {
    require_schema();
    if (!function_exists('as_enqueue_async_action') || !did_action('action_scheduler_init') || account_ready_at()>time()) return;
    locked_poll_work('schedule', static function () {
        global $wpdb;
        [$table] = tables();
        if (!as_has_scheduled_action(POLL_WAKE,[],POLL_GROUP) &&
            $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE state='mock_booked' AND poll_due<=%d LIMIT 1",time()))) {
            as_enqueue_async_action(POLL_WAKE,[],POLL_GROUP,true);
        }
    });
}

function poll_one(int $id, int $now): bool {
    global $wpdb;
    [$table] = tables();
    require_schema();
    // A hard exit after starting a read leaves a cooldown. No booking path is reachable here.
    $claimed = $wpdb->query($wpdb->prepare("UPDATE $table SET poll_due=%d,poll_attempts=poll_attempts+1
        WHERE id=%d AND state='mock_booked' AND poll_due<=%d", $now+300,$id,$now));
    write_query($claimed);
    if (!$claimed) return true;
    write_query($wpdb->query('START TRANSACTION'));
    try {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d FOR UPDATE",$id));
        if (!$row) throw new \RuntimeException('Shipment disappeared during poll.');
        if ($row->invoice !== sprintf('MOCK-%d-%d-1',get_current_blog_id(),$row->order_id)) throw new MockTrackingFailure('invalid_snapshot');
        $provider = new MockCourierProvider($row->profile,'accepted',$row->poll_sample);
        if (!$provider->supports('history') && !$provider->supports('status')) throw new MockTrackingFailure('unsupported');
        apply_mock_snapshot($row,$provider->tracking($row->invoice),$now);
        write_query($wpdb->query('COMMIT'));
        return true;
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        if (!$error instanceof MockTrackingFailure) throw $error;
        $failures = min(16, 1+(int)$row->poll_failures);
        $delay = max($error->retry_after,min(6*HOUR_IN_SECONDS,300*(2**min(7,$failures-1)))) + wp_rand(0,30);
        $due = $now+$delay;
        if ($row->terminal_since !== null) {
            $end = (int)$row->terminal_since+DAY_IN_SECONDS;
            $due = ($now >= $end || $now+$error->retry_after > $end) ? null : min($end,$due);
        }
        if ($error->retry_after) pause_account_until($now+$error->retry_after);
        write_query($wpdb->update($table,['poll_due'=>$due,'poll_problem'=>$error->reason,'poll_failures'=>$failures,'poll_errors'=>(int)$row->poll_errors+1],['id'=>$id]));
        return !$error->retry_after;
    }
}

function poll_due_batch(): void {
    global $wpdb;
    require_schema();
    locked_poll_work('account', static function () use ($wpdb) {
        [$table] = tables();
        $now = time();
        if (account_ready_at()>$now) return;
        $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $table WHERE state='mock_booked' AND poll_due<=%d ORDER BY poll_due,id LIMIT 5",$now));
        if ($wpdb->last_error) throw new \RuntimeException('Due shipment read failed.');
        if (!$ids) return;
        pause_account_until($now+60);
        $deadline = microtime(true)+10;
        foreach ($ids as $id) {
            if (microtime(true)>=$deadline || !poll_one((int)$id,time())) break;
        }
    });
}

add_action(POLL_CLOCK,__NAMESPACE__.'\\poll_due_batch',10,0);
add_action(POLL_WAKE,__NAMESPACE__.'\\poll_due_batch',10,0);
add_action('action_scheduler_ensure_recurring_actions', static function () {
    try { require_schema(); } catch (\RuntimeException $error) { return; }
    ensure_poll_clock();
});

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd tracking poll', static function () {
        poll_due_batch();
        \WP_CLI::success('Checked due mock tracking work within the account budget.');
    });
    \WP_CLI::add_command('stockifybd tracking sample', static function ($args) {
        global $wpdb;
        require_schema();
        if (count($args)!==2 || !ctype_digit($args[0]) || !in_array($args[1],MockCourierProvider::SAMPLES,true)) {
            \WP_CLI::error('Supply a mock shipment ID and one of: '.implode(', ',MockCourierProvider::SAMPLES));
        }
        $row = read_shipment((int)$args[0]);
        if ($row->state!=='mock_booked') \WP_CLI::error('A booked mock parcel is required.');
        [$table] = tables();
        write_query($wpdb->update($table,['poll_sample'=>$args[1]],['id'=>$row->id]));
        \WP_CLI::success('Mock sample selected for the next eligible tracking read.');
    });
}
