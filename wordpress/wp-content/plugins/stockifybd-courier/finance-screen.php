<?php
namespace StockifyBD\Courier\Finance;

use StockifyBD\Courier as C;

defined('ABSPATH') || exit;

function url(array $params=[]): string {
    return add_query_arg(['page'=>'sbd-cod-review']+$params,admin_url('admin.php'));
}

function guard(): void {
    if (!current_user_can(CAP)) wp_die('Finance permission required.','',['response'=>403]);
    nocache_headers();
    try { C\require_schema(); } catch (\RuntimeException $error) { wp_die(esc_html($error->getMessage()),'',['response'=>409]); }
}

add_action('admin_menu', static function () {
    if (!current_user_can(CAP)) return;
    $hook=add_submenu_page('sbd-orders','Mock COD reconciliation','Mock COD reconciliation',CAP,'sbd-cod-review',__NAMESPACE__.'\\screen');
    add_action('load-'.$hook,__NAMESPACE__.'\\guard');
},25);

add_action('admin_post_sbd_save_cod_review',static function () {
    guard();
    if ($_SERVER['REQUEST_METHOD']!=='POST') wp_die('POST required.','',['response'=>405]);
    $data=wp_unslash($_POST);
    foreach (['parcel','base','outcome','consignment','quoted_fees','collectible','collected','fees','settled','batch','line','when','statement','reason'] as $key) {
        if (!is_string($data[$key] ?? null)) wp_die('Invalid review field.','',['response'=>400]);
    }
    if (!ctype_digit($data['parcel']) || !ctype_digit($data['base']) || !is_array($data['items'] ?? null)) wp_die('Invalid review.','',['response'=>400]);
    $id=(int)$data['parcel'];
    check_admin_referer('sbd_cod_review_'.$id,'finance_nonce');
    try { save($id,(int)$data['base'],$data); }
    catch (\DomainException $e) { wp_die(esc_html($e->getMessage()),'',['response'=>$e->getCode()===409 ? 409 : 400]); }
    catch (\RuntimeException $e) { wp_die('Unable to save the review. Reload to check its latest revision.','',['response'=>409]); }
    wp_safe_redirect(url(['parcel'=>$id]));
    exit;
});

function order_link(\WC_Order $order): void {
    if (!current_user_can(CAP) || $order->get_meta('_sbd_courier_fixture')!=='yes') return;
    try { C\require_schema(); } catch (\RuntimeException $error) { return; }
    $parcel=C\order_shipment($order->get_id());
    if ($parcel && $parcel->state==='mock_booked') printf('<p><a href="%s">Review mock COD reconciliation</a></p>',esc_url(url(['parcel'=>$parcel->id])));
}
add_action('stockifybd_order_desk_detail',__NAMESPACE__.'\\order_link');
add_action('woocommerce_admin_order_data_after_order_details',__NAMESPACE__.'\\order_link');

