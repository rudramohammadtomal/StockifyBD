<?php
namespace StockifyBD\Commerce\Shopping;

defined('ABSPATH') || exit;

add_action('rest_api_init',static function () {
    register_rest_route('stockifybd/v1','/suggestions',[
        'methods'=>'GET','permission_callback'=>'__return_true','callback'=>__NAMESPACE__.'\suggest',
        'args'=>['q'=>['required'=>true,'validate_callback'=>static fn($v)=>is_string($v) && mb_strlen(trim($v))>=2 && mb_strlen($v)<=80]],
    ]);
});

function suggest(\WP_REST_Request $request): \WP_REST_Response {
    $q = \StockifyBD\Commerce\Catalog\normalize(sanitize_text_field($request['q']));
    $excluded = ['exclude-from-search'];
    if (get_option('woocommerce_hide_out_of_stock_items')==='yes') $excluded[]='outofstock';
    $args=['post_type'=>'product','post_status'=>'publish','has_password'=>false,'posts_per_page'=>6,'fields'=>'ids',
        'no_found_rows'=>true,'ignore_sticky_posts'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false,
        'tax_query'=>[['taxonomy'=>'product_visibility','field'=>'slug','terms'=>$excluded,'operator'=>'NOT IN']]];
    $ids=[];
    $exact=\StockifyBD\Commerce\Catalog\exact_sku_product($q);
    // A singular query skips taxonomy filters. Keep the search visibility rules for an exact SKU.
    if ($exact) $ids=(new \WP_Query($args+['post__in'=>[$exact]]))->posts;
    // Prefer name/model/brand matches before considering long descriptions in the full results.
    $first=new \WP_Query($args+['s'=>$q,'search_columns'=>['post_title'],'post__not_in'=>$ids,'orderby'=>'title','order'=>'ASC']);
    $ids=array_slice(array_merge($ids,$first->posts),0,6);
    if (count($ids)<6) {
        $args['posts_per_page']=6-count($ids);
        $more=new \WP_Query($args+['s'=>$q,'sbd_suggest'=>true,'post__not_in'=>$ids,'orderby'=>'title','order'=>'ASC']);
        $ids=array_merge($ids,$more->posts);
    }
    $items=[];
    foreach ($ids as $id) {
        $p=wc_get_product($id);
        if (!$p) continue;
        $variable=$p->is_type('variable');
        $amount=$variable ? $p->get_variation_price('min',true) : ($p->get_price()!=='' ? wc_get_price_to_display($p) : '');
        $price=$amount==='' ? '' : ($variable ? __('From ','stockifybd-commerce') : '').html_entity_decode(wp_strip_all_tags(wc_price($amount)),ENT_QUOTES|ENT_HTML5,'UTF-8');
        $items[]=['name'=>wp_strip_all_tags($p->get_name()),'url'=>$p->get_permalink(),
            'image'=>wp_get_attachment_image_url($p->get_image_id(),'woocommerce_gallery_thumbnail') ?: '',
            'price'=>$price];
    }
    $response=new \WP_REST_Response($items);
    $response->header('Cache-Control','private, no-store');
    $response->header('X-Robots-Tag','noindex');
    return $response;
}

add_filter('posts_search',static function ($search,$query) {
    if (!$query->get('sbd_suggest')) return $search;
    global $wpdb;
    $parts=[];
    $words=explode(' ',(string)$query->get('s'));
    if (count($words)>10) return ' AND 1=0 ';
    foreach ($words as $word) {
        $like='%'.$wpdb->esc_like($word).'%';
        $parts[]=$wpdb->prepare("({$wpdb->posts}.post_title LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->prefix}wc_product_meta_lookup l WHERE l.product_id={$wpdb->posts}.ID AND l.sku LIKE %s) OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id={$wpdb->posts}.ID AND m.meta_key IN ('_stockifybd_model','_stockifybd_aliases') AND m.meta_value LIKE %s) OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id=r.term_taxonomy_id JOIN {$wpdb->terms} b ON b.term_id=t.term_id WHERE r.object_id={$wpdb->posts}.ID AND t.taxonomy='product_brand' AND b.name LIKE %s))",$like,$like,$like,$like);
    }
    $variation=\StockifyBD\Commerce\Catalog\variation_sku_prefix_match((string)$query->get('s'));
    return ' AND ('.implode(' AND ',$parts).' OR '.$variation.')';
},18,2);

