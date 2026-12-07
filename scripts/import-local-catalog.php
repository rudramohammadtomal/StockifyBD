<?php
// WP-CLI eval-file only. Read public product fields from a privately staged CSV.
$demo=home_url()==='http://127.0.0.1:8895' && defined('DB_ENGINE') && DB_ENGINE==='sqlite';
$fixture=DB_NAME==='stockifybd_hpos_fixture' && home_url()==='http://127.0.0.1:8896' &&
    getenv('SBD_LAB_SITE') && realpath(ABSPATH)===realpath(getenv('SBD_LAB_SITE')) &&
    defined('WP_HTTP_BLOCK_EXTERNAL') && WP_HTTP_BLOCK_EXTERNAL && defined('DISABLE_WP_CRON') && DISABLE_WP_CRON &&
    is_file(dirname(untrailingslashit(ABSPATH)).'/fixture-marker') &&
    trim(file_get_contents(dirname(untrailingslashit(ABSPATH)).'/fixture-marker'))==='stockifybd-wc002-offline-v1';
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' || (!$demo && !$fixture) ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) WP_CLI::error('Guarded local StockifyBD store required.');
$one_batch=$fixture && ($args[0] ?? '')==='one-batch';
$dir = dirname(untrailingslashit(ABSPATH)) . '/.local/catalog-import';
$file = $dir . '/products.csv';
$lock = fopen($dir . '/catalog.lock','c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) WP_CLI::error('Another import is active.');
require_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
require_once WC_ABSPATH . 'includes/admin/class-wc-admin-brands.php';
new WC_Brands_Admin();
class StockifyBD_Catalog_Columns extends WC_Product_CSV_Importer_Controller {
    public function columns($fields) { return $this->auto_map_columns($fields, false); }
}
$fp = fopen($file, 'rb');
$headers = fgetcsv($fp, 0, ',', '"', '');
fclose($fp);
if (!$headers || !in_array('Meta: _stockifybd_catalog_id',$headers,true) || in_array('Images',$headers,true) ||
    array_filter($headers,static fn($name)=>str_starts_with($name,'Meta:') && $name!=='Meta: _stockifybd_catalog_id')) {
    WP_CLI::error('A prepared product-only CSV is required.');
}
$mapping = (new StockifyBD_Catalog_Columns())->columns($headers);
$mapping['Brands'] = 'brand_ids';
$mapping['GTIN, UPC, EAN, or ISBN'] = 'global_unique_id';
require_once __DIR__.'/catalog-retailer-name.php';
add_filter('woocommerce_product_import_process_item_data', static function($data) {
    $allowed = array_fill_keys(['p','br','strong','b','em','i','ul','ol','li','h2','h3','h4','table','thead','tbody','tr','th','td','blockquote'], []);
    foreach (['description','short_description'] as $field) {
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is','',$data[$field] ?? '');
        $data[$field] = str_replace(['[',']'],['&#91;','&#93;'],stockifybd_catalog_retailer_name(wp_kses($text, $allowed)));
    }
    return $data;
});
$key = 'stockifybd_import_' . substr(hash_file('sha256',$file),0,24);
$pos = (int)get_option($key,0);
$size = filesize($file);
global $wpdb;
while ($pos < $size) {
    if ($wpdb->query('START TRANSACTION')===false) WP_CLI::error('Could not start catalog batch.');
    try {
        wp_defer_term_counting(true);
        $importer = new WC_Product_CSV_Importer($file, ['mapping'=>$mapping,'parse'=>true,'lines'=>50,'prevent_timeouts'=>false,'start_pos'=>$pos]);
        $report = $importer->import();
        if ($report['failed'] || $report['skipped'] || $report['updated']) {
            $err = array_merge($report['failed'],$report['skipped'])[0] ?? null;
            throw new RuntimeException($err ? wp_strip_all_tags($err->get_error_message()) . ' ' . wp_json_encode($err->get_error_data()) : 'Unexpected update.');
        }
        wp_defer_term_counting(false);
        $next=$importer->get_file_position();
        if ($next<=$pos || !update_option($key,$next,false)) throw new RuntimeException('Catalog checkpoint did not advance.');
        if ($wpdb->query('COMMIT')===false) throw new RuntimeException('Catalog batch commit failed.');
        $pos=$next;
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        WP_CLI::error($error->getMessage());
    }
    WP_CLI::log(sprintf('%.2f%%',100*$pos/$size));
    wp_cache_flush();
    unset($importer);
    gc_collect_cycles();
    if ($one_batch) break;
}
WP_CLI::success($pos>=$size?'Staged catalog consumed.':'Disposable fixture paused at a committed batch.');
