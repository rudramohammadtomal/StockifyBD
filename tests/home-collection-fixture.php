<?php
use StockifyBD\Commerce\Home;
if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' ||
    realpath(ABSPATH)!==realpath((string)getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1') WP_CLI::error('Disposable offline store required.');
$products=[];
foreach (['available','onbackorder','hidden','search','protected','draft','outofstock','no-price','free'] as $case) {
    $p=new WC_Product_Simple();
    $p->set_name('Homepage fixture '.$case);
    $p->set_sku('sbd-home-'.$case);
    if ($case!=='no-price') $p->set_regular_price('450');
    if ($case==='free') $p->set_regular_price('0');
    if (in_array($case,['hidden','search'],true)) $p->set_catalog_visibility($case);
    if (in_array($case,['outofstock','onbackorder'],true)) $p->set_stock_status($case);
    if ($case==='draft') $p->set_status('draft');
    if ($case==='protected') $p->set_post_password('fixture');
    $products[$case]=$p->save();
}
$priority=['skus'=>'sbd-home-available,sbd-home-hidden','categories'=>''];
$ids=Home\pick($priority);
if (!in_array($products['available'],$ids,true) || !in_array($products['onbackorder'],$ids,true) ||
    !in_array($products['free'],$ids,true) || array_intersect(array_slice($products,2,6),$ids) || count($ids)!==count(array_unique($ids)) || count($ids)>=100) {
    WP_CLI::error('Small catalog eligibility or de-duplication failed. Included fixtures: '.implode(', ',array_keys(array_intersect($products,$ids))).'; total '.count($ids));
}
$p=wc_get_product($products['available']);
$p->set_catalog_visibility('hidden');
$p->save();
if (Home\query_ids([$products['available']]) || in_array($products['available'],Home\pick($priority),true)) WP_CLI::error('Hidden product still visible.');
$p->set_catalog_visibility('visible');
$p->set_regular_price('510');
$p->save();
if (!str_contains(Home\cards([$p->get_id()]),'510')) WP_CLI::error('Fresh price missing.');
$p->set_stock_status('outofstock');
$p->save();
if (Home\query_ids([$p->get_id()])) WP_CLI::error('Previously selected, sold-out product still eligible.');
echo "PASS small store, source-after-order, backorder, private/hidden/out-of-stock exclusions and fresh merchandise data\n";