function remember(): bool { return ($_COOKIE['sbd_remember_cart'] ?? '')==='yes'; }
function session_cookie(): string { return apply_filters('woocommerce_cookie','wp_woocommerce_session_'.COOKIEHASH); }
add_filter('woocommerce_persistent_cart_enabled','__return_false');
add_filter('woocommerce_set_cookie_options',static function ($options,$name) {
    if ($name===session_cookie() && !remember() && $options['expires']>time()) $options['expires']=0;
    return $options;
},10,2);
add_action('woocommerce_load_cart_from_session',static function () {
    // Woo can load a signed-in customer's previous server-side cart without a browser session cookie.
    if (is_user_logged_in() && !remember() && !WC()->session->get_session_cookie() && !isset($_GET['session'])) {
        foreach (['cart','applied_coupons','cart_totals'] as $key) WC()->session->__unset($key);
    }
});
add_action('woocommerce_before_cart',static function () {
    echo '<form method="post" class="remember-cart">';
    wp_nonce_field('sbd_cart_preference','sbd_cart_nonce',false);
    echo '<button class="button" name="sbd_cart_preference" value="'.(remember()?'session':'remember').'">'.(remember()?'Use this cart for this session only':'Remember this cart on this device').'</button> <small>'.(remember()?'Remembering this cart until the WooCommerce session expires.':'By default your cart lasts for this browser session.').'</small></form>';
});
add_action('template_redirect',static function () {
    if (!is_cart() || ($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !isset($_POST['sbd_cart_preference'])) return;
    check_admin_referer('sbd_cart_preference','sbd_cart_nonce');
    $on=$_POST['sbd_cart_preference']==='remember';
    wc_setcookie('sbd_remember_cart',$on?'yes':'',$on?time()+2*DAY_IN_SECONDS:time()-DAY_IN_SECONDS,is_ssl(),true);
    $_COOKIE['sbd_remember_cart']=$on?'yes':'';
    unset($_COOKIE[session_cookie()]);
    WC()->session->set_customer_session_cookie(true);
    wp_safe_redirect(wc_get_cart_url(),303);
    exit;
});
add_action('template_redirect',static function () {
    if (isset($_COOKIE['woocommerce_items_in_cart']) || isset($_COOKIE[session_cookie()])) {
        wc_nocache_headers();
    }
});
function badge(): string {
    $n=WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    return '<span class="cart-quantity" aria-label="'.esc_attr(sprintf(_n('%d item','%d items',$n,'stockifybd-commerce'),$n)).'">'.esc_html($n).'</span>';
}
add_filter('woocommerce_add_to_cart_fragments',static function ($parts) {
    $parts['.cart-quantity']=badge();
    return $parts;
});
add_action('wc_ajax_sbd_cart_quantity',static function () {
    wc_nocache_headers();
    wp_send_json(['count'=>WC()->cart ? WC()->cart->get_cart_contents_count() : 0]);
});

function browse_field($term=null): void {
    $checked=$term instanceof \WP_Term && get_term_meta($term->term_id,'_sbd_browse',true);
    wp_nonce_field('sbd_browse_category','sbd_browse_nonce',false);
    echo '<label><input type="checkbox" name="sbd_browse" value="1" '.checked($checked,true,false).'> Show in Browse when this category has products</label>';
}
add_action('product_cat_add_form_fields',static function () { echo '<div class="form-field">'; browse_field(); echo '</div>'; });
add_action('product_cat_edit_form_fields',static function ($term) { echo '<tr><th>Store navigation</th><td>'; browse_field($term); echo '</td></tr>'; });
function save_browse($id): void {
    if (!current_user_can('edit_term',$id) || !isset($_POST['sbd_browse_nonce']) || !is_string($_POST['sbd_browse_nonce']) || !wp_verify_nonce(wp_unslash($_POST['sbd_browse_nonce']),'sbd_browse_category')) return;
    if (isset($_POST['sbd_browse'])) update_term_meta($id,'_sbd_browse','1');
    else delete_term_meta($id,'_sbd_browse');
}
add_action('created_product_cat',__NAMESPACE__.'\save_browse');
add_action('edited_product_cat',__NAMESPACE__.'\save_browse');
