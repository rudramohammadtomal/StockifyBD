<?php
use StockifyBD\Commerce\Search as S;

if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    !getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1') WP_CLI::error('Isolated offline store required.');
function expect_search($yes,$message) { if (!$yes) WP_CLI::error($message); }
function fixture_page($name,$copy='',$type='page',$status='publish') {
    return wp_insert_post(['post_type'=>$type,'post_title'=>$name,'post_content'=>$copy,'post_status'=>$status,'post_author'=>get_current_user_id()]);
}
function fixture_product($name,$stock='instock',$qty=null) {
    $p = new WC_Product_Simple();
    $p->set_name($name);
    $p->set_regular_price('750');
    $p->set_sku('QA-'.sanitize_title($name));
    $p->set_stock_status($stock);
    $p->set_short_description('A shop fixture for checking product information.');
    if ($qty !== null) { $p->set_manage_stock(true); $p->set_stock_quantity($qty); }
    $p->save();
    return $p;
}
$admin = get_users(['role'=>'administrator','number'=>1])[0]->ID;
wp_set_current_user($admin);
$phase = $args[0] ?? 'seed';
if ($phase === 'seed') {
    update_option('blog_public',1);
    $home = fixture_page('StockifyBD fixture shop','Discover the fixture catalog.');
    update_option('show_on_front','page');
    update_option('page_on_front',$home);
    $ids = ['home'=>$home,'article'=>fixture_page('Choose a sample model','Check the model code first.','post'),
        'legacy'=>fixture_page('Previous basket','<!-- wp:woocommerce/cart /-->'),'preview'=>fixture_page('Local policy preview'),
        'duplicate'=>fixture_page('Duplicate guide'),'draft'=>fixture_page('Draft guide','','page','draft'),
        'secret'=>fixture_page('Password guide'),'old'=>fixture_page('Former guide')];
    wp_update_post(['ID'=>$ids['secret'],'post_password'=>'fixture']);
    update_post_meta($ids['preview'],'_sbd_local_policy_preview','yes');
    foreach (['sourced','counted','soldout','hidden','excluded','sale'] as $key) {
        $p = fixture_product('Sample '.$key,$key === 'soldout' ? 'outofstock' : 'instock',$key === 'counted' ? 3 : null);
        if ($key === 'sale') {
            $p->set_sale_price('700');
            $p->set_date_on_sale_to(strtotime('+30 days'));
            $p->save();
            $extra['sale_end'] = $p->get_date_on_sale_to()->date('Y-m-d');
        }
        if ($key === 'hidden') { $p->set_catalog_visibility('hidden'); $p->save(); }
        $ids[$key] = $p->get_id();
    }
    foreach (['cat'=>'product_cat','brand'=>'product_brand','excluded_brand'=>'product_brand'] as $key=>$tax) {
        $id=wp_insert_term('Sample '.$key,$tax,['description'=>'Choose the model by its printed identifier.'])['term_id'];
        wp_set_object_terms($ids['sourced'],[(int)$id],$tax,true);
        $ids[$key]=(int)$id;
    }
    for ($i=0;$i<18;$i++) fixture_product('Pagination sample '.$i);
    S\put(get_post($ids['excluded']),'noindex','1');
    S\put(get_term($ids['excluded_brand']),'noindex','1');
    $image=wp_insert_attachment(['post_mime_type'=>'image/png','post_title'=>'Fixture orange sample','post_status'=>'inherit'],false,$ids['sourced']);
    update_post_meta($image,'_wp_attached_file','fixture/sample.png');
    wp_update_attachment_metadata($image,['width'=>20,'height'=>20,'file'=>'fixture/sample.png','sizes'=>[]]);
    update_post_meta($image,'_wp_attachment_image_alt','Orange sample');
    $id=$ids['sourced'];
    function save_search_product($id,$nonce,$fields) {
        $_POST=['sbd_search_nonce'=>$nonce,'sbd_search'=>$fields];
        wp_update_post(['ID'=>$id,'post_title'=>get_the_title($id)]);
        $_POST=[];
    }
    $nonce=wp_create_nonce('sbd_search_post:'.$id);
    $values=['title'=>'Sample & model guide','description'=>'বাংলা নমুনা ও model details.','og_title'=>'Share this sample',
        'og_description'=>'Read the sample specifications.','image'=>(string)$image,'source'=>'https://manufacturer.example/manual'];
    save_search_product($id,'invalid',$values);
    expect_search(!S\meta(get_post($id),'title'),'Invalid nonce accepted');
    wp_set_current_user(0);
    save_search_product($id,wp_create_nonce('sbd_search_post:'.$id),$values);
    expect_search(!S\meta(get_post($id),'title'),'Anonymous meta edit accepted');
    wp_set_current_user($admin);
    save_search_product($id,$nonce,$values);
    expect_search(S\meta(get_post($id),'title') === $values['title'],'Authorized meta edit missing');
    save_search_product($id,$nonce,['canonical'=>'https://unrelated.example/path','image'=>'9999999']);
    expect_search(!S\meta(get_post($id),'canonical') && S\meta(get_post($id),'image') === (string)$image,'Invalid overrides accepted');
    $dup = $ids['duplicate'];
    $_POST=['sbd_search_nonce'=>wp_create_nonce('sbd_search_post:'.$dup),'sbd_search'=>['canonical'=>get_permalink($ids['article'])]];
    wp_update_post(['ID'=>$dup,'post_title'=>'Duplicate guide']); $_POST=[];
    expect_search(S\meta(get_post($dup),'canonical') === 'post:'.$ids['article'],'Canonical target was not saved');
    $term = get_term($ids['brand']);
    $_POST=['sbd_search_nonce'=>wp_create_nonce('sbd_search_term:'.$term->term_id),'sbd_search'=>['title'=>'Fixture brand collection']];
    wp_update_term($term->term_id,$term->taxonomy,['description'=>'Check the model number.']); $_POST=[];
    expect_search(S\meta($term,'title') === 'Fixture brand collection','Term edit failed');
    update_option('sbd_search_test_ids',$ids,false);
} else {
    $ids=get_option('sbd_search_test_ids');
}
if ($phase === 'pretty') {
    global $wp_rewrite;
    expect_search(get_option('permalink_structure') === '/%postname%/','Expected pretty permalinks on bootstrap');
    flush_rewrite_rules(false);
    $old=get_permalink($ids['old']);
    wp_update_post(['ID'=>$ids['old'],'post_name'=>'middle-guide']);
    $middle=get_permalink($ids['old']);
    wp_update_post(['ID'=>$ids['old'],'post_name'=>'current-guide']);
    $t=get_term($ids['brand']); $old_term=get_term_link($t);
    wp_update_term($t->term_id,$t->taxonomy,['slug'=>'current-brand']);
    $destination = get_post($ids['old']);
    $missing = '/unregistered-fixture-url';
    expect_search(S\alias_destination($missing) === '', 'Unexpected missing alias');
    $negative = wp_cache_get('notoptions','options');
    expect_search(!isset($negative[S\alias_option($missing)]),'A random miss populated the negative option cache');
    $manual = home_url('/earlier-guide/');
    expect_search(S\remember_alias($manual,$destination),'Manual redirect rejected');
    expect_search(!S\remember_alias(home_url('/track-order/'),$destination),'Reserved old URL accepted');
    expect_search(!S\remember_alias('https://another.example/path',$destination),'Off-site old URL accepted');
    expect_search(!S\forget_alias($manual,get_post($ids['article'])),'Unrelated editor target removed the mapping');
    expect_search(S\forget_alias($manual,$destination) && !S\alias_destination(S\route_key($manual)),'Could not remove own mapping');
    expect_search(S\remember_alias($manual,$destination),'Manual redirect could not be restored');
    $extra=['manual'=>$manual,'old_path'=>$old,'middle_path'=>$middle,'old_term'=>$old_term];
}
$urls = $extra ?? [];
foreach ($ids as $key=>$id) $urls[$key] = in_array($key,['cat','brand','excluded_brand'],true) ? get_term_link(get_term($id)) : S\object_url(get_post($id));
foreach (['cart','checkout','myaccount'] as $key) $urls[$key]=wc_get_page_permalink($key);
$urls['shop']=get_post_type_archive_link('product');
echo wp_json_encode($urls,JSON_UNESCAPED_SLASHES);
