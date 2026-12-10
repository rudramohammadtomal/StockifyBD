<?php
if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Disposable offline fixture required.');
switch ($args[0] ?? '') {
    case 'seed':
        WC_Install::create_pages();
        $product=new WC_Product_Simple();
        $product->set_name('Cache isolation fixture');
        $product->set_regular_price('321');
        $product->set_manage_stock(true);
        $product->set_stock_quantity(2);
        $product->save();
        update_option('sbd_cache_fixture_id',$product->get_id(),false);
        $pages=\StockifyBD\Commerce\Pages\provision(true);
        $legacy=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Earlier cart','post_content'=>'[woocommerce_cart]']);
        echo wp_json_encode(['id'=>$product->get_id(),'product'=>$product->get_permalink(),'shop'=>wc_get_page_permalink('shop'),
            'checkout'=>wc_get_checkout_url(),'cart'=>wc_get_cart_url(),'account'=>wc_get_page_permalink('myaccount'),
            'legacy'=>get_permalink($legacy),'policy'=>get_permalink($pages['cookie-policy'])]);
        break;
    case 'change':
        $product=wc_get_product((int)get_option('sbd_cache_fixture_id'));
        $product->set_regular_price('654');
        $product->set_stock_quantity(0);
        $product->save();
        break;
    case 'home-seed':
        $home = wp_insert_post(['post_type'=>'page', 'post_status'=>'publish', 'post_title'=>'Homepage freshness fixture',
            'post_content'=>'[stockifybd_home_collection]'], true);
        if (is_wp_error($home)) WP_CLI::error($home->get_error_message());
        update_option('page_on_front', $home);
        update_option('show_on_front', 'page');
        $ids = [];
        for ($i = 1; $i <= 24; $i++) {
            $product = new WC_Product_Simple();
            $product->set_name('Deferred fixture '.$i);
            $product->set_regular_price('450');
            $product->set_manage_stock(false);
            $ids[] = $product->save();
        }
        update_option('sbd_test_deferred_products', $ids, false);
        // Model a warm ID pool from these products regardless of other fixture suites sharing this database.
        $eligible = \StockifyBD\Commerce\Home\query_ids($ids);
        if ($eligible !== $ids) WP_CLI::error('Expected all 24 sourced fixture products to be eligible.');
        set_transient(\StockifyBD\Commerce\Home\POOL, implode(',', $eligible), 15 * MINUTE_IN_SECONDS);
        echo wp_json_encode($ids);
        break;
    case 'home-edit':
    case 'home-empty':
        $ids = array_map('absint', array_slice($args, 1));
        $owned = get_option('sbd_test_deferred_products', []);
        if (count($ids) !== 12 || count(array_unique($ids)) !== 12 || array_diff($ids, $owned)) {
            WP_CLI::error('Expected a full batch of products owned by this fixture.');
        }
        if ($args[0] === 'home-empty') {
            foreach ($ids as $id) {
                $product = wc_get_product($id);
                $product->set_catalog_visibility('hidden');
                $product->save();
            }
            break;
        }
        $hidden = wc_get_product($ids[0]);
        $hidden->set_catalog_visibility('hidden');
        $hidden->save();
        $sold = wc_get_product($ids[1]);
        $sold->set_stock_status('outofstock');
        $sold->save();
        $sourced = wc_get_product($ids[2]);
        $sourced->set_regular_price('715');
        $sourced->save();
        if ($sourced->get_manage_stock() || !$sourced->is_purchasable()) WP_CLI::error('Expected a purchasable sourced product.');
        echo wp_json_encode($sourced->get_price_html());
        break;
    default: WP_CLI::error('Unknown fixture phase.');
}
