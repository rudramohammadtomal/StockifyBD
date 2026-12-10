<?php
// The runner supplies only a fresh, marked MariaDB fixture with networking disabled.
$marker = dirname(ABSPATH) . '/fixture-marker';
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    !is_file($marker) || trim(file_get_contents($marker)) !== 'stockifybd-wc002-offline-v1') {
    WP_CLI::error('Disposable offline HPOS store required.');
}

$phase = $args[0] ?? '';
if (!in_array($phase, ['seed', 'original', 'partial', 'renamed', 'edit', 'conflict', 'resolve'], true)) {
    WP_CLI::error('Unexpected copy test phase.');
}
$ids = get_option('sbd_rollback_test_ids', []);
$merchant_edit = 'Merchant edit after backup / সম্পাদিত';
if ($phase === 'seed' && $ids) {
    WP_CLI::error('A fresh fixture is required.');
}
if ($phase !== 'seed' && count($ids) !== 53) {
    WP_CLI::error('Fixture is incomplete.');
}

for ($n = 1; $n <= 53; $n++) {
    // Number 53 is unimported. The conflict at 52 follows one write in batch two.
    $imported = $n <= 52;
    $counted = $n === 1;
    $status = $n === 52 ? 'draft' : 'publish';
    $name = "Rollback sample $n";
    $sku = "SBD-ROLLBACK-$n";
    $renamed = in_array($phase, ['renamed', 'resolve'], true) ||
        ($phase === 'partial' && $n <= 50) || ($phase === 'conflict' && $n > 50);
    $store = $imported && $renamed ? 'StockifyBD' : 'Accessories Vandar';
    $full = "<p>$store sample $n. Six-month service warranty. পরীক্ষার পণ্য।</p>";
    $short = "$store — sample $n";
    if ($phase === 'seed') {
        $product = new WC_Product_Simple();
        $product->set_name($name);
        $product->set_sku($sku);
        $product->set_status($status);
        $product->set_description($full);
        $product->set_short_description($short);
        $product->set_regular_price('129');
        if ($counted) {
            $product->set_manage_stock(true);
            $product->set_stock_quantity(3);
        }
        if ($imported) {
            $product->update_meta_data('_stockifybd_catalog_id', (string) $n);
        }
        $ids[$n] = $product->save();
        continue;
    }

    $product = wc_get_product($ids[$n]);
    if (!$product) {
        WP_CLI::error("Missing product $n in $phase.");
    }
    if ($phase === 'edit' || $phase === 'resolve') {
        if ($n === 52) {
            $product->set_description($phase === 'edit' ? $merchant_edit : $full);
            $product->save();
        }
        continue;
    }
    if ($phase === 'conflict' && $n === 52) {
        $full = $merchant_edit;
    }
    if ($product->get_description('edit') !== $full || $product->get_short_description('edit') !== $short ||
        $product->get_name('edit') !== $name || $product->get_sku('edit') !== $sku ||
        (float) $product->get_price('edit') !== 129.0 || $product->get_status() !== $status ||
        $product->get_manage_stock('edit') !== $counted || $product->get_stock_quantity('edit') !== ($counted ? 3 : null)) {
        WP_CLI::error("Unexpected product state in $phase at sample $n.");
    }
}
if ($phase === 'seed') {
    update_option('sbd_rollback_test_ids', $ids, false);
}
WP_CLI::success("Checked fixture phase $phase.");
