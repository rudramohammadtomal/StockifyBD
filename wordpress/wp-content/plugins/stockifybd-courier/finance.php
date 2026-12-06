<?php
namespace StockifyBD\Courier\Finance;

use StockifyBD\Courier as C;

defined('ABSPATH') || exit;

const CAP = 'sbd_orders_reconcile';
const OUTCOMES = ['delivered', 'refused', 'returned', 'partial_delivered'];

function review_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'sbd_mock_cod_reviews';
}

function refs_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'sbd_mock_payout_refs';
}

function install(string $collation): void {
    global $wpdb;
    $reviews = review_table();
    $refs = refs_table();
    dbDelta("CREATE TABLE $reviews (
        shipment_id bigint unsigned NOT NULL,
        revision int unsigned NOT NULL,
        consignment varchar(96) NOT NULL,
        outcome varchar(24) NOT NULL,
        currency char(3) NOT NULL,
        booked bigint NOT NULL,
        collectible bigint NOT NULL,
        collected bigint NOT NULL,
        fees bigint NOT NULL,
        quoted_fees bigint DEFAULT NULL,
        settled bigint DEFAULT NULL,
        batch_ref varchar(64) NOT NULL,
        line_ref varchar(64) NOT NULL,
        settlement_utc datetime DEFAULT NULL,
        statement_ref varchar(64) NOT NULL,
        items longtext NOT NULL,
        reason varchar(240) NOT NULL,
        actor_id bigint unsigned NOT NULL,
        recorded_utc datetime NOT NULL,
        fingerprint char(64) NOT NULL,
        result varchar(32) NOT NULL,
        PRIMARY KEY  (shipment_id,revision)
    ) ENGINE=InnoDB $collation;");
    dbDelta("CREATE TABLE $refs (
        batch_ref varchar(64) NOT NULL,
        line_ref varchar(64) NOT NULL,
        shipment_id bigint unsigned NOT NULL,
        PRIMARY KEY  (batch_ref,line_ref)
    ) ENGINE=InnoDB $collation;");
    foreach ([$reviews=>['shipment_id,revision','consignment,outcome,currency,booked,collectible,collected,fees,quoted_fees,settled,batch_ref,line_ref,settlement_utc,statement_ref,items,reason,actor_id,recorded_utc,fingerprint,result'],
              $refs=>['batch_ref,line_ref','shipment_id']] as $table=>[$key,$fields]) {
        C\write_query($wpdb->query("SELECT $key,$fields FROM $table LIMIT 0"));
        $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$table));
        $actual = $wpdb->get_col("SHOW INDEX FROM $table WHERE Key_name='PRIMARY'",4);
        if ($engine !== 'InnoDB' || implode(',',$actual) !== $key) throw new \RuntimeException('Finance schema verification failed.');
    }
}

function amount(string $value, bool $signed = false): int {
    // Signed integer paisa; accept Woo's trailing zero precision without rounding.
    if (!preg_match('/\A(-?)(\d{1,15})(?:\.(\d{1,2})0{0,6})?\z/D',$value,$m) || ($m[1] && !$signed)) {
        throw new \DomainException('Enter a BDT amount with at most two significant decimal places.');
    }
    $minor = (int)$m[2] * 100 + (int)str_pad($m[3] ?? '',2,'0');
    return $m[1] === '-' ? -$minor : $minor;
}

function money(int $minor): string {
    return ($minor < 0 ? '-' : '') . intdiv(abs($minor),100) . '.' . str_pad((string)(abs($minor)%100),2,'0',STR_PAD_LEFT);
}

function latest(int $id): ?object {
    global $wpdb;
    $table = review_table();
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE shipment_id=%d ORDER BY revision DESC LIMIT 1",$id));
    if ($wpdb->last_error) throw new \RuntimeException('Could not read reconciliation.');
    return $row;
}

function ref_code(string $value): string {
    $value = strtoupper($value);
    if (!preg_match('/\A[A-Z0-9][A-Z0-9._\/-]{0,63}\z/D',$value)) throw new \DomainException('Enter a short statement or payout reference.');
    return $value;
}

function item_counts(array $lines, string $outcome, array $entries): array {
    if (!$lines || count($lines)!==count($entries)) throw new \DomainException('Review every order line.');
    $items = [];
    $sent = $kept = 0;
    foreach ($lines as $id=>$item) {
        $pair = $entries[$id] ?? [];
        foreach (['delivered','inspected'] as $field) {
            if (!is_array($pair) || !is_string($pair[$field] ?? null) || !preg_match('/\A\d{1,8}\z/D',$pair[$field])) {
                throw new \DomainException('Enter the delivered and physically inspected units for every line.');
            }
        }
        $qty = $item['ordered'];
        $delivered = (int)$pair['delivered'];
        $inspected = (int)$pair['inspected'];
        if ($qty < 1 || $delivered+$inspected>$qty) throw new \DomainException('Line quantities exceed the order.');
        $items[$id] = $item + ['delivered'=>$delivered,'inspected'=>$inspected];
        $sent += $qty;
        $kept += $delivered;
    }
    if (($outcome==='delivered' && $kept!==$sent) || (in_array($outcome,['refused','returned'],true) && $kept!==0)
        || ($outcome==='partial_delivered' && ($kept===0 || $kept===$sent))) throw new \DomainException('Delivered quantities do not match the courier outcome.');
    return $items;
}

