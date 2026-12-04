<?php
// Explicit local provisioning. Re-running leaves an administrator's saved rates untouched.
if (wp_get_environment_type() !== 'local' || !in_array(home_url(), ['http://127.0.0.1:8895','http://127.0.0.1:8896'], true) ||
    !is_plugin_active('stockifybd-commerce/stockifybd-commerce.php') || get_woocommerce_currency() !== 'BDT') {
    WP_CLI::error('Expected guarded local BDT store.');
}
$districts = array_keys(WC()->countries->get_states('BD'));
if (count($districts) !== 64 || !in_array('BD-13',$districts,true)) WP_CLI::error('Review Woo district inventory.');
$owned = get_option('stockifybd_local_delivery_zones', []);
foreach (WC_Shipping_Zones::get_zones() as $existing) {
    if (!in_array((int)$existing['zone_id'], array_map('intval',$owned), true)) WP_CLI::error('Existing unowned shipping zone requires review.');
}
foreach (['dhaka'=>['Dhaka district',70,['BD-13']], 'other'=>['Outside Dhaka district',130,array_diff($districts,['BD-13'])]] as $key=>[$label,$cost,$codes]) {
    $zone = isset($owned[$key]) ? new WC_Shipping_Zone($owned[$key]) : new WC_Shipping_Zone();
    if (!$zone->get_id()) {
        $zone->set_zone_name($label);
        foreach ($codes as $code) $zone->add_location('BD:'.$code,'state');
        $zone->save();
        $instance = $zone->add_shipping_method('flat_rate');
        if (!$instance) WP_CLI::error('Flat-rate method creation failed.');
        $method = WC_Shipping_Zones::get_shipping_method($instance);
    } else {
        $methods = $zone->get_shipping_methods();
        $method = reset($methods);
        if (!$method || $method->id !== 'flat_rate') WP_CLI::error('Review the existing zone configuration.');
    }
    add_option($method->get_instance_option_key(), ['cost'=>(string)$cost,'title'=>'Delivery','tax_status'=>'none'], '', false);
    $owned[$key] = $zone->get_id();
    update_option('stockifybd_local_delivery_zones',$owned,false);
}
update_option('woocommerce_checkout_phone_field','required');
update_option('woocommerce_ship_to_destination','billing_only');
update_option('woocommerce_ship_to_countries','specific');
update_option('woocommerce_specific_ship_to_countries',['BD']);
update_option('woocommerce_allowed_countries','specific');
update_option('woocommerce_specific_allowed_countries',['BD']);
WC_Cache_Helper::get_transient_version('shipping',true);
WP_CLI::success('Bangladesh delivery zones ready.');
