<?php
namespace StockifyBD\Commerce\Claims;

use StockifyBD\Courier as Courier;
use StockifyBD\Courier\Finance as Finance;
defined('ABSPATH') || exit;

function hidden(string $name,string $value): void {
    printf('<input type="hidden" name="%s" value="%s">',esc_attr($name),esc_attr($value));
}
function options(array $values): void {
    foreach ($values as $value=>$label) printf('<option value="%s">%s</option>',esc_attr($value),esc_html($label));
}
function case_url(int $id=0): string {
    return add_query_arg(['page'=>'sbd-cases','case'=>$id],admin_url('admin.php'));
}
function timeline(array $record,bool $internal=false): void {
    echo '<ol>';
    foreach ($record['events'] as $event) {
        printf('<li>%s · %s',esc_html(wp_date('j M Y, H:i',strtotime($event['utc']),new \DateTimeZone('Asia/Dhaka')).' Dhaka'),esc_html(STATES[$event['state']]));
        if ($internal) {
            echo ' · '.esc_html($event['actor']?'User #'.$event['actor']:'Verified guest');
            if ($event['note']!=='') echo '<br>'.nl2br(esc_html($event['note']));
            if (isset($event['delivery'])) echo '<br>Verified delivery '.esc_html($event['delivery']);
            if (isset($event['refund_id'])) echo '<br>Woo refund #'.(int)$event['refund_id'];
        }
        echo '</li>';
    }
    echo '</ol>';
}
function customer(\WC_Order $o): void {
    $key=$o->get_customer_id()?'':field(wp_unslash($_GET),'key');
    if (!owned($o,$key) || (!is_wc_endpoint_url('view-order') && !is_order_received_page())) return;
    echo '<section id="service-cases"><h2>Returns and warranty</h2>';
    foreach (cases($o->get_id()) as $case) {
        $rec=details($case);
        printf('<h3>Case #%d · %s</h3>',(int)$case->ID,esc_html($rec['name']));
        timeline($rec);
    }
    if ($o->has_status(['on-hold','processing','completed','refunded']) && $o->get_items()) {
        echo '<details><summary>Request help with an item</summary><p>Report unopened returns and manufacturing defects within seven days of delivery. Wait for return instructions before sending the item.</p>';
        \StockifyBD\Commerce\Pages\page_links(['returns-and-refunds']);
        echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'">';
        hidden('action','sbd_request_case'); hidden('order',(string)$o->get_id()); hidden('key',$key); hidden('request_id',wp_generate_uuid4());
        wp_nonce_field('sbd_request_'.$o->get_id().'_'.hash('sha256',$key),'claim_nonce',false);
        echo '<p><label>Order item<br><select name="item" required>';
        foreach ($o->get_items() as $id=>$item) options([$id=>$item->get_name().' × '.$item->get_quantity()]);
        echo '</select></label></p><p><label>Quantity <input type="number" name="quantity" min="1" value="1" required></label></p>';
        echo '<p><label>Reason <select name="reason">'; options(REASONS); echo '</select></label></p>';
        echo '<p><label>What happened?<br><textarea name="description" required maxlength="700"></textarea></label></p><p><label>Optional product photo (JPEG or PNG, up to 2 MB)<br><input type="file" name="evidence" accept="image/jpeg,image/png"></label></p><p>Keep payment details, address labels and passwords out of your description and photo.</p><button class="button" type="submit">Send request</button></form></details>';
    }
    echo '</section>';
}
add_action('template_redirect',static function () {
    if (is_wc_endpoint_url('view-order') || is_order_received_page()) {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }
});
add_action('woocommerce_order_details_after_order_table',__NAMESPACE__.'\customer');

function guard(string $cap): void {
    nocache_headers();
    if (!current_user_can($cap)) wp_die('Access denied.','',['response'=>403]);
}
add_action('admin_menu',static function () {
    add_submenu_page('sbd-orders','Returns and warranty','Returns and warranty',CAP,'sbd-cases',__NAMESPACE__.'\desk');
    add_submenu_page('sbd-orders','Order finance','Order finance','sbd_orders_reconcile','sbd-order-finance',__NAMESPACE__.'\finance_screen');
},25);

