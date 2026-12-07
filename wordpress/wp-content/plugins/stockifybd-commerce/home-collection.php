<?php
namespace StockifyBD\Commerce\Home;

defined('ABSPATH') || exit;

const LIMIT = 100;
const POOL = 'sbd_home_product_pool_v1';

// Cache only public IDs. Prices, images, stock and cart controls come from Woo when rendered.
function pool(): array {
    global $wpdb;
    $cached=get_transient(POOL);
    if (is_string($cached)) return $cached==='' ? [] : array_map('intval',explode(',',$cached));
    $ids=query_ids();
    if ($wpdb->last_error) return [];
    set_transient(POOL,implode(',',$ids),15*MINUTE_IN_SECONDS);
    return $ids;
}

function invalidate(): void { delete_transient(POOL); }
add_action('woocommerce_new_product',__NAMESPACE__.'\\invalidate');
add_action('woocommerce_update_product',__NAMESPACE__.'\\invalidate');
add_action('woocommerce_product_set_stock_status',__NAMESPACE__.'\\invalidate');
add_action('transition_post_status',static function ($new,$old,$post) {
    if ($new!==$old && $post->post_type==='product') invalidate();
},10,3);
add_action('set_object_terms',static function ($id,$terms,$tt,$taxonomy) {
    if ($taxonomy==='product_visibility') invalidate();
},10,4);

function sample(array $ids,int $limit): array {
    if (!$ids || $limit<1) return [];
    $keys=(array)array_rand($ids,min($limit,count($ids)));
    $result=[];
    foreach ($keys as $key) $result[]=$ids[$key];
    shuffle($result);
    return $result;
}

function pick(array $attributes): array {
    $all=pool();
    if (!$all) return [];
    $eligible=array_fill_keys($all,true);
    $priority=[];
    foreach (array_slice(wp_parse_list($attributes['skus']),0,6) as $sku) {
        $id=wc_get_product_id_by_sku($sku);
        if (isset($eligible[$id])) $priority[$id]=$id;
    }
    $categories=array_slice(array_filter(array_map('sanitize_title',wp_parse_list($attributes['categories']))),0,4);
    if ($categories) {
        $matches=get_posts(['post_type'=>'product','post_status'=>'publish','fields'=>'ids','posts_per_page'=>-1,
            'no_found_rows'=>true,'orderby'=>'ID','order'=>'ASC','update_post_meta_cache'=>false,'update_post_term_cache'=>false,
            'tax_query'=>[['taxonomy'=>'product_cat','field'=>'slug','terms'=>$categories,'include_children'=>false]]]);
        $candidates=array_diff(array_intersect($matches,$all),$priority);
        foreach (sample($candidates,3) as $id) $priority[$id]=$id;
    }
    $mixed=sample(array_diff($all,$priority),LIMIT-count($priority));
    // Put confirmed model and category matches within the first twelve cards, in a changing order.
    $first=array_merge(array_values($priority),array_splice($mixed,0,12-count($priority)));
    shuffle($first);
    return array_merge($first,$mixed);
}

function query_ids(array $selection=[]): array {
    global $wpdb;
    $hidden=wc_get_product_visibility_term_ids()['exclude-from-catalog'] ?? 0;
    $filter=$selection ? 'AND p.ID IN ('.implode(',',array_map('absint',$selection)).')' : '';
    $found=$wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->wc_product_meta_lookup} l ON l.product_id=p.ID
         WHERE p.post_type='product' AND p.post_status='publish' AND p.post_password='' $filter
         AND l.stock_status IN ('instock','onbackorder') AND l.min_price IS NOT NULL
         AND (l.min_price>0 OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} price
              WHERE price.post_id=p.ID AND price.meta_key='_price' AND price.meta_value<>''))
         AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} t WHERE t.object_id=p.ID AND t.term_taxonomy_id=%d)
         ORDER BY p.ID",$hidden));
    return $selection ? array_values(array_intersect($selection,$found)) : array_map('intval',$found);
}

function cards(array $ids): string {
    if (!$ids) return '';
    _prime_post_caches($ids,true,true);
    $images=array_filter(array_unique(array_map(static fn($id)=>(int)get_post_meta($id,'_thumbnail_id',true),$ids)));
    if ($images) _prime_post_caches($images,false,true);
    $items=new \WC_Shortcode_Products(['ids'=>implode(',',$ids),'limit'=>count($ids),'columns'=>3,
        'orderby'=>'post__in','order'=>'ASC','cache'=>false]);
    return $items->get_content();
}

function signature(string $ids): string {
    return hash_hmac('sha256','stockifybd-home-cards:'.$ids,wp_salt('auth'));
}

add_action('wc_ajax_sbd_home_cards',static function () {
    $ids=$_GET['ids'] ?? '';
    $signature=$_GET['sig'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='GET' || !is_string($ids) || strlen($ids)>280 ||
        !preg_match('/^\d{1,18}(?:,\d{1,18}){0,11}$/D',$ids) || !is_string($signature) || !hash_equals(signature($ids),$signature)) {
        wp_send_json_error(null,400);
    }
    nocache_headers();
    wp_send_json_success(cards(query_ids(array_map('intval',explode(',',$ids)))));
});

add_shortcode('stockifybd_home_collection',static function ($attributes): string {
    if (!function_exists('wc_get_product')) return '';
    $picked=pick(shortcode_atts(['skus'=>'','categories'=>''],(array)$attributes));
    $ids=$picked ? query_ids($picked) : [];
    if (!$ids) return '';
    if (($_GET['sbd_home_full'] ?? '')==='1') return '<div class="sbd-home-collection">'.cards($ids).'</div>';
    wp_enqueue_script('stockifybd-home-collection',plugins_url('home-collection.js',__FILE__),[], '1.0.0',true);
    $groups=array_chunk($ids,12);
    _prime_post_caches($ids,false,false);
    $html='<div class="sbd-home-collection">';
    if ($groups) $html.='<noscript><p><a rel="nofollow" href="'.esc_url(add_query_arg('sbd_home_full','1',home_url('/'))).'">'.esc_html__('Show all product photos and prices','stockifybd-commerce').'</a></p></noscript>';
    $html.=cards(array_shift($groups));
    foreach ($groups as $group) {
        $encoded=implode(',',$group);
        $url=add_query_arg(['ids'=>$encoded,'sig'=>signature($encoded)],\WC_AJAX::get_endpoint('sbd_home_cards'));
        $html.='<div class="woocommerce sbd-home-batch" data-batch="'.esc_url($url).'"><ul class="products columns-3">';
        // Even without scripts or during a failed request, every product has a real name and link.
        foreach ($group as $id) {
            $html.='<li class="product post-'.absint($id).'"><a class="woocommerce-loop-product__link" href="'.esc_url(get_permalink($id)).'"><span class="sbd-photo-space" aria-hidden="true"></span><h2 class="woocommerce-loop-product__title">'.esc_html(get_the_title($id)).'</h2></a></li>';
        }
        $html.='</ul></div>';
    }
    return $html.'</div>';
});
