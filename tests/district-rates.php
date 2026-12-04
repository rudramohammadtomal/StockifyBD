<?php
if (!defined('FQDBDIR') || !is_file(dirname(FQDBDIR).'/fixture-marker') || wp_get_environment_type() !== 'local') WP_CLI::error('Use the marked lab.');
$states=WC()->countries->get_states('BD');
if(count($states)!==64) WP_CLI::error('District count mismatch.');
foreach($states as $state=>$label) {
    $zone=WC_Shipping_Zones::get_zone_matching_package(['destination'=>['country'=>'BD','state'=>$state,'postcode'=>'']]);
    $methods=array_values($zone->get_shipping_methods(true));
    if(count($methods)!==1 || (float)$methods[0]->get_option('cost') !== ($state==='BD-13'?70.0:130.0)) WP_CLI::error('Wrong rate: '.$state);
}
foreach(['','BD-99'] as $state) {
    $zone=WC_Shipping_Zones::get_zone_matching_package(['destination'=>['country'=>'BD','state'=>$state,'postcode'=>'']]);
    if($zone->get_shipping_methods(true)) WP_CLI::error('Invalid district received a rate.');
}
foreach(['01700000000','০১৭০০০০০০০০','+880 1700-000000','008801700000000'] as $input) {
    if(\StockifyBD\Commerce\Checkout\mobile($input)!=='+8801700000000') WP_CLI::error('Normalization failed.');
}
foreach(['123','abc01700000000','+9901700000000'] as $input) {
    $errors=new WP_Error();
    do_action('woocommerce_after_checkout_validation',['billing_country'=>'BD','billing_phone'=>$input],$errors);
    if(!$errors->get_error_message('billing_phone_format')) WP_CLI::error('Invalid mobile accepted.');
}
WP_CLI::success('64 zone rates, two invalid districts, four phone formats and three rejected inputs verified.');