function lines_for_review(object $parcel, \WC_Order $order): array {
    if ($parcel->booked_items !== null) return json_decode($parcel->booked_items,true,512,JSON_THROW_ON_ERROR);
    // Older bookings have no saved manifest. Staff must compare the lines with their statement.
    $prior = latest((int)$parcel->id);
    if (!$prior) return C\booked_lines($order);
    $lines=json_decode($prior->items,true,512,JSON_THROW_ON_ERROR);
    foreach ($lines as &$line) unset($line['delivered'],$line['inspected']);
    return $lines;
}

function evidence(object $parcel, array $form): array {
    $order = wc_get_order($parcel->order_id);
    if (!$order instanceof \WC_Order || $order->get_meta('_sbd_courier_fixture')!=='yes' || $order->get_payment_method()!=='cod' ||
        $order->get_currency()!=='BDT' || $parcel->currency!=='BDT' || $parcel->state!=='mock_booked' ||
        !in_array($parcel->raw_status,OUTCOMES,true) || !$parcel->consignment || $form['consignment']!==$parcel->consignment) {
        throw new \DomainException('Check the booked consignment, currency and courier outcome.');
    }
    if ($form['outcome'] !== $parcel->raw_status) throw new \DomainException('Courier outcome changed. Reload the statement review.',409);
    $booked = amount($parcel->cod_amount);
    $expected = amount($form['collectible']);
    if (($parcel->raw_status==='delivered' && $expected!==$booked) || (in_array($parcel->raw_status,['refused','returned'],true) && $expected!==0)
        || $expected>$booked) throw new \DomainException('The amount due must match the reviewed delivery outcome.');
    $items = item_counts(lines_for_review($parcel,$order),$parcel->raw_status,$form['items']);
    $collected = amount($form['collected']);
    $fees = amount($form['fees']);
    $quote = $form['quoted_fees']==='' ? null : amount($form['quoted_fees']);
    $settled = $form['settled']==='' ? null : amount($form['settled'],true);
    $date = null;
    $batch = $line = '';
    if ($settled !== null) {
        $batch = ref_code($form['batch']);
        $line = ref_code($form['line']);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$form['when'],new \DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d\TH:i')!==$form['when'] || $date->getTimestamp()>time()) throw new \DomainException('Enter the statement settlement time in UTC.');
    } elseif ($form['batch']!=='' || $form['line']!=='' || $form['when']!=='') {
        throw new \DomainException('A settlement amount is required with payout evidence.');
    }
    $reason = sanitize_text_field($form['reason']);
    if ($reason==='' || mb_strlen($reason)>240) throw new \DomainException('Enter a brief review or correction reason.');
    $result = $expected!==$collected ? 'collection_mismatch' : 'awaiting_payout';
    if ($result==='awaiting_payout' && $quote!==null && $quote!==$fees) $result='fee_mismatch';
    if ($result==='awaiting_payout' && $settled!==null) $result = $settled === $collected-$fees ? 'matched' : 'payout_mismatch';
    return ['consignment'=>$parcel->consignment,'outcome'=>$parcel->raw_status,'currency'=>'BDT','booked'=>$booked,
        'collectible'=>$expected,'collected'=>$collected,'fees'=>$fees,'quoted_fees'=>$quote,'settled'=>$settled,'batch_ref'=>$batch,'line_ref'=>$line,
        'settlement_utc'=>$date ? $date->format('Y-m-d H:i:s') : null,'statement_ref'=>ref_code($form['statement']),
        'items'=>wp_json_encode($items),'reason'=>$reason,'result'=>$result];
}

function save(int $id, int $base, array $form): int {
    global $wpdb;
    if (!current_user_can(CAP)) throw new \DomainException('Finance permission required.',403);
    C\require_schema();
    [$parcels] = C\tables();
    $refs = refs_table();
    C\write_query($wpdb->query('START TRANSACTION'));
    try {
        $parcel=$wpdb->get_row($wpdb->prepare("SELECT * FROM $parcels WHERE id=%d FOR UPDATE",$id));
        if (!$parcel) throw new \DomainException('Unknown consignment.');
        $values=evidence($parcel,$form);
        $prior=latest($id);
        $version=(int)($prior->revision ?? 0);
        $hash=hash('sha256',wp_json_encode($values));
        if ($prior && hash_equals($prior->fingerprint,$hash) && ($base===$version || $base===$version-1)) {
            C\write_query($wpdb->query('COMMIT'));
            return $version;
        }
        if ($base!==$version) throw new \DomainException('A newer review exists. Reload before correcting it.',409);
        if ($values['settled']!==null) {
            C\write_query($wpdb->query($wpdb->prepare("INSERT INTO $refs (batch_ref,line_ref,shipment_id) VALUES (%s,%s,%d)
                ON DUPLICATE KEY UPDATE shipment_id=shipment_id",$values['batch_ref'],$values['line_ref'],$id)));
            $owner=$wpdb->get_var($wpdb->prepare("SELECT shipment_id FROM $refs WHERE batch_ref=%s AND line_ref=%s FOR UPDATE",$values['batch_ref'],$values['line_ref']));
            if ((int)$owner!==$id) throw new \DomainException('This payout line already belongs to another consignment.',409);
        }
        C\write_query($wpdb->insert(review_table(),$values+['shipment_id'=>$id,'revision'=>$version+1,'actor_id'=>get_current_user_id(),
            'recorded_utc'=>gmdate('Y-m-d H:i:s'),'fingerprint'=>$hash]));
        C\write_query($wpdb->query('COMMIT'));
        return $version+1;
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        throw $error;
    }
}
