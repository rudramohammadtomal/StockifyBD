<?php
// WP-CLI only. The private copy ledger is outside WordPress and outside Git.
$demo = defined('DB_ENGINE') && DB_ENGINE === 'sqlite' && home_url() === 'http://127.0.0.1:8895';
$marker = dirname(ABSPATH).'/fixture-marker';
$lab = DB_NAME === 'stockifybd_hpos_fixture' && home_url() === 'http://127.0.0.1:8896' &&
    getenv('SBD_LAB_SITE') && realpath(ABSPATH) === realpath(getenv('SBD_LAB_SITE')) &&
    defined('WP_HTTP_BLOCK_EXTERNAL') && WP_HTTP_BLOCK_EXTERNAL && defined('DISABLE_WP_CRON') && DISABLE_WP_CRON &&
    is_file($marker) && trim(file_get_contents($marker)) === 'stockifybd-wc002-offline-v1';
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php') || (!$demo && !$lab)) {
    WP_CLI::error('The StockifyBD local preview or marked offline fixture is required.');
}
require_once __DIR__.'/catalog-retailer-name.php';
$mode = $args[0] ?? 'check';
if (!in_array($mode,['check','prepare','apply','verify','rollback'],true)) WP_CLI::error('Unknown operation.');
$dir = dirname(untrailingslashit(ABSPATH)).'/.local/catalog-import';
$file = $dir.'/wc024-retailer-preimages-v1.jsonl';
$lock = fopen($dir.'/catalog.lock','c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) WP_CLI::error('Another catalog operation is active.');
global $wpdb;
$fields = ['post_excerpt','post_content'];

if ($mode === 'prepare' || $mode === 'check') {
    if ($mode === 'prepare' && file_exists($file)) WP_CLI::error('A previous copy ledger exists. Inspect it before continuing.');
    $pending = $mode === 'prepare' ? tempnam($dir,'retailer-copy-') : null;
    $out = $pending ? fopen($pending,'wb') : null;
    if ($mode === 'prepare' && !$out) WP_CLI::error('Cannot write backup.');
    $products = 0;
    $fields_changed = 0;
    $last = 0;
    do {
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID,p.post_excerpt,p.post_content,m.meta_value AS source_id FROM {$wpdb->posts} p
             JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_stockifybd_catalog_id'
             WHERE p.post_type IN ('product','product_variation') AND p.ID>%d ORDER BY p.ID LIMIT 100",$last));
        if ($wpdb->last_error) WP_CLI::error('Catalog read failed.');
        foreach ($rows as $row) {
            $last = (int)$row->ID;
            $originals = [];
            foreach ($fields as $field) {
                if (stockifybd_catalog_retailer_name($row->$field) !== $row->$field) $originals[$field] = $row->$field;
            }
            if (!$originals) continue;
            ++$products;
            $fields_changed += count($originals);
            if ($out) {
                $line = json_encode([$last,$row->source_id,$originals],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
                if (fwrite($out,$line)!==strlen($line)) WP_CLI::error('Incomplete backup. No products changed.');
            }
        }
    } while ($rows);
    if ($out) {
        if (!fflush($out) || !fclose($out) || !rename($pending,$file)) WP_CLI::error('Cannot finish backup.');
        $hash = hash_file('sha256',$file);
        if (file_put_contents($file.'.sha256',$hash)!==strlen($hash)) WP_CLI::error('Cannot save backup checksum.');
    }
    WP_CLI::success("$products imported listings, $fields_changed fields match.");
    return;
}
if (!is_file($file) || !is_file($file.'.sha256') || !hash_equals(trim(file_get_contents($file.'.sha256')),hash_file('sha256',$file))) {
    WP_CLI::error('Prepare and verify the original copy ledger first.');
}
if ($mode !== 'verify' && !current_user_can('unfiltered_html')) WP_CLI::error('Use an authorized local editor with unfiltered HTML.');
$in = fopen($file,'rb');
if (!$in) WP_CLI::error('Cannot read verified copy ledger.');
$changed = 0;
$current = 0;
$row_count = 0;
$limit = isset($args[1]) ? absint($args[1]) : 0;
while (($line=fgets($in))!==false) {
    [$id,$source,$before] = json_decode($line,true,512,JSON_THROW_ON_ERROR);
    if (($row_count % 50) === 0 && $wpdb->query('START TRANSACTION')===false) WP_CLI::error('Cannot start copy batch.');
    try {
        $post = get_post($id);
        if (!$post || !in_array($post->post_type,['product','product_variation'],true) ||
            get_post_meta($id,'_stockifybd_catalog_id',true) !== $source) throw new RuntimeException("Imported identity mismatch at $id.");
        $updates = [];
        foreach ($before as $key=>$original) {
            if (!in_array($key,$fields,true)) throw new RuntimeException('Unexpected field.');
            $next = stockifybd_catalog_retailer_name($original);
            $expected = $mode === 'rollback' ? $next : $original;
            $wanted = $mode === 'rollback' ? $original : $next;
            if ($post->$key === $wanted) continue;
            if ($mode === 'verify' || $post->$key !== $expected) throw new RuntimeException("Review changed field $key at $id.");
            $updates[$key] = $wanted;
        }
        if ($updates) {
            $saved = wp_update_post(wp_slash(['ID'=>$id]+$updates),true);
            if (is_wp_error($saved) || !$saved) throw new RuntimeException("WordPress did not save $id.");
            $fresh = get_post($id);
            foreach (['post_content','post_excerpt','post_title','post_name','post_status'] as $key) {
                if ($fresh->$key !== ($updates[$key] ?? $post->$key)) throw new RuntimeException("Unexpected change in $key at $id.");
            }
            ++$changed;
        } else {
            ++$current;
        }
        ++$row_count;
        if ($row_count % 50 === 0) {
            if ($wpdb->query('COMMIT')===false) throw new RuntimeException('Copy batch commit failed.');
            wp_cache_flush_runtime();
            if ($changed && $row_count % 500 === 0) WP_CLI::log("$row_count rows checked.");
        }
    } catch (Throwable $e) {
        $wpdb->query('ROLLBACK');
        WP_CLI::error($e->getMessage());
    }
    if ($limit && $row_count >= $limit) break;
}
if (!feof($in) && !$limit) WP_CLI::error('Copy ledger read failed.');
if ($row_count % 50 !== 0 && $wpdb->query('COMMIT')===false) WP_CLI::error('Final copy batch commit failed.');
fclose($in);
WP_CLI::success("$mode checked $row_count rows, $changed changed and $current already matched.");
