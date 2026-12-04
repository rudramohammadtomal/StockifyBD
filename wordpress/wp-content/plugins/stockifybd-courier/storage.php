<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

const VERSION = 1;
const VERSION_OPTION = 'stockifybd_courier_schema';

function tables(): array {
    global $wpdb;
    return [$wpdb->prefix.'sbd_mock_shipments', $wpdb->prefix.'sbd_mock_events'];
}

function install_schema(): void {
    global $wpdb;
    require_mock_mode();
    if ((int)get_option(VERSION_OPTION, 0) > VERSION || defined('FQDBDIR')) {
        throw new \RuntimeException('Cannot install this schema on this version or database.');
    }
    [$shipments, $events] = tables();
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
        created_utc datetime NOT NULL,
        observed_utc datetime DEFAULT NULL,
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
        received_utc datetime NOT NULL,
        PRIMARY KEY  (shipment_id,event_id)
    ) ENGINE=InnoDB $collation;");
    foreach ([$shipments=>['PRIMARY'=>['id'],'order_parcel'=>['order_id','parcel_seq'],'invoice'=>['invoice']],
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
    update_option(VERSION_OPTION, VERSION, false);
}

function require_schema(): void {
    require_mock_mode();
    if ((int)get_option(VERSION_OPTION) !== VERSION) {
        throw new \RuntimeException('Install the supported mock courier schema first.');
    }
}

function write_query($result): void {
    if ($result === false) throw new \RuntimeException('Mock shipment write failed.');
}
