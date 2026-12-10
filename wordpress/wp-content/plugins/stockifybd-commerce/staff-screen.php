<?php
namespace StockifyBD\Commerce\Staff;

defined('ABSPATH') || exit;

add_action('admin_menu', static function () {
    add_menu_page('Stockify Manager','Stockify Manager','sbd_orders_view','sbd-orders',__NAMESPACE__ . '\\screen','dashicons-clipboard',55);
    add_submenu_page('sbd-orders','Order desk','Order desk','sbd_orders_view','sbd-orders');
});
// Reject restricted subpages before WordPress sends the admin header.
add_action('load-toplevel_page_sbd-orders', static function () {
    if (isset($_GET['new']) && !current_user_can('sbd_orders_manual')) {
        wp_die('Your role cannot create manual orders.', 'Order desk', ['response'=>403]);
    }
});
function field(array $data,string $key): string {
    return isset($data[$key]) && is_string($data[$key]) ? sanitize_text_field(wp_unslash($data[$key])) : '';
}
function desk_url(array $args=[]): string {
    return add_query_arg(['page'=>'sbd-orders']+$args,admin_url('admin.php'));
}
function form_start(string $action,int $id=0): void {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="sbd_staff_order">';
    printf('<input type="hidden" name="operation" value="%s"><input type="hidden" name="order" value="%d">',esc_attr($action),$id);
    wp_nonce_field('sbd_staff_' . $action . '_' . $id,'staff_nonce');
}
add_action('admin_post_sbd_staff_order', static function () {
    $op = field($_POST,'operation');
    $id = absint(field($_POST,'order'));
    try {
        permit('view');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($op,['manual','confirm','pack','note','bulk'],true)) throw new \DomainException('Invalid action.',400);
        check_admin_referer('sbd_staff_' . $op . '_' . $id,'staff_nonce');
        if ($op === 'manual') {
            $data = [];
            foreach (['intent','channel','recipient','phone','district','area','address'] as $k) $data[$k]=field($_POST,$k);
            $data['items'] = [];
            foreach (array_slice((array)($_POST['ref'] ?? []),0,100,true) as $i=>$ref) {
                $qty = $_POST['qty'][$i] ?? '';
                if (is_string($ref) && is_string($qty)) $data['items'][]=[sanitize_text_field(wp_unslash($ref)),trim($qty)];
            }
            $id = manual_order($data);
        } elseif ($op === 'bulk') {
            $step=field($_POST,'step');
            if (!in_array($step,['confirm','pack'],true)) throw new \DomainException('Unknown step.');
            permit($step);
            $messages=[];
            foreach (array_unique(array_map('absint',array_slice((array)($_POST['orders'] ?? []),0,25))) as $selected) {
                try { transition($selected,$step,isset($_POST['sourced'])); $messages[]='#'.$selected.' updated.'; }
                catch (\Exception $e) { $messages[]='#'.$selected.' — '.$e->getMessage(); }
            }
            set_transient('sbd_ops_results_' . get_current_user_id(),$messages,120);
        } else {
            transition($id,$op,isset($_POST['sourced']),field($_POST,'note'));
        }
        wp_safe_redirect(desk_url($id ? ['order'=>$id] : []));
        exit;
    } catch (\Exception $e) {
        wp_die(esc_html($e->getMessage()),'Order desk',['response'=>in_array($e->getCode(),[400,403,404,409],true)?$e->getCode():400,'back_link'=>true]);
    }
});
function options(array $choices,string $active=''): void {
    foreach ($choices as $v=>$label) printf('<option value="%s" %s>%s</option>',esc_attr($v),selected($v,$active,false),esc_html($label));
}
function manual_screen(): void {
    permit('manual');
    echo '<h2>New manual COD order</h2>';
    form_start('manual');
    printf('<input type="hidden" name="intent" value="%s">',esc_attr(wp_generate_uuid4()));
    echo '<div class="sbd-card"><h3>Order details</h3><label>Channel<select name="channel"><option value="phone">Phone</option><option value="facebook">Facebook</option></select></label>';
    echo '<div id="sbd-lines"><p class="sbd-line"><label>Product SKU or local ID<input required name="ref[]"></label><label>Quantity<input required type="number" min="1" name="qty[]" value="1"></label></p></div>
    <button type="button" class="button" id="sbd-add">Add another item</button></div>
    <script>document.querySelector("#sbd-add").onclick=()=>{const line=document.querySelector(".sbd-line").cloneNode(true);line.querySelector("input").value="";line.querySelector("input[type=number]").value="1";document.querySelector("#sbd-lines").append(line);line.querySelector("input").focus();};</script>';
    echo '<div class="sbd-card"><h3>Delivery address</h3><div class="sbd-grid">';
    foreach (['recipient'=>'Recipient name','phone'=>'Mobile number','area'=>'Area, thana or upazila','address'=>'Full address'] as $k=>$v) {
        printf('<label>%s<input required name="%s"></label>',esc_html($v),esc_attr($k));
    }
    echo '<label>District<select required name="district">';
    options([''=>'Choose a district']+WC()->countries->get_states('BD'));
    echo '</select></label></div></div>';
    submit_button('Create COD order');
    echo '</form>';
}
function detail_screen(int $id): void {
    $order=load_order($id);
    $step=stage($order);
    echo '<h2>Order #'.esc_html($order->get_order_number()).'</h2><div class="sbd-card"><div class="sbd-heading"><h3>'.esc_html(ucfirst($step)).'</h3><span>'.esc_html(wc_get_order_status_name($order->get_status())).' · Cash on delivery</span></div>';
    echo '<table class="widefat striped"><thead><tr><th>Product</th><th>Quantity</th><th>Supply</th></tr></thead><tbody>';
    $needs_source=false;
    foreach ($order->get_items() as $item) {
        $sourced=sourced($item); $needs_source=$needs_source || $sourced;
        printf('<tr><td>%s</td><td>%d</td><td>%s</td></tr>',esc_html($item->get_name()),$item->get_quantity(),$sourced?'Source after order':'Catalog stock');
    }
    echo '</tbody></table><p>Delivery '.wp_kses_post(wc_price($order->get_shipping_total(),['currency'=>$order->get_currency()])).' · Order total <strong>'.wp_kses_post($order->get_formatted_order_total()).'</strong></p>';
    if (current_user_can('sbd_orders_details')) {
        echo '<p><strong>Deliver to</strong><br>'.esc_html(implode(', ',array_filter([$order->get_billing_first_name(),$order->get_billing_address_1(),$order->get_billing_city(),WC()->countries->get_states('BD')[$order->get_billing_state()] ?? '']))).'<br>'.esc_html($order->get_billing_phone()).'</p>';
    }
    echo '</div><div class="sbd-card"><h3>Staff workflow</h3>';
    foreach (['confirmed','packed'] as $milestone) {
        $actor=(int)$order->get_meta('_sbd_'.$milestone.'_actor');
        if ($actor) printf('<p><strong>%s</strong> · %s · %s UTC</p>',esc_html(ucfirst($milestone)),esc_html(get_the_author_meta('display_name',$actor)),esc_html(substr(str_replace('T',' ',$order->get_meta('_sbd_'.$milestone.'_utc')),0,19)));
    }
    if ($order->has_status('on-hold') && !$order->get_date_paid()) {
        $action=['received'=>'confirm','confirmed'=>'pack'][$step] ?? '';
        if ($needs_source && needs_supply_check($order)) $action = 'confirm';
        if ($action && current_user_can('sbd_orders_'.$action)) {
            form_start($action,$id);
            if ($action==='confirm' && $needs_source) echo '<label><input required type="checkbox" name="sourced"> Supplier availability verified for all source-to-order items</label>';
            submit_button($action==='confirm'?'Confirm order':'Mark as packed','primary','submit',false);
            echo '</form>';
        }
    }
    echo '</div>';
    do_action('stockifybd_order_desk_detail', $order);
    if (current_user_can('sbd_orders_notes')) {
        echo '<div class="sbd-card"><h3>Private order notes</h3>';
        foreach (wc_get_order_notes(['order_id'=>$id,'type'=>'internal','limit'=>12]) as $note) {
            $actor = (int)get_comment_meta($note->id,'_sbd_note_actor',true);
            $name = $actor ? (get_the_author_meta('display_name',$actor) ?: 'Staff #'.$actor) : $note->added_by;
            echo '<p>'.esc_html(wp_strip_all_tags($note->content)).' · '.esc_html($name).'</p>';
        }
        form_start('note',$id);
        echo '<label>New private note<input name="note" required></label>';submit_button('Save note','secondary','submit',false);
        echo '</form></div>';
    }
}
function list_screen(): void {
    $meta=[];
    $stage=field($_GET,'stage'); $channel=field($_GET,'channel'); $status=field($_GET,'status'); $date=field($_GET,'day');
    if (in_array($stage,['confirmed','packed'],true)) $meta[]=['key'=>'_sbd_ops_stage','value'=>$stage];
    if ($stage==='received') $meta[]=['key'=>'_sbd_ops_stage','compare'=>'NOT EXISTS'];
    if (in_array($channel,['phone','facebook'],true)) $meta[]=['key'=>'_sbd_channel','value'=>$channel];
    if ($channel==='web') $meta[]=['key'=>'_sbd_channel','compare'=>'NOT EXISTS'];
    $args=['type'=>'shop_order','payment_method'=>'cod','limit'=>25,'paged'=>max(1,absint(field($_GET,'paged'))),'paginate'=>true];
    if ($meta) $args+=lookup_args($meta);
    if (isset(wc_get_order_statuses()['wc-'.$status])) $args['status']=$status;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) $args['date_created']=$date;
    echo '<form method="get" class="sbd-filters"><input type="hidden" name="page" value="sbd-orders"><label>Stage<select name="stage">';
    options([''=>'All stages','received'=>'Received','confirmed'=>'Confirmed','packed'=>'Packed'],$stage);
    echo '</select></label><label>Channel<select name="channel">';options([''=>'All channels','web'=>'Website','phone'=>'Phone','facebook'=>'Facebook'],$channel);
    echo '</select></label><label>Woo status<select name="status">';options([''=>'All statuses']+array_combine(array_map(static fn($key)=>substr($key,3),array_keys(wc_get_order_statuses())),array_values(wc_get_order_statuses())),$status);
    echo '</select></label><label>Date<input type="date" name="day" value="'.esc_attr($date).'"></label><button class="button">Filter orders</button></form>';
    $results=wc_get_orders($args);
    form_start('bulk');
    echo '<table class="widefat striped"><thead><tr><th></th><th>Order</th><th>Date</th><th>Channel</th><th>Stage</th><th>Woo status</th><th>Total</th></tr></thead><tbody>';
    foreach ($results->orders as $order) {
        $id=$order->get_id();
        printf('<tr><td><input type="checkbox" name="orders[]" value="%d" aria-label="Select order %d"></td><td><a href="%s">#%s</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',$id,$id,esc_url(desk_url(['order'=>$id])),esc_html($order->get_order_number()),esc_html(wc_format_datetime($order->get_date_created())),esc_html(ucfirst($order->get_meta('_sbd_channel') ?: 'website')),esc_html(ucfirst(stage($order))),esc_html(wc_get_order_status_name($order->get_status())),wp_kses_post($order->get_formatted_order_total()));
    }
    if (!$results->orders) echo '<tr><td colspan="7">No matching COD orders.</td></tr>';
    echo '</tbody></table>';
    if (current_user_can('sbd_orders_confirm') || current_user_can('sbd_orders_pack')) {
        echo '<div class="sbd-filters"><label>Selected orders<select name="step">';
        if (current_user_can('sbd_orders_confirm')) options(['confirm'=>'Confirm orders']);
        if (current_user_can('sbd_orders_pack')) options(['pack'=>'Mark as packed']);
        echo '</select></label><label><input type="checkbox" name="sourced"> Supplier availability verified</label><button class="button">Apply to selected</button></div>';
    }
    do_action('stockifybd_order_desk_bulk');
    echo '</form>';
    echo wp_kses_post(paginate_links(['base'=>add_query_arg('paged','%#%'),'current'=>$args['paged'],'total'=>$results->max_num_pages]));
}
function screen(): void {
    permit('view');
    nocache_headers();
    echo '<div class="wrap sbd-desk"><h1>Order desk</h1><nav><a href="'.esc_url(desk_url()).'">COD orders</a>';
    if (current_user_can('sbd_orders_manual')) echo ' <a href="'.esc_url(desk_url(['new'=>1])).'">New manual order</a>';
    echo '</nav>';
    foreach ((array)(get_transient('sbd_ops_results_'.get_current_user_id()) ?: []) as $message) echo '<p>'.esc_html($message).'</p>';
    delete_transient('sbd_ops_results_'.get_current_user_id());
    try {
        if (isset($_GET['new'])) manual_screen();
        elseif ($id=absint(field($_GET,'order'))) detail_screen($id);
        else list_screen();
    } catch (\DomainException $error) { wp_die(esc_html($error->getMessage()),'Order desk',['response'=>$error->getCode() ?: 400]); }
    echo '</div>';
}
add_action('admin_enqueue_scripts',static function ($hook) {
    if ($hook==='toplevel_page_sbd-orders') wp_enqueue_style('sbd-order-desk',plugins_url('staff.css',__FILE__),[],'0.3');
});