function screen(): void {
    global $wpdb;
    guard();
    $id=absint($_GET['parcel'] ?? 0);
    echo '<div class="wrap"><h1>Mock COD reconciliation</h1>';
    if (!$id) {
        [$table]=C\tables();
        $reviews=review_table();
        $before=absint($_GET['before'] ?? 0) ?: PHP_INT_MAX;
        $rows=$wpdb->get_results($wpdb->prepare("SELECT s.id,s.order_id,s.consignment,s.raw_status,s.cod_amount,r.result
            FROM $table s LEFT JOIN $reviews r ON r.shipment_id=s.id AND r.revision=(SELECT MAX(v.revision) FROM $reviews v WHERE v.shipment_id=s.id)
            WHERE s.state='mock_booked' AND s.id<%d ORDER BY s.id DESC LIMIT 26",$before));
        echo '<table class="widefat striped"><thead><tr><th>Order and consignment</th><th>Courier status</th><th>Booked COD (BDT)</th><th>Finance</th></tr></thead><tbody>';
        foreach (array_slice($rows,0,25) as $row) {
            printf('<tr><td><a href="%s">#%d · %s</a></td><td>%s</td><td>%s</td><td>%s</td></tr>',esc_url(url(['parcel'=>$row->id])),
                $row->order_id,esc_html($row->consignment),esc_html($row->raw_status),esc_html($row->cod_amount),esc_html(str_replace('_',' ',$row->result ?? 'Awaiting evidence')));
        }
        echo '</tbody></table>';
        if (count($rows)>25) printf('<p><a href="%s">Older consignments</a></p>',esc_url(url(['before'=>$rows[24]->id])));
    } else {
        [$table]=C\tables();
        $p=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d AND state='mock_booked'",$id));
        if (!$p) { echo '<p>Unknown booked consignment.</p></div>'; return; }
        $record=latest($id);
        printf('<p><a href="%s">All consignments</a></p><h2>Order #%d · %s</h2><p>Courier status: %s. Booked COD: %s BDT.</p>',
            esc_url(url()),$p->order_id,esc_html($p->consignment),esc_html($p->raw_status),esc_html($p->cod_amount));
        if ($record) {
            $net=(int)$record->collected-(int)$record->fees;
            printf('<p><strong>%s</strong> · Collected %s · Fees %s · Net due %s · Confirmed settlement %s (BDT)</p>',
                esc_html(ucwords(str_replace('_',' ',$record->result))),esc_html(money($record->collected)),esc_html(money($record->fees)),esc_html(money($net)),
                $record->settled===null?'Awaiting evidence':esc_html(money($record->settled)));
            $outstanding=0;
            foreach (json_decode($record->items,true) as $item) $outstanding += $item['ordered']-$item['delivered']-$item['inspected'];
            if ($outstanding>0) printf('<p>Still awaiting physical return and inspection: %d unit(s).</p>',$outstanding);
            history($id);
        }
        if (in_array($p->raw_status,OUTCOMES,true)) form($p,$record);
        else echo '<p>Await a verified delivery, refusal or return before recording collection.</p>';
    }
    echo '</div>';
}

function field(string $name,string $label,string $value='',string $type='text',bool $required=true): void {
    printf('<p><label>%s<br><input type="%s" name="%s" value="%s" %s></label></p>',esc_html($label),esc_attr($type),esc_attr($name),esc_attr($value),$required?'required':'');
}

function form(object $parcel, ?object $record): void {
    $order=wc_get_order($parcel->order_id);
    if (!$order || $order->get_meta('_sbd_courier_fixture')!=='yes') return;
    $items=$record ? json_decode($record->items,true) : [];
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><h2>Review statement evidence</h2>';
    echo '<p>Amounts are BDT. Enter the carrier charges shown on the statement. A negative settlement records a debit. Leave settlement blank until the statement confirms it.</p>';
    printf('<input type="hidden" name="action" value="sbd_save_cod_review"><input type="hidden" name="parcel" value="%d"><input type="hidden" name="base" value="%d">',$parcel->id,$record->revision ?? 0);
    printf('<input type="hidden" name="outcome" value="%s">',esc_attr($parcel->raw_status));
    wp_nonce_field('sbd_cod_review_'.$parcel->id,'finance_nonce');
    field('consignment','Consignment from statement',$record->consignment ?? '');
    field('statement','Collection or adjustment statement reference',$record->statement_ref ?? '');
    $estimate=$parcel->raw_status === 'delivered' ? rtrim(rtrim($parcel->cod_amount,'0'),'.') : ($parcel->raw_status==='partial_delivered'?'':'0');
    field('collectible','COD due after reviewed delivery adjustment',$record ? money($record->collectible) : $estimate);
    field('collected','Actual COD collected',$record ? money($record->collected) : '');
    field('quoted_fees','Quoted courier charges, if documented',isset($record->quoted_fees)?money($record->quoted_fees):'','text',false);
    field('fees','Total confirmed courier charges',$record ? money($record->fees) : '');
    field('settled','Net settlement confirmed by payout evidence',isset($record->settled)?money($record->settled):'','text',false);
    field('batch','Payout batch reference',$record->batch_ref ?? '','text',false);
    field('line','Payout line reference within the batch',$record->line_ref ?? '','text',false);
    field('when','Settlement date and time (UTC)',isset($record->settlement_utc)?str_replace(' ','T',substr($record->settlement_utc,0,16)):'','datetime-local',false);
    echo '<h3>Item reconciliation</h3><p>Inspect returned units before recording them. Saving this review never changes inventory.</p>';
    if ($parcel->booked_items===null) echo '<p>Legacy booking: compare each item with the original dispatch record before saving.</p>';
    foreach (lines_for_review($parcel,$order) as $id=>$line) {
        $item=$order->get_item($id);
        printf('<fieldset><legend>%s · %d ordered</legend>',esc_html($item ? $item->get_name() : 'Order line #'.$id),$line['ordered']);
        field("items[$id][delivered]",'Units delivered to customer',(string)($items[$id]['delivered'] ?? ''),'number');
        field("items[$id][inspected]",'Units physically received and inspected',(string)($items[$id]['inspected'] ?? '0'),'number');
        echo '</fieldset>';
    }
    field('reason','Review or correction reason (exclude customer details)');
    submit_button($record?'Save audited revision':'Save reconciliation');
    echo '</form>';
}

function history(int $id): void {
    global $wpdb;
    $table=review_table();
    $before=absint($_GET['rev_before'] ?? 0) ?: PHP_INT_MAX;
    $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE shipment_id=%d AND revision<%d ORDER BY revision DESC LIMIT 21",$id,$before));
    echo '<details><summary>Statement and correction history</summary><ol>';
    foreach (array_slice($rows,0,20) as $v) {
        printf('<li>Revision %d · %s UTC · staff #%d · %s · %s<br>Booked %s, due %s, collected %s, fees %s, settled %s BDT. Statement %s. Payout %s %s %s<br>%s',
            $v->revision,esc_html($v->recorded_utc),$v->actor_id,esc_html($v->outcome),esc_html($v->result),esc_html(money($v->booked)),
            esc_html(money($v->collectible)),esc_html(money($v->collected)),esc_html(money($v->fees)),$v->settled===null?'pending':esc_html(money($v->settled)),
            esc_html($v->statement_ref),esc_html($v->batch_ref),esc_html($v->line_ref),esc_html($v->settlement_utc ?? ''),esc_html($v->reason));
        if ($v->quoted_fees!==null) printf('<br>Quoted charges: %s BDT.',esc_html(money($v->quoted_fees)));
        foreach (json_decode($v->items,true) as $line=>$units) printf('<br>Line #%d: %d ordered, %d delivered, %d inspected, %d outstanding.',
            $line,$units['ordered'],$units['delivered'],$units['inspected'],$units['ordered']-$units['delivered']-$units['inspected']);
        echo '</li>';
    }
    echo '</ol></details>';
    if (count($rows)>20) printf('<a href="%s">Older revisions</a>',esc_url(url(['parcel'=>$id,'rev_before'=>$rows[19]->revision])));
}
