<?php
// WP-CLI eval-file only. Read public product fields from a privately staged CSV.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895' ||
    !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite' || !file_exists(WPMU_PLUGIN_DIR . '/stockifybd-local.php')) {
    WP_CLI::error('Local StockifyBD demo required.');
}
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
$mapping = (new StockifyBD_Catalog_Columns())->columns($headers);
$mapping['Brands'] = 'brand_ids';
$mapping['GTIN, UPC, EAN, or ISBN'] = 'global_unique_id';
add_filter('woocommerce_product_import_process_item_data', static function($data) {
    $allowed = array_fill_keys(['p','br','strong','b','em','i','ul','ol','li','h2','h3','h4','table','thead','tbody','tr','th','td','blockquote'], []);
    foreach (['description','short_description'] as $field) {
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is','',$data[$field] ?? '');
        $data[$field] = str_replace(['[',']'],['&#91;','&#93;'],wp_kses($text, $allowed));
    }
    return $data;
});
$key = 'stockifybd_import_' . substr(hash_file('sha256',$file),0,24);
$pos = (int)get_option($key,0);
$size = filesize($file);
global $wpdb;
while ($pos < $size) {
    $wpdb->query('START TRANSACTION');
    try {
        wp_defer_term_counting(true);
        $importer = new WC_Product_CSV_Importer($file, ['mapping'=>$mapping,'parse'=>true,'lines'=>50,'prevent_timeouts'=>false,'start_pos'=>$pos]);
        $report = $importer->import();
        if ($report['failed'] || $report['skipped'] || $report['updated']) {
            $err = array_merge($report['failed'],$report['skipped'])[0] ?? null;
            throw new RuntimeException($err ? wp_strip_all_tags($err->get_error_message()) . ' ' . wp_json_encode($err->get_error_data()) : 'Unexpected update.');
        }
        wp_defer_term_counting(false);
        $pos = $importer->get_file_position();
        update_option($key,$pos,false);
        $wpdb->query('COMMIT');
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        WP_CLI::error($error->getMessage());
    }
    WP_CLI::log(sprintf('%.2f%%',100*$pos/$size));
    wp_cache_flush();
    unset($importer);
    gc_collect_cycles();
}
WP_CLI::success('Staged catalog consumed.');