function desk(): void {
    guard(CAP); echo '<div class="wrap"><h1>Returns and warranty</h1>';
    $id=absint($_GET['case'] ?? 0);
    if (!$id) {
        $page=max(1,absint($_GET['paged'] ?? 1));
        $query=new \WP_Query(['post_type'=>TYPE,'post_status'=>'private','posts_per_page'=>20,'paged'=>$page,'orderby'=>'ID','order'=>'DESC']);
        echo '<ul>';
        foreach ($query->posts as $case) printf('<li><a href="%s">Case #%d · Order #%d</a> · %s</li>',esc_url(case_url($case->ID)),(int)$case->ID,(int)$case->post_parent,esc_html(STATES[$case->post_excerpt]));
        echo '</ul>';
        if (!$query->posts) echo '<p>No cases on this page.</p>';
        if ($page>1) printf('<a href="%s">Previous page</a> ',esc_url(add_query_arg('paged',$page-1,case_url())));
        if ($page<$query->max_num_pages) printf('<a href="%s">Next page</a>',esc_url(add_query_arg('paged',$page+1,case_url())));
    } else {
        $case=get_post($id);
        if (!$case || $case->post_type!==TYPE || $case->post_status!=='private' || !order($case->post_parent)) wp_die('Case unavailable.','',['response'=>404]);
        $rec=details($case);
        printf('<h2>Case #%d · Order #%d</h2><p>%s × %d · %s</p><p>%s</p>',$id,(int)$case->post_parent,esc_html($rec['name']),(int)$rec['quantity'],esc_html(REASONS[$rec['reason']]),nl2br(esc_html($rec['description'])));
        if ($rec['photo']!=='') printf('<a href="%s">View private product photo</a>',esc_url(wp_nonce_url(add_query_arg(['action'=>'sbd_case_photo','case'=>$id],admin_url('admin-post.php')),'sbd_photo_'.$id)));
        timeline($rec,true);
        if (isset(NEXT[$case->post_excerpt])) {
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            hidden('action','sbd_update_case'); hidden('case',(string)$id);hidden('version',(string)count($rec['events']));
            wp_nonce_field('sbd_update_'.$id,'case_nonce',false);
            echo '<p><label>Next status <select name="state">';options(array_intersect_key(STATES,array_flip(NEXT[$case->post_excerpt])));echo '</select></label></p>';
            if ($case->post_excerpt==='inspection') {
                $instruction=match($rec['reason']){
                    'defect'=>'Verify the manufacturing defect. StockifyBD covers postage and provides a replacement after inspection.',
                    'unopened'=>'Verify unopened original packaging and included accessories. The customer covers return postage.',
                    'wrong','damage'=>'Verify the wrong or damaged delivery. StockifyBD covers return postage.',
                    default=>'Check the documented warranty or complaint evidence before approving.'
                };
                echo '<p>'.esc_html($instruction).'</p><label><input type="checkbox" name="verified" value="yes"> Inspection and policy verified for approval</label>';
                if (in_array($rec['reason'],['defect','unopened'],true)) echo '<p><label>Verified delivery date (Bangladesh) <input name="delivery" type="date"></label></p>';
            }
            if ($case->post_excerpt==='approved') echo '<p><label>Existing Woo refund ID, for a recorded refund <input type="number" min="1" name="refund_id"></label></p>';
            echo '<p><label>Private support note<br><textarea name="note" required maxlength="500"></textarea></label></p><button class="button button-primary">Save case update</button></form>';
        }
    }
    echo '</div>';
}
add_action('admin_post_sbd_update_case',static function () {
    guard(CAP);
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST') wp_die('POST required.','',['response'=>405]);
    $data=wp_unslash($_POST);$id=absint(field($data,'case'));
    check_admin_referer('sbd_update_'.$id,'case_nonce');
    $case=$id?get_post($id):null;
    if (!$case || $case->post_type!==TYPE || $case->post_status!=='private') wp_die('Case unavailable.','',['response'=>404]);
    try {
        lock_order($case->post_parent); clean_post_cache($id); $case=get_post($id); $o=$case?order($case->post_parent):null;
        if (!$o) throw new \DomainException('Order unavailable.');
        update_case($o,$case,$data);
    } catch (\Throwable $e) { reply_error($e); }
    wp_safe_redirect(case_url($id),303);exit;
});
add_action('admin_post_sbd_case_photo',static function () {
    guard(CAP);$id=absint($_GET['case'] ?? 0);check_admin_referer('sbd_photo_'.$id);
    $case=$id?get_post($id):null;
    if (!$case || $case->post_type!==TYPE || $case->post_status!=='private' || !order($case->post_parent) || !($photo=details($case)['photo'])) wp_die('Photo unavailable.','',['response'=>404]);
    header('Content-Type: image/jpeg'); header('Content-Disposition: inline; filename="product-photo.jpg"');
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex');
    echo base64_decode($photo,true);exit;
});

