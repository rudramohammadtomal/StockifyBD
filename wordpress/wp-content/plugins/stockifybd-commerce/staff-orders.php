<?php
namespace StockifyBD\Commerce\Staff;

defined('ABSPATH') || exit;

const CAPS = ['view','details','manual','confirm','pack','notes','book','reconcile','claims'];
function install_roles(): void {
    $roles = [
        'sbd_fulfillment' => ['Fulfillment agent',['view','details','confirm','pack','notes','book']],
        'sbd_support' => ['Customer support',['view','details','manual','notes','claims']],
        'sbd_inventory' => ['Inventory staff',[]],
        'sbd_content' => ['Marketing and content',[]],
        'sbd_finance' => ['Finance and reconciliation',['view','reconcile']],
        'sbd_reporting' => ['Read-only reporting',['view']],
    ];
    foreach ($roles as $slug => [$name,$grants]) {
        $role = get_role($slug) ?: add_role($slug,$name,['read'=>true]);
        foreach ($grants as $cap) $role->add_cap('sbd_orders_' . $cap);
    }
    // Use WordPress/Woo capabilities for the existing product and editorial screens.
    foreach (['edit_products','edit_published_products','edit_others_products','read_product'] as $cap) get_role('sbd_inventory')->add_cap($cap);
    foreach (['edit_posts','edit_published_posts','upload_files'] as $cap) get_role('sbd_content')->add_cap($cap);
    foreach (['administrator','shop_manager'] as $slug) {
        $role = get_role($slug);
        if ($role) foreach (CAPS as $cap) $role->add_cap('sbd_orders_' . $cap);
    }
    foreach (['administrator','shop_manager','sbd_content','sbd_reporting'] as $slug) {
        $role = get_role($slug);
        if ($role) $role->add_cap('sbd_view_campaign_report');
    }
    update_option('sbd_staff_version',5,false);
}
add_action('admin_init', static function () {
    if (current_user_can('manage_options') && (int)get_option('sbd_staff_version') < 5) install_roles();
});
add_filter('woocommerce_prevent_admin_access', static function ($prevent) {
    return $prevent && !current_user_can('sbd_orders_view') && !current_user_can('edit_products');
});
function permit(string $cap): void {
    if (!in_array($cap,CAPS,true) || !current_user_can('sbd_orders_' . $cap)) {
        throw new \DomainException('Your role cannot perform this action.',403);
    }
}
function stage(\WC_Order $order): string {
    return $order->get_meta('_sbd_ops_stage') ?: 'received';
}
function sourced_product(\WC_Product $product): bool {
    return !$product->managing_stock() && $product->get_stock_status()==='instock';
}
function sourced($item): bool {
    if ($item->meta_exists('_sbd_source_to_order')) return $item->get_meta('_sbd_source_to_order') === 'yes';
    $p = $item->get_product();
    return $p && sourced_product($p);
}
add_action('woocommerce_checkout_create_order_line_item', static function ($item,$key,$values) {
    $p = $values['data'];
    $item->add_meta_data('_sbd_source_to_order', sourced_product($p) ? 'yes' : 'no',true);
},10,3);

function source_signature(\WC_Order $order): string {
    $lines = [];
    foreach ($order->get_items() as $id=>$item) {
        if (sourced($item)) $lines[$id] = [$item->get_product_id(),$item->get_variation_id(),(string)$item->get_quantity()];
    }
    if (!$lines) return '';
    ksort($lines,SORT_NUMERIC);
    return hash('sha256',wp_json_encode($lines));
}

function needs_supply_check(\WC_Order $order): bool {
    $signature = source_signature($order);
    return $signature !== '' && $signature !== $order->get_meta('_sbd_verified_supply');
}

