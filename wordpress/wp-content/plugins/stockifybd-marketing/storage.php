<?php
namespace StockifyBD\Marketing;
defined('ABSPATH') || exit;

const VERSION = 2;
const NOTICE = 3;
const MAX_TRIES = 4;
const RETENTION = 7 * DAY_IN_SECONDS;

function tables(): array {
    global $wpdb;
    return [$wpdb->prefix.'sbd_campaign_consent', $wpdb->prefix.'sbd_event_outbox'];
}

function mock_enabled(): bool {
    return defined('SBD_MARKETING_MOCK') && SBD_MARKETING_MOCK === true &&
        in_array(wp_get_environment_type(), ['local','staging'], true);
}

// Privacy operations also work before a v1 store runs the explicit v2 migration.
function privacy_storage(): bool {
    return in_array((int)get_option('sbd_marketing_schema'),[1,VERSION],true);
}

function ready(): bool {
    return mock_enabled() && (int)get_option('sbd_marketing_schema') === VERSION;
}

// Explicit installation in an operator-selected mock store, never during a shopper request.
function install(): void {
    global $wpdb;
    if (!mock_enabled() || (defined('DB_ENGINE') && DB_ENGINE === 'sqlite')) {
        throw new \RuntimeException('Enable the mock on an isolated MariaDB or MySQL store first.');
    }
    if ((int)get_option('sbd_marketing_schema') > VERSION) throw new \RuntimeException('Newer marketing schema present.');
    [$grants,$events] = tables();
    $charset = $wpdb->get_charset_collate();
    $sql = [
        "CREATE TABLE IF NOT EXISTS $grants (
            grant_id char(64) NOT NULL PRIMARY KEY, notice smallint unsigned NOT NULL,
            created_at bigint unsigned NOT NULL, expires bigint unsigned NOT NULL,
            first_touch varchar(140) NOT NULL DEFAULT '', last_touch varchar(140) NOT NULL DEFAULT '',
            KEY expires (expires)
        ) ENGINE=InnoDB $charset",
        "CREATE TABLE IF NOT EXISTS $events (
            event_id char(36) NOT NULL PRIMARY KEY, order_id bigint unsigned NULL,
            event_name varchar(40) NOT NULL, grant_id char(64) NOT NULL, payload text NOT NULL,
            occurred bigint unsigned NOT NULL, expires bigint unsigned NOT NULL,
            state varchar(16) NOT NULL DEFAULT 'pending', attempts smallint unsigned NOT NULL DEFAULT 0,
            available bigint unsigned NOT NULL, lease char(32) NOT NULL DEFAULT '',
            UNIQUE KEY occurrence (order_id,event_name), KEY due (state,available), KEY expires (expires),
            FOREIGN KEY (grant_id) REFERENCES $grants(grant_id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset"
    ];
    foreach ($sql as $statement) {
        if ($wpdb->query($statement) === false) throw new \RuntimeException('Marketing schema creation failed.');
    }
    // V1 only recorded order events. A nullable order_id preserves the existing unique
    // order/event key and permits many distinct pre-order occurrences.
    $column = $wpdb->get_row("SHOW COLUMNS FROM $events LIKE 'order_id'");
    if (!$column) throw new \RuntimeException('Missing order context column.');
    if ($column->Null === 'NO' && $wpdb->query("ALTER TABLE $events MODIFY order_id bigint unsigned NULL")===false) {
        throw new \RuntimeException('Event schema upgrade failed.');
    }
    $fk = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=%s AND REFERENCED_TABLE_NAME=%s AND DELETE_RULE='CASCADE'", $events,$grants));
    $index = $wpdb->get_col("SHOW INDEX FROM $events WHERE Key_name='occurrence' AND Non_unique=0",4);
    if ((int)$fk !== 1 || $index !== ['order_id','event_name'] ||
        $wpdb->query("SELECT grant_id,notice,created_at,expires,first_touch,last_touch FROM $grants LIMIT 0") === false ||
        $wpdb->query("SELECT event_id,order_id,event_name,grant_id,payload,occurred,expires,state,attempts,available,lease FROM $events LIMIT 0") === false) {
        throw new \RuntimeException('Marketing schema verification failed.');
    }
    update_option('sbd_marketing_schema',VERSION,false);
}

function grant_key(): string {
    $token = $_COOKIE['sbd_campaign_choice'] ?? '';
    return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D',$token) ? hash('sha256',$token) : '';
}

