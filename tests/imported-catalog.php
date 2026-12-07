<?php
// Compare catalog product data to the staged Woo CSV using the disposable site's Woo data store.
if (!defined('WP_CLI') || !WP_CLI || !in_array(DB_NAME,['stockifybd_hpos_fixture','stockifybd_recovery_fixture'],true) ||
    wp_get_environment_type()!=='local' || realpath(ABSPATH)!==realpath((string)getenv('SBD_LAB_SITE')) ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Offline disposable store required.');
$lab=dirname(untrailingslashit(ABSPATH));
if (DB_NAME==='stockifybd_recovery_fixture') $lab=dirname($lab);
if (!preg_match('/^hpos-[0-9a-f]{32}$/',basename($lab)) ||
    trim(file_get_contents($lab.'/fixture-marker'))!=='stockifybd-wc002-offline-v1') WP_CLI::error('Invalid fixture path.');
$stream=fopen($lab.'/.local/catalog-import/products.csv','rb');
$columns=array_flip(fgetcsv($stream,0,',','"',''));
$source=[];$parent_skus=[];
$fields=['Type','Published','SKU','Parent','Stock','Regular price','Sale price','In stock?'];
while (($data=fgetcsv($stream,0,',','"',''))!==false) {
    $key=(int)$data[$columns['Meta: _stockifybd_catalog_id']];
    if ($key<1 || isset($source[$key])) WP_CLI::error('Invalid source identity.');
    $source[$key]=array_map(static fn($name)=>$data[$columns[$name]],$fields);
    if ($data[$columns['Type']]==='variable') $parent_skus[$data[$columns['SKU']]]=$key;
}
fclose($stream);
global $wpdb;
$last=0; $children=[]; $parents=[];
$counts=['mapped'=>0,'variations'=>0,'tracked'=>0,'uncounted'=>0];
$hash=hash_init('sha256');
$copy_hash=hash_init('sha256');
$status=['1'=>'publish','-1'=>'draft','0'=>'private','2'=>'pending'];
function equal_amount($actual,$expected): bool {
    if ($expected==='') return $actual===null || $actual==='';
    return is_numeric($actual) && is_numeric($expected) && (float)$actual===(float)$expected;
}
do {
    $batch=$wpdb->get_results($wpdb->prepare("SELECT p.ID,m.meta_value AS source_id FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m
        ON m.post_id=p.ID AND m.meta_key='_stockifybd_catalog_id' WHERE p.ID>%d ORDER BY p.ID LIMIT 128",$last));
    if ($wpdb->last_error) WP_CLI::error('Catalog read failed.');
    _prime_post_caches(wp_list_pluck($batch,'ID'),true,true);
    foreach ($batch as $record) {
        $last=(int)$record->ID;
        $key=(int)$record->source_id;
        if (!isset($source[$key])) WP_CLI::error('Unexpected mapped source identity.');
        [$type,$published,$sku,$parent,$stock,$regular,$sale,$in_stock]=$source[$key];
        unset($source[$key]);
        $p=wc_get_product($last);
        if (!$p || $p->get_type()!==explode(',',$type)[0] || $p->get_sku('edit')!==$sku ||
            $p->get_status('edit')!==$status[$published]) WP_CLI::error('Product identity or status differs at source ID '.$key);
        $tracked=$stock!=='';
        if (($p->get_manage_stock('edit')===true)!==$tracked || !equal_amount($p->get_stock_quantity('edit'),$stock)) {
            WP_CLI::error('Stock tracking differs at source ID '.$key);
        }
        if ($p->is_type('variable')) $parents[$key]=$last;
        else {
            if (!equal_amount($p->get_regular_price('edit'),$regular) || !equal_amount($p->get_sale_price('edit'),$sale)) {
                WP_CLI::error('Price differs at source ID '.$key);
            }
            if (!$tracked && $p->get_stock_status('edit')!==($in_stock==='1'?'instock':'outofstock')) WP_CLI::error('Availability differs at source ID '.$key);
        }
        if ($p->is_type('variation')) {
            $children[]=[$key,$parent_skus[$parent]??0,$p->get_parent_id()];
            ++$counts['variations'];
        }
        // Keep the order/stock signature stable and also compare exact saved merchant copy across restore.
        hash_update($copy_hash,json_encode([$key,$p->get_name('edit'),$p->get_short_description('edit'),
            $p->get_description('edit')],JSON_THROW_ON_ERROR)."\n");
        ++$counts['mapped']; ++$counts[$tracked?'tracked':'uncounted'];
        hash_update($hash,wp_json_encode([$key,$last,$p->get_type(),$p->get_sku('edit'),$p->get_parent_id(),
            $p->get_status('edit'),$p->get_stock_status('edit'),$p->get_manage_stock('edit'),$p->get_stock_quantity('edit'),
            $p->get_regular_price('edit'),$p->get_sale_price('edit')])."\n");
    }
    wp_cache_flush_runtime();
} while (count($batch)===128);
if ($source || !$counts['mapped']) WP_CLI::error('Missing mapped catalog rows.');
foreach ($children as [$key,$parent_key,$actual]) {
    if (($parents[$parent_key]??null)!==$actual) WP_CLI::error('Variation parent differs at source ID '.$key);
}
$counts['signature']=hash_final($hash);
$counts['copy_signature']=hash_final($copy_hash);
echo wp_json_encode($counts);
