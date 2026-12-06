<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

// These identifiers belong to the local mock contract. A merchant adapter needs its own mapping.
const MOCK_TERMINAL = ['delivered','partial_delivered','cancelled','returned'];
const MOCK_ACTIVE = ['refused','pending','in_review','hold','in_transit','delivered_approval_pending','partial_delivered_approval_pending','cancelled_approval_pending'];
const MOCK_HUBS = ['dhaka','chattogram'];
const MAX_SNAPSHOT_EVENTS = 100;
const MAX_PARCEL_EVENTS = 500;

class MockTrackingFailure extends \RuntimeException {
    public function __construct(public readonly string $reason, public readonly int $retry_after = 0) {
        parent::__construct($reason);
    }
}

function mock_status($value): string {
    if (!is_string($value) || !preg_match('/\A[a-z][a-z0-9_]{0,39}\z/', $value)) throw new MockTrackingFailure('invalid_snapshot');
    return $value;
}

function mock_timestamp($value): string {
    $utc = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new \DateTimeZone('UTC')) : false;
    if (!$utc || $utc->format('Y-m-d H:i:s') !== $value || $value < '1970-01-01 00:00:00') throw new MockTrackingFailure('invalid_snapshot');
    return $value;
}

function normalize_mock_snapshot(object $row, array $snapshot): array {
    if (($snapshot['source'] ?? null) !== 'mock' || ($snapshot['invoice'] ?? null) !== $row->invoice ||
        !is_array($snapshot['events'] ?? null) || !array_is_list($snapshot['events']) || count($snapshot['events']) > MAX_SNAPSHOT_EVENTS ||
        ($row->profile === 'status' && $snapshot['events'])) throw new MockTrackingFailure('invalid_snapshot');
    $events = [];
    foreach ($snapshot['events'] as $event) {
        if (!is_array($event)) throw new MockTrackingFailure('invalid_snapshot');
        $facts = ['source'=>'mock','raw_status'=>mock_status($event['status'] ?? null),'event_utc'=>mock_timestamp($event['utc'] ?? null)];
        foreach (['hub','next_hub'] as $field) {
            $hub = $event[$field] ?? null;
            if ($hub !== null && !in_array($hub, MOCK_HUBS, true)) throw new MockTrackingFailure('invalid_snapshot');
            $facts[$field] = $hub;
        }
        $id = $event['id'] ?? ('fp:'.hash('sha256', wp_json_encode($facts)));
        if (isset($event['id']) && (!is_string($id) || !preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $id))) throw new MockTrackingFailure('invalid_snapshot');
        if (isset($events[$id]) && $events[$id] !== $facts) throw new MockTrackingFailure('event_conflict');
        $events[$id] = $facts;
    }
    $at = isset($snapshot['status_utc']) ? mock_timestamp($snapshot['status_utc']) : null;
    if ($row->profile === 'history' && $at === null) throw new MockTrackingFailure('invalid_snapshot');
    return [mock_status($snapshot['status'] ?? null), $at, $events];
}

// Caller holds the shipment row lock. Compare immutable facts on replay, excluding receipt time.
function store_mock_events(int $id, array $incoming, string $received): void {
    global $wpdb;
    if (!$incoming) return;
    [, $table] = tables();
    $existing = $wpdb->get_results($wpdb->prepare("SELECT event_id,source,raw_status,event_utc,hub,next_hub FROM $table WHERE shipment_id=%d LIMIT %d", $id, MAX_PARCEL_EVENTS+1), ARRAY_A);
    if ($wpdb->last_error) throw new \RuntimeException('Mock event read failed.');
    $saved = [];
    foreach ($existing as $item) {
        $key = $item['event_id'];
        unset($item['event_id']);
        $saved[$key] = $item;
    }
    foreach ($incoming as $key=>$facts) {
        if (isset($saved[$key])) {
            if ($saved[$key] !== $facts) throw new MockTrackingFailure('event_conflict');
            continue;
        }
        if (count($saved) >= MAX_PARCEL_EVENTS) throw new MockTrackingFailure('history_limit');
        write_query($wpdb->insert($table, ['shipment_id'=>$id,'event_id'=>$key,'received_utc'=>$received] + $facts));
        $saved[$key] = $facts;
    }
}

function next_poll(object $row, string $status, int $now, ?int $terminal): ?int {
    if ($terminal !== null) {
        $end = $terminal + DAY_IN_SECONDS;
        return $now >= $end ? null : min($end, $now + 6*HOUR_IN_SECONDS);
    }
    $slow = $status === 'hold' || strtotime($row->created_utc.' UTC') < $now - 7*DAY_IN_SECONDS;
    $interval = $slow ? HOUR_IN_SECONDS : max(600,min(900,(int)apply_filters('stockifybd_mock_poll_seconds', 720)));
    return $now + $interval + wp_rand(0,30);
}

// Both initial receipts and later polls commit chronology and the current state together.
function apply_mock_snapshot(object $row, array $snapshot, int $now): void {
    global $wpdb;
    [$table] = tables();
    [$status,$at,$facts] = normalize_mock_snapshot($row,$snapshot);
    $received = gmdate('Y-m-d H:i:s', $now);
    $prior = (string)$row->raw_status;
    $terminal = $row->terminal_since === null ? null : (int)$row->terminal_since;
    if ($terminal === null && in_array($prior, MOCK_TERMINAL, true)) {
        $terminal = $row->observed_utc ? strtotime($row->observed_utc.' UTC') : $now;
    }
    $old_snapshot = $at !== null && $row->status_utc !== null && ($at < $row->status_utc || ($at === $row->status_utc && $status !== $prior));
    $protected = $terminal !== null && $status !== $prior;
    $accepted = !$old_snapshot && !$protected;
    if ($row->profile === 'status' && $accepted && $status !== $prior) {
        $facts[sprintf('obs:%016d',$row->poll_attempts)] = ['source'=>'observation','raw_status'=>$status,'event_utc'=>$received,'hub'=>null,'next_hub'=>null];
    }
    store_mock_events((int)$row->id, $facts, $received);
    if ($accepted && in_array($status, MOCK_TERMINAL,true)) $terminal ??= $now;
    $current = $accepted ? $status : $prior;
    $problem = in_array($current, array_merge(MOCK_ACTIVE,MOCK_TERMINAL), true) ? '' : 'unknown_status';
    if ($old_snapshot) $problem = 'older_snapshot';
    if ($protected) $problem = 'terminal_conflict';
    $values = ['poll_failures'=>0,'poll_problem'=>$problem,
        'poll_due'=>next_poll($row,$current,$now,$terminal),'terminal_since'=>$terminal];
    if ($accepted) {
        $values += ['raw_status'=>$status,'status_utc'=>$at ?? $received,'observed_utc'=>$received];
    }
    write_query($wpdb->update($table, $values, ['id'=>$row->id]));
}
