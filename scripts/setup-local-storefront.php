<?php
// Opt-in demo data only. Reruns preserve the page body, title, image and terms.
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895' || !class_exists('WooCommerce')) {
    WP_CLI::error('This seed is for the StockifyBD loopback demo.');
}
$assignments = [
    'STOCKIFY-DEMO-101' => 'Audio',
    'STOCKIFY-DEMO-103' => 'Audio',
    'STOCKIFY-DEMO-108' => 'Phone accessories',
];
foreach ($assignments as $sku => $category) {
    $product = wc_get_product(wc_get_product_id_by_sku($sku));
    if (!$product || get_post_meta($product->get_id(), '_stockifybd_demo_terms_v1', true)) continue;
    foreach (['product_cat' => $category, 'product_brand' => 'Apple'] as $tax => $value) {
        if (!taxonomy_exists($tax)) continue;
        $term = term_exists($value, $tax) ?: wp_insert_term($value, $tax);
        if (is_wp_error($term)) WP_CLI::error($term->get_error_message());
        $saved = wp_set_object_terms($product->get_id(), [(int)$term['term_id']], $tax, true);
        if (is_wp_error($saved)) WP_CLI::error($saved->get_error_message());
    }
    wp_remove_object_terms($product->get_id(), (int) get_option('default_product_cat'), 'product_cat');
    update_post_meta($product->get_id(), '_stockifybd_demo_terms_v1', 1);
}
$page = get_page_by_path('stockifybd-home');
if ($page && !get_post_meta($page->ID, '_stockifybd_seeded_home', true)) WP_CLI::error('Existing homepage slug requires review.');
if (!$page) {
    $id = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>'stockifybd-home',
        'post_title'=>'Everyday tech essentials',
        'post_excerpt'=>'Browse headphones, speakers and accessories for your everyday setup.',
        'post_content'=>"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Shop the collection</h2>\n<!-- /wp:heading -->\n\n<!-- wp:shortcode -->\n[stockifybd_home_collection skus=\"T29\" categories=\"smart-watch,smartwatches\"]\n<!-- /wp:shortcode -->",
        'meta_input'=>['_stockifybd_seeded_home'=>1]], true);
    if (is_wp_error($id)) WP_CLI::error($id->get_error_message());
    $headphones = wc_get_product(wc_get_product_id_by_sku('STOCKIFY-DEMO-101'));
    if ($headphones && $headphones->get_image_id()) set_post_thumbnail($id, $headphones->get_image_id());
    add_option('stockifybd_prior_front_page', ['mode'=>get_option('show_on_front'),'id'=>get_option('page_on_front')], '', false);
    update_option('page_on_front', $id);
    update_option('show_on_front', 'page');
} else {
    $id = $page->ID;
}
WP_CLI::log('Editable page ' . $id . '; current front page ' . get_option('page_on_front'));