function load_order(int $id): \WC_Order {
    $order = wc_get_order($id);
    if (!$order instanceof \WC_Order || $order->get_type() !== 'shop_order' || $order->get_payment_method() !== 'cod') {
        throw new \DomainException('Choose an existing COD order.',404);
    }
    return $order;
}
function lock(string $value): void {
    if (!\StockifyBD\Commerce\COD\lock_attempt(hash('sha256','staff:' . $value))) {
        throw new \DomainException('Another update is in progress. Refresh the order and retry.',409);
    }
}
function transition(int $id, string $action, bool $source_checked, string $note = ''): void {
    permit('view');
    permit($action === 'note' ? 'notes' : $action);
    lock('order-' . $id);
    $order = load_order($id);
    if ($action === 'note') {
        if ($note === '') throw new \DomainException('Enter a private note.');
        $order->add_order_note($note,false,true,['_sbd_note_actor'=>get_current_user_id()]);
        return;
    }
    $steps = ['confirm'=>['received','confirmed'], 'pack'=>['confirmed','packed']];
    if (!isset($steps[$action]) || !$order->has_status('on-hold') || $order->get_date_paid()) {
        throw new \DomainException('This unpaid on-hold order is required for the selected step.');
    }
    [$from,$to] = $steps[$action];
    $reconfirm = $action==='confirm' && needs_supply_check($order) && in_array(stage($order),['confirmed','packed'],true);
    if ($action==='pack' && needs_supply_check($order)) throw new \DomainException('Confirm supplier availability for the current items before packing.');
    if (stage($order) === $to && !$reconfirm) return;
    if (stage($order) !== $from && !$reconfirm) throw new \DomainException('Complete the preceding step first.');
    if ($action==='confirm' && !$source_checked && array_filter($order->get_items(),__NAMESPACE__ . '\\sourced')) {
        throw new \DomainException('Verify supplier availability before confirming this order.');
    }
    if ($action==='confirm') $order->update_meta_data('_sbd_verified_supply',source_signature($order));
    if ($reconfirm) {
        $order->delete_meta_data('_sbd_packed_actor');
        $order->delete_meta_data('_sbd_packed_utc');
    }
    $order->update_meta_data('_sbd_ops_stage',$to);
    $order->update_meta_data('_sbd_' . $to . '_actor',get_current_user_id());
    $order->update_meta_data('_sbd_' . $to . '_utc',gmdate('c'));
    $order->update_meta_data('_sbd_assignee',get_current_user_id());
    $order->save();
    if ($action==='confirm' && !$reconfirm) do_action('stockifybd_first_cod_confirmation',$order);
    $order->add_order_note('Staff marked the order ' . $to . '.',false,true,['_sbd_note_actor'=>get_current_user_id()]);
}

function lookup_args(array $metadata): array {
    if (\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) return ['meta_query'=>$metadata];
    return ['sbd_ops_meta'=>$metadata];
}
add_filter('woocommerce_order_data_store_cpt_get_orders_query', static function ($query,$vars) {
    if (!empty($vars['sbd_ops_meta'])) $query['meta_query'][] = $vars['sbd_ops_meta'];
    return $query;
},10,2);

