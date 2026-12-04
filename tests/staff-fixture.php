<?php
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' || !getenv('SBD_LAB_SITE') || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE'))) WP_CLI::error('Disposable HPOS lab required.');
\StockifyBD\Commerce\Staff\install_roles();
foreach (['sbd_support','sbd_fulfillment','sbd_reporting','subscriber'] as $role) {
    $user = wp_insert_user(['user_login'=>'fixture_'.$role,'user_pass'=>getenv('SBD_TEST_PASSWORD'),'role'=>$role,'display_name'=>ucwords(str_replace(['sbd_','_'],['',' '],$role))]);
    if (is_wp_error($user) || user_can($user,'manage_options') || user_can($user,'edit_shop_orders')) WP_CLI::error('Role isolation failed.');
}
$p=new WC_Product_Simple();
$p->set_name('Studio headphones · source after order');
$p->set_sku('SBD-SOURCED-QA');$p->set_regular_price(1000);$p->save();
WP_CLI::success('Four synthetic staff permissions and one uncounted product ready.');
