<?php
$marker = dirname(ABSPATH).'/fixture-marker';
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    !is_file($marker) || trim(file_get_contents($marker)) !== 'stockifybd-wc002-offline-v1') WP_CLI::error('Disposable offline store required.');

if (($args[0] ?? '') === 'hide-sold-out' || ($args[0] ?? '') === 'show-sold-out') {
    update_option('woocommerce_hide_out_of_stock_items', $args[0] === 'hide-sold-out' ? 'yes' : 'no');
    return;
}
if ($args !== ['seed']) WP_CLI::error('Unknown search fixture operation.');
$parent = new WC_Product_Variable();
$parent->set_name('Fixture braided cable');
$length = new WC_Product_Attribute();
$length->set_name('Length');
$length->set_options(['Short','Long','Medium','Extra Long']);
$length->set_variation(true);
$parent->set_attributes([$length]);
$parent->save();
foreach (['Short'=>'VSKU-21-S','Long'=>'VSKU-21-L','Medium'=>'VSKU-DISABLED','Extra Long'=>'VSKU-SOLD'] as $size=>$sku) {
    $child = new WC_Product_Variation();
    $child->set_parent_id($parent->get_id());
    $child->set_sku($sku);
    $child->set_attributes(['length'=>$size]);
    $child->set_regular_price('450');
    if ($sku === 'VSKU-DISABLED') $child->set_status('private');
    if ($sku === 'VSKU-SOLD') $child->set_stock_status('outofstock');
    $child->save();
}
WC_Product_Variable::sync($parent->get_id());
$hidden = new WC_Product_Variable();
$hidden->set_name('Hidden fixture cable');
$hidden->set_catalog_visibility('hidden');
$hidden->set_attributes([$length]);
$hidden->save();
$child = new WC_Product_Variation();
$child->set_parent_id($hidden->get_id());
$child->set_sku('VSKU-21-H');
$child->set_attributes(['length'=>'Short']);
$child->set_regular_price('550');
$child->save();
WC_Product_Variable::sync($hidden->get_id());
echo wp_json_encode(['name'=>$parent->get_name(), 'url'=>$parent->get_permalink(),
    'hide_sold_out'=>get_option('woocommerce_hide_out_of_stock_items') === 'yes']);
