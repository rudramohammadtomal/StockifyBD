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
    default: WP_CLI::error('Unknown fixture phase.');
}