function manual_order(array $data): int {
    permit('manual');
    $number = \StockifyBD\Commerce\Checkout\mobile($data['phone']);
    if (!$number || !isset(WC()->countries->get_states('BD')[$data['district']]) ||
        !$data['recipient'] || !$data['area'] || !$data['address'] ||
        !in_array($data['channel'],['phone','facebook'],true) || !wp_is_uuid($data['intent'],4)) {
        throw new \DomainException('Check the recipient, Bangladesh mobile, address, district and order channel.');
    }
    $token = hash_hmac('sha256',get_current_user_id() . ':' . $data['intent'],wp_salt('nonce'));
    lock('manual-' . $token);
    $existing = wc_get_orders(['limit'=>1,'return'=>'ids','type'=>'shop_order'] + lookup_args([['key'=>'_sbd_manual_intent','value'=>$token]]));
    if ($existing) {
        if (!load_order((int)$existing[0])->has_status('on-hold')) throw new \DomainException('Review the previously recorded attempt before creating another.');
        return (int)$existing[0];
    }
    $products = [];
    foreach ($data['items'] as [$ref,$quantity]) {
        if (!$ref && !$quantity) continue;
        $id = wc_get_product_id_by_sku($ref) ?: (ctype_digit($ref) ? (int)$ref : 0);
        $p = $id ? wc_get_product($id) : false;
        if (!$p || !$p->is_type(['simple','variation']) || $p->get_status() !== 'publish' ||
            ($p->get_parent_id() && get_post_status($p->get_parent_id()) !== 'publish') ||
            !$p->is_purchasable() || !$p->is_in_stock() || !ctype_digit($quantity) || (int)$quantity < 1) {
            throw new \DomainException('Select a purchasable product or variation and a positive quantity.');
        }
        $qty = ($products[$id][1] ?? 0) + (int)$quantity;
        if (($p->is_sold_individually() && $qty > 1) || !$p->has_enough_stock($qty)) throw new \DomainException('Requested quantity is unavailable.');
        $products[$id] = [$p,$qty];
    }
    if (!$products) throw new \DomainException('Add at least one order line.');
    $destination = ['country'=>'BD','state'=>$data['district'],'city'=>$data['area'],'postcode'=>'','address'=>$data['address'],'address_1'=>$data['address'],'address_2'=>''];
    $package = ['destination'=>$destination,'contents'=>[],'contents_cost'=>0,'applied_coupons'=>[],'user'=>['ID'=>0]];
    foreach ($products as $id=>[$p,$qty]) {
        if (!$p->needs_shipping()) continue;
        $cost = wc_get_price_excluding_tax($p,['qty'=>$qty]);
        $package['contents'][$id] = ['data'=>$p,'quantity'=>$qty,'line_total'=>$cost];
        $package['contents_cost'] += $cost;
    }
    $rate = null;
    if ($package['contents']) {
        $methods = \WC_Shipping_Zones::get_zone_matching_package($package)->get_shipping_methods(true);
        foreach ($methods as $method) {
            if ($method->id !== 'flat_rate') continue;
            $rates = $method->get_rates_for_package($package);
            if ($rates) { $rate = reset($rates); break; }
        }
        if (!$rate) throw new \DomainException('No delivery rate is configured for this district.');
    }
    $order = new \WC_Order();
    $order->set_created_via('stockifybd-staff');
    $order->set_currency(get_woocommerce_currency());
    $order->set_payment_method('cod');
    $order->set_payment_method_title('Cash on delivery');
    $addr = ['first_name'=>$data['recipient'],'country'=>'BD','state'=>$data['district'],'city'=>$data['area'],'address_1'=>$data['address'],'phone'=>$number];
    $order->set_address($addr,'billing');
    $order->set_address($addr,'shipping');
    $order->update_meta_data('_sbd_manual_intent',$token);
    $order->update_meta_data('_sbd_channel',$data['channel']);
    $order->update_meta_data('_sbd_created_actor',get_current_user_id());
    try {
        foreach ($products as [$p,$qty]) {
            $item = new \WC_Order_Item_Product();
            $item->set_product($p);
            $item->set_quantity($qty);
            $item->set_subtotal(wc_get_price_excluding_tax($p,['qty'=>$qty]));
            $item->set_total($item->get_subtotal());
            $item->add_meta_data('_sbd_source_to_order',!$p->managing_stock() && $p->get_stock_status()==='instock' ? 'yes':'no');
            $order->add_item($item);
        }
        if ($rate) {
            $shipping = new \WC_Order_Item_Shipping();
            $shipping->set_shipping_rate($rate);
            $order->add_item($shipping);
        }
        $order->calculate_totals();
        $order->save();
        wc_reserve_stock_for_order($order);
        if (!$order->update_status('on-hold','Manual COD order created.',true)) throw new \RuntimeException('Order status requires staff review.');
        return $order->get_id();
    } catch (\Throwable $error) {
        if ($order->get_id() && $order->has_status('pending')) {
            wc_release_stock_for_order($order);
            $order->update_status('cancelled','Manual checkout stopped before acceptance.');
        }
        throw $error;
    }
}