function finance_screen(): void {
    guard('sbd_orders_reconcile');
    echo '<div class="wrap"><h1>Order finance</h1><form method="get">';
    hidden('page','sbd-order-finance');
    echo '<label>Order ID <input name="order" type="number" min="1" required></label> <button class="button">Look up order</button></form>';
    $id=absint($_GET['order'] ?? 0);
    if (!$id) {
        echo '<h2>Recent orders</h2><ul>';
        foreach (wc_get_orders(['type'=>'shop_order','limit'=>20,'return'=>'ids','orderby'=>'date','order'=>'DESC']) as $recent) {
            printf('<li><a href="%s">Order #%d</a></li>',esc_url(add_query_arg(['page'=>'sbd-order-finance','order'=>$recent],admin_url('admin.php'))),$recent);
        }
        echo '</ul></div>';return;
    }
    $o=order($id); if (!$o) wp_die('Order unavailable.','',['response'=>404]);
    $review=null; $parcel=null;
    if ($o->get_meta('_sbd_courier_fixture')==='yes' && function_exists('StockifyBD\Courier\Finance\latest')) {
        try { Courier\require_schema(); $parcel=Courier\order_shipment($id); if ($parcel) $review=Finance\latest((int)$parcel->id); } catch (\RuntimeException $e) { /* Unverified ledger is unknown. */ }
    }
    printf('<h2>Order #%d</h2><p>%s · %s · %s</p>',$id,esc_html(wc_get_order_status_name($o->get_status())),esc_html(\StockifyBD\Commerce\Staff\stage($o)),esc_html($o->get_currency()));
    $money=static fn($amount)=>wp_strip_all_tags(wc_price($amount,['currency'=>$o->get_currency()]));
    $rows=['Ordered total'=>$money($o->get_total()),'Customer shipping charge'=>$money($o->get_shipping_total()+$o->get_shipping_tax()),
        'Woo discount before tax'=>$money($o->get_discount_total()),'Woo refunds recorded'=>$money($o->get_total_refunded()),
        'Mock courier booking'=>$parcel?Courier\state_label($parcel->state):'No verified record','Reviewed delivery outcome'=>$review?$review->outcome:'Awaiting evidence'];
    $cogs_enabled=class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil') &&
        \Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled('cost_of_goods_sold');
    $cost=$cogs_enabled && is_callable([$o,'get_cogs_total_value'])?$o->get_cogs_total_value():0;
    $rows['Native Woo recorded cost of goods']=$cost>0?$money($cost):'No verified cost snapshot';
    $rows['Booked COD']=$parcel && $parcel->state==='mock_booked' && $parcel->currency==='BDT'
        ? 'BDT '.Finance\money(Finance\amount($parcel->cod_amount)):'Awaiting evidence';
    foreach (['quoted_fees'=>'Quoted courier fees','collectible'=>'Reviewed amount due','collected'=>'Collected','fees'=>'Actual courier fees','settled'=>'Net payout / debit'] as $key=>$label) {
        $rows[$label]=$review && $review->$key!==null ? 'BDT '.Finance\money((int)$review->$key):'Awaiting evidence';
    }
    echo '<dl>';foreach ($rows as $label=>$value) printf('<dt><strong>%s</strong></dt><dd>%s</dd>',esc_html($label),esc_html(html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8')));echo '</dl>';
    if ($parcel) printf('<p><a href="%s">Open mock reconciliation and revision history</a></p>',esc_url(Finance\url(['parcel'=>$parcel->id])));
    echo '<p>Woo refunds are accounting records. Confirm actual COD reimbursement against separate payment evidence.</p></div>';
}
