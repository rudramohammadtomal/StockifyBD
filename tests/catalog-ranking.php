<?php
// Disposable WC-002 SQLite lab only. Never use the demo or a merchant DB.
if (wp_get_environment_type() !== 'local' || !defined('FQDBDIR') ||
    !is_file(dirname(FQDBDIR) . '/fixture-marker') || !function_exists('StockifyBD\\Commerce\\Catalog\\normalize')) WP_CLI::error('Expected marked lab and active commerce plugin.');
$slug = sanitize_title('পরীক্ষা');
foreach ([$slug, 'পরীক্ষা'] as $input) {
    $_GET = ['department'=>$input, 'maker'=>$input];
    $filters = \StockifyBD\Commerce\Catalog\filters();
    if ($filters['department'] !== $slug || $filters['maker'] !== $slug) {
        WP_CLI::error('Bangla taxonomy selection did not survive form decoding.');
    }
}
WP_CLI::log('PASS typed and stored Bangla category and brand slugs');
$ids = [];
$token = 'rank-' . strtolower(wp_generate_password(8, false, false));
try {
    foreach (['Broad title ' . $token, 'Exact catalog fixture'] as $index=>$name) {
        $product = new WC_Product_Simple();
        $product->set_name($name);
        $product->set_status('publish');
        $product->set_regular_price('100');
        if ($index === 1) $product->update_meta_data('_stockifybd_model', $token);
        $ids[] = $product->save();
    }
    $_GET = ['s'=>$token, 'post_type'=>'product'];
    $GLOBALS['wp']->main($_GET);
    $actual = wp_list_pluck($GLOBALS['wp_query']->posts,'ID');
    if ($actual !== [$ids[1],$ids[0]]) throw new RuntimeException('Expected exact model before title match.');
    WP_CLI::log('PASS exact model outranks broader title match');
    $parent = new WC_Product_Variable();
    $parent->set_name('Synthetic variant parent');
    $parent->set_status('publish');
    $ids[] = $parent->save();
    $variant = new WC_Product_Variation();
    $variant->set_parent_id($parent->get_id());
    $variant->set_sku($token . '-child');
    $variant->set_regular_price('150');
    $variant->set_status('publish');
    $ids[] = $variant->save();
    $_GET = ['s'=>$token . '-child','post_type'=>'product'];
    $GLOBALS['wp']->main($_GET);
    if (wp_list_pluck($GLOBALS['wp_query']->posts,'ID') !== [$parent->get_id()]) throw new RuntimeException('Variation SKU did not resolve to the parent.');
    WP_CLI::log('PASS exact variation SKU opens parent result');
} finally {
    foreach (array_reverse($ids) as $id) wc_get_product($id)->delete(true);
}
