<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

const VERSION = 5;
const VERSION_OPTION = 'stockifybd_courier_schema';

function tables(): array {
    global $wpdb;
    return [$wpdb->prefix.'sbd_mock_shipments', $wpdb->prefix.'sbd_mock_events'];
}

function install_schema(): void {
    global $wpdb;
    require_mock_mode();
    $previous = (string)get_option(VERSION_OPTION, 0);
    if (!in_array($previous, ['0', '1', '2', '3', '4', (string)VERSION], true) || defined('FQDBDIR')) {
        throw new \RuntimeException('Cannot install this schema on this version or database.');
    }
    [$shipments, $events] = tables();
    $receipts = $wpdb->prefix.'sbd_mock_carrier_receipts';
    $collation = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE $shipments (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint unsigned NOT NULL,
        parcel_seq smallint unsigned NOT NULL,
        invoice varchar(80) NOT NULL,
        profile varchar(12) NOT NULL,
        state varchar(16) NOT NULL,
        cod_amount decimal(26,8) NOT NULL,
        currency char(3) NOT NULL,
        consignment varchar(96) DEFAULT NULL,
        tracking_code varchar(96) DEFAULT NULL,
        raw_status varchar(40) DEFAULT NULL,
        actor_id bigint unsigned NOT NULL DEFAULT 0,
        booked_items longtext DEFAULT NULL,
        payload_hash char(64) NOT NULL DEFAULT '',
        scenario varchar(16) NOT NULL DEFAULT 'accepted',
        attempted_utc datetime DEFAULT NULL,
        outcome_code varchar(32) NOT NULL DEFAULT '',
        created_utc datetime NOT NULL,
        observed_utc datetime DEFAULT NULL,
        status_utc datetime DEFAULT NULL,
        terminal_since bigint unsigned DEFAULT NULL,
        poll_due bigint unsigned DEFAULT NULL,
        poll_failures smallint unsigned NOT NULL DEFAULT 0,
        poll_attempts int unsigned NOT NULL DEFAULT 0,
        poll_errors int unsigned NOT NULL DEFAULT 0,
        poll_problem varchar(24) NOT NULL DEFAULT '',
        poll_sample varchar(24) NOT NULL DEFAULT 'baseline',
        KEY due_shipments (state,poll_due,id),
        PRIMARY KEY  (id),
        UNIQUE KEY order_parcel (order_id,parcel_seq),
        UNIQUE KEY invoice (invoice)
    ) ENGINE=InnoDB $collation;");
    dbDelta("CREATE TABLE $events (
        shipment_id bigint unsigned NOT NULL,
        event_id varchar(80) NOT NULL,
        source varchar(12) NOT NULL,
        raw_status varchar(40) NOT NULL,
        event_utc datetime NOT NULL,
        hub varchar(20) DEFAULT NULL,
        next_hub varchar(20) DEFAULT NULL,
        received_utc datetime NOT NULL,
        PRIMARY KEY  (shipment_id,event_id)
    ) ENGINE=InnoDB $collation;");
    // Independent mock carrier ledger survives a worker exiting before the local receipt is saved.
    dbDelta("CREATE TABLE $receipts (
        invoice varchar(80) NOT NULL,
        evidence varchar(16) NOT NULL,
        consignment varchar(96) DEFAULT NULL,
        tracking_code varchar(96) DEFAULT NULL,
        calls int unsigned NOT NULL,
        PRIMARY KEY  (invoice)
    ) ENGINE=InnoDB $collation;");
    $access = $wpdb->prefix.'sbd_tracking_access';
    dbDelta("CREATE TABLE $access (
        order_id bigint unsigned NOT NULL,
        token_hash char(64) DEFAULT NULL,
        token_until bigint unsigned NOT NULL DEFAULT 0,
        session_hash char(64) DEFAULT NULL,
        session_until bigint unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (order_id),
        UNIQUE KEY token_hash (token_hash),
        UNIQUE KEY session_hash (session_hash)
    ) ENGINE=InnoDB $collation;");
    write_query($wpdb->query("SELECT order_id,token_hash,token_until,session_hash,session_until FROM $access LIMIT 0"));
    foreach ([$access=>['PRIMARY'=>['order_id'],'token_hash'=>['token_hash'],'session_hash'=>['session_hash']], $receipts=>['PRIMARY'=>['invoice']], $shipments=>['PRIMARY'=>['id'],'order_parcel'=>['order_id','parcel_seq'],'invoice'=>['invoice']],
              $events=>['PRIMARY'=>['shipment_id','event_id']]] as $table=>$required) {
        $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table));
        $keys = [];
        foreach ($wpdb->get_results("SHOW INDEX FROM $table") as $key) {
            if (!(int)$key->Non_unique) $keys[$key->Key_name][(int)$key->Seq_in_index - 1] = $key->Column_name;
        }
        foreach ($required as $name=>$columns) {
            if ($engine !== 'InnoDB' || ($keys[$name] ?? []) !== $columns) {
                throw new \RuntimeException('Courier tables require the expected engine and unique keys.');
            }
        }
    }
    // dbDelta can return after partial DDL. Publish the version only once all v1 fields are usable.
    write_query($wpdb->query("SELECT id,order_id,parcel_seq,invoice,profile,state,cod_amount,currency,consignment,tracking_code,raw_status,created_utc,observed_utc,actor_id,payload_hash,scenario,attempted_utc,outcome_code FROM $shipments LIMIT 0"));
    write_query($wpdb->query("SELECT shipment_id,event_id,source,raw_status,event_utc,received_utc FROM $events LIMIT 0"));
    write_query($wpdb->query("SELECT invoice,evidence,consignment,tracking_code,calls FROM $receipts LIMIT 0"));
    write_query($wpdb->query("SELECT status_utc,terminal_since,poll_due,poll_failures,poll_attempts,poll_errors,poll_problem,poll_sample FROM $shipments FORCE INDEX (due_shipments) LIMIT 0"));
    write_query($wpdb->query("SELECT hub,next_hub FROM $events LIMIT 0"));
    write_query($wpdb->query("SELECT booked_items FROM $shipments LIMIT 0"));
    Finance\install($collation);
    if ((int)$previous < 4) {
        write_query($wpdb->query("INSERT INTO $events (shipment_id,event_id,source,raw_status,event_utc,received_utc)
            SELECT id,'obs:0000000000000000','observation',raw_status,observed_utc,observed_utc FROM $shipments
            WHERE state='mock_booked' AND profile='status' AND observed_utc IS NOT NULL AND raw_status IS NOT NULL
            ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)"));
        // Seed the history watermark from actual saved carrier events on upgraded parcels.
        write_query($wpdb->query("UPDATE $shipments s SET status_utc=(SELECT MAX(e.event_utc) FROM $events e
            WHERE e.shipment_id=s.id AND e.source='mock') WHERE s.state='mock_booked' AND s.profile='history' AND s.status_utc IS NULL"));
        write_query($wpdb->query($wpdb->prepare("UPDATE $shipments SET poll_due=%d
            WHERE state='mock_booked' AND poll_due IS NULL AND terminal_since IS NULL", time())));
    }
    update_option(VERSION_OPTION, VERSION, false);
    require_schema();
}

function require_schema(): void {
    require_mock_mode();
    if ((string)get_option(VERSION_OPTION) !== (string)VERSION) {
        throw new \RuntimeException('Install the supported mock courier schema first.');
    }
}

function write_query($result): void {
    if ($result === false) throw new \RuntimeException('Mock shipment write failed.');
}
