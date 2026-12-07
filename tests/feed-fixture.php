<?php
use StockifyBD\Marketing\Feed;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) WP_CLI::error('Offline disposable catalog required.');
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
$phase=$args[0] ?? '';
if ($phase==='seed') {
    $simple=wc_get_product((int)$args[1]);
    $parent=wc_get_product((int)$args[2]);
    $variant=wc_get_product((int)$args[3]);
    if (!$parent instanceof WC_Product_Variable || $variant->get_parent_id()!==$parent->get_id()) WP_CLI::error('Checkout variation required.');
    $brand=wp_insert_term('Fixture brand','product_brand');
    if (is_wp_error($brand)) WP_CLI::error('Brand setup failed.');
    $upload=wp_upload_bits('feed-item.png',null,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jmZkAAAAASUVORK5CYII='));
    if ($upload['error']) WP_CLI::error('Image setup failed.');
    $photo=wp_insert_attachment(['post_mime_type'=>'image/png','post_title'=>'Fixture catalog photo','post_status'=>'inherit'],$upload['file'],0,true);
    if (is_wp_error($photo)) WP_CLI::error('Attachment setup failed.');
    foreach ([$simple,$parent] as $product) {
        $product->set_brand_ids([$brand['term_id']]);
        $product->set_image_id($photo);
        $product->set_description('<p>পরীক্ষা &amp; product details.</p>');
        $product->save();
    }
    $ids=[];
    foreach (['counted','out','private','draft','hidden','protected','missing-photo','discontinued','unknown-condition','no-price'] as $case) {
        $p=new WC_Product_Simple();
        $p->set_name('Catalog fixture '.$case);
        $p->set_description('Fixture details');
        $p->set_brand_ids([$brand['term_id']]);
        if ($case!=='missing-photo') $p->set_image_id($photo);
        if ($case!=='no-price') $p->set_regular_price('995');
        if ($case==='hidden') $p->set_catalog_visibility('hidden');
        if (in_array($case,['private','draft'],true)) $p->set_status($case);
        if ($case==='protected') $p->set_post_password('synthetic');
        if ($case==='out') $p->set_stock_status('outofstock');
        if ($case==='counted') {
            $p->set_manage_stock(true);
            $p->set_stock_quantity(3);
            $p->set_sale_price('875.50');
        }
        if (in_array($case,['counted','unknown-condition'],true)) {
            $attr=new WC_Product_Attribute();
            $attr->set_name('Condition');
            $attr->set_options([$case==='counted'?'Refurbished':'Unknown fixture condition']);
            $p->set_attributes([$attr]);
        }
        $ids[$case]=$p->save();
        if ($case==='discontinued') wp_set_object_terms($p->get_id(),'Discontinued','product_tag');
    }
    // This imported shape has no selectable options. Woo gives its child the group URL.
    $group=new WC_Product_Variable();
    $group->set_name('Fixture group without options');
    $group->set_description('Fixture description');
    $group->set_brand_ids([$brand['term_id']]);
    $group->set_image_id($photo);
    $group->save();
    $child=new WC_Product_Variation();
    $child->set_parent_id($group->get_id());
    $child->set_regular_price('150');
    $ids['unselected-variation']=$child->save();
    echo wp_json_encode($ids);
    return;
}
if ($phase==='campaign') {
    $product=wc_get_product((int)$args[1]);
    $page=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Fixture product campaign',
        'post_content'=>'Original fixture copy','page_template'=>'campaign.php'],true);
    if (is_wp_error($page)) WP_CLI::error('Campaign page could not be created.');
    $edit=wp_update_post(['ID'=>$page,'post_content'=>'Updated campaign fixture copy. [products ids="'.$product->get_id().'"]'],true);
    if (is_wp_error($edit)) WP_CLI::error('Campaign edit failed.');
    echo get_permalink($page);
    return;
}
if ($phase==='failure') {
    $dir=Feed\local_directory();
    $before=hash_file('sha256',$dir.'/stockifybd-catalog.xml');
    $lock=fopen($dir.'/catalog.lock','c');
    if (!flock($lock,LOCK_EX|LOCK_NB)) WP_CLI::error('Expected free lock.');
    try { Feed\generate(); WP_CLI::error('Concurrent export was not refused.'); }
    catch (RuntimeException $e) { if ($e->getMessage()!=='Another catalog export is running.') throw $e; }
    finally { flock($lock,LOCK_UN); fclose($lock); }
    add_filter('woocommerce_product_get_price',static function ($price) {
        static $calls=0;
        if (++$calls===3) throw new RuntimeException('Synthetic interrupted export.');
        return $price;
    });
    try { Feed\generate(); WP_CLI::error('Expected interrupted export.'); }
    catch (RuntimeException $e) { if ($e->getMessage()!=='Synthetic interrupted export.') throw $e; }
    if ($before!==hash_file('sha256',$dir.'/stockifybd-catalog.xml') || is_file($dir.'/stockifybd-catalog.xml.part')) WP_CLI::error('Prior feed was not preserved.');
    echo 'PASS competing writer and interrupted generation preserve the complete feed';
    return;
}
WP_CLI::error('Unknown fixture phase.');