function clear_expired(): void {
    global $wpdb;
    if (!privacy_storage()) return;
    [$grants,$events] = tables();
    $now = time();
    foreach ([$events,$grants] as $table) $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires<=%d ORDER BY expires LIMIT 250",$now));
}

function remove_order($order): void {
    global $wpdb;
    if (!privacy_storage()) return;
    [, $events] = tables();
    $id = $order instanceof \WC_Order ? $order->get_id() : absint($order);
    if ($id && $wpdb->delete($events,['order_id'=>$id]) === false) throw new \RuntimeException('Retry marketing event erasure.');
}

// Capture only the successful classic COD checkout result. Receipt refreshes have no writer.
function record_placed(array $result,int $id): array {
    global $wpdb;
    $grant = grant_key();
    if (($result['result'] ?? '') !== 'success' || !$grant || !ready() || privacy_signal()) return $result;
    try {
        $order = wc_get_order($id);
        if (!$order instanceof \WC_Order || $order->get_type() !== 'shop_order' || $order->get_created_via() !== 'checkout' ||
            $order->get_payment_method() !== 'cod' || !$order->has_status(['on-hold','processing']) ||
            $order->get_currency() !== 'BDT' || $order->get_meta('_anonymized') === 'yes') return $result;
        $created = $order->get_date_created();
        $now = time();
        if (!$created || $created->getTimestamp() + RETENTION <= $now) return $result;
        [$grants,$events] = tables();
        // Copy the approved campaign snapshot inside the same write that checks consent and deduplicates the order.
        $written=$wpdb->query($wpdb->prepare("INSERT INTO $events
            (event_id,order_id,event_name,grant_id,payload,occurred,expires,available)
            SELECT %s,%d,'OrderPlaced',g.grant_id,JSON_OBJECT('currency','BDT','total',%s,
                'quantity',%d,'first_touch',g.first_touch,'last_touch',g.last_touch),%d,LEAST(g.expires,%d),%d
            FROM $grants g WHERE g.grant_id=%s AND g.expires>%d AND g.created_at<=%d AND g.notice=%d
            ON DUPLICATE KEY UPDATE event_id=$events.event_id",
            wp_generate_uuid4(),$id,$order->get_total(),$order->get_item_count(),$created->getTimestamp(),
            $created->getTimestamp()+RETENTION,$now,$grant,$now,$created->getTimestamp(),NOTICE));
        if ($written===false) update_option('sbd_marketing_last_write_error',gmdate('Y-m-d'),false);
    } catch (\Throwable $error) {
        // The optional local measurement must never interrupt the Woo payment-result response.
    }
    return $result;
}

function claim(): ?object {
    global $wpdb;
    if (!ready()) return null;
    [, $events] = tables();
    $now=time();
    $wpdb->query($wpdb->prepare("UPDATE $events SET state='failed',lease='' WHERE state='leased' AND available<=%d AND attempts>=%d LIMIT 50",$now,MAX_TRIES));
    $due="state IN ('pending','leased') AND available<=%d AND expires>%d AND attempts<%d";
    if (!meta_mock()) $due.=" AND event_name='OrderPlaced'";
    $id=$wpdb->get_var($wpdb->prepare("SELECT event_id FROM $events WHERE $due ORDER BY available,event_id LIMIT 1",$now,$now,MAX_TRIES));
    if (!$id) return null;
    $lease=bin2hex(random_bytes(16));
    $changed=$wpdb->query($wpdb->prepare("UPDATE $events SET lease=%s,state='leased',attempts=attempts+1,available=%d
        WHERE event_id=%s AND $due",$lease,$now+60,$id,$now,$now,MAX_TRIES));
    return $changed===1 ? $wpdb->get_row($wpdb->prepare("SELECT event_id,event_name,lease,attempts FROM $events WHERE event_id=%s AND lease=%s",$id,$lease)) : null;
}

function finish_mock(object $job,string $result): bool {
    global $wpdb;
    if (!ready() || !in_array($result,['success','temporary','permanent'],true)) return false;
    [, $events] = tables();
    $state=match ($result) {
        'success'=>'mock_done',
        'temporary'=>(int)$job->attempts<MAX_TRIES?'pending':'failed',
        'permanent'=>'failed'
    };
    $now=time();
    return $wpdb->query($wpdb->prepare("UPDATE $events SET state=%s,available=%d,lease='' WHERE event_id=%s AND
        lease=%s AND state='leased' AND available>%d AND expires>%d",$state,$now+60*(2**(max(1,(int)$job->attempts)-1)),
        $job->event_id,$job->lease,$now,$now))===1;
}
