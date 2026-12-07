<?php
// CLI-only inventory. Product rows are read from Woo. The map stays outside the webroot.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' || home_url()!=='http://127.0.0.1:8895' ||
    !defined('DB_ENGINE') || DB_ENGINE!=='sqlite' || !has_filter('pre_http_request') ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) WP_CLI::error('The guarded local catalog demo is required.');
global $wpdb;
$dir=dirname(untrailingslashit(ABSPATH)).'/.local/catalog-import';
if (!is_dir($dir) || !is_file($dir.'/source.sqlite3')) WP_CLI::error('The local import manifest is missing.');
$lock=fopen($dir.'/catalog.lock','c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) WP_CLI::error('Another operator is using the local catalog.');
$output=$dir.'/wc024-url-map.jsonl';
$temp=tempnam($dir,'wc024-');
if (!$temp || realpath(dirname($temp))!==realpath($dir)) WP_CLI::error('Cannot allocate a local map.');
register_shutdown_function(static function () use ($temp) { if (is_file($temp)) unlink($temp); });
$file=fopen($temp,'wb');
if (!$file) WP_CLI::error('Cannot open the local map.');
$source=new PDO('sqlite:'.$dir.'/source.sqlite3');
$source->exec('PRAGMA query_only=ON');
$expected=array_fill_keys($source->query('SELECT id FROM manifest')->fetchAll(PDO::FETCH_COLUMN),true);
$last=0;
$counts=['rows'=>0,'published'=>0,'variations'=>0,'nonpublic'=>0];
do {
    $batch=$wpdb->get_results($wpdb->prepare("SELECT p.ID,p.post_parent,p.post_type,p.post_status,m.meta_value AS source_id
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id AND m.meta_key='_stockifybd_catalog_id'
        WHERE p.ID>%d AND p.post_type IN ('product','product_variation') ORDER BY p.ID LIMIT 150",$last));
    if ($wpdb->last_error) WP_CLI::error('Product map read failed.');
    if (!$batch) break;
    _prime_post_caches(array_unique(array_merge(wp_list_pluck($batch,'ID'),array_filter(wp_list_pluck($batch,'post_parent')))),true,true);
    foreach ($batch as $row) {
        $last=(int)$row->ID;
        $id=(int)$row->source_id;
        if (!isset($expected[$id])) WP_CLI::error('Unexpected or duplicated source identity.');
        unset($expected[$id]);
        $product=wc_get_product($last);
        if (!$product) WP_CLI::error('Mapped product is missing.');
        $variation=$product->is_type('variation');
        $parent=$variation ? get_post($product->get_parent_id()) : get_post($last);
        $public=$row->post_status==='publish' && $parent && $parent->post_status==='publish' && $parent->post_password==='';
        $url=$public ? $product->get_permalink() : null;
        if ($public && (!$url || !str_starts_with($url,home_url('/')))) WP_CLI::error('Unexpected local product URL.');
        $line=wp_json_encode(['source_id'=>$id,'woo_id'=>$last,'sku'=>$product->get_sku('edit'),'parent_id'=>$variation?$product->get_parent_id():null,
            'type'=>$product->get_type(),'status'=>$row->post_status,'local_product_url'=>$url],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if ($line===false || fwrite($file,$line."\n")!==strlen($line)+1) WP_CLI::error('Incomplete map write.');
        ++$counts['rows'];
        ++$counts[$public?'published':'nonpublic'];
        if ($variation) ++$counts['variations'];
    }
    wp_cache_flush_runtime();
} while (count($batch)===150);
if ($expected || !$counts['rows'] || !fflush($file)) WP_CLI::error('Incomplete source mapping.');
fclose($file);
if (!rename($temp,$output)) WP_CLI::error('Could not replace the local map.');
WP_CLI::success(wp_json_encode($counts));
