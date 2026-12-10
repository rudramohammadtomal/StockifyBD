<?php
namespace StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

const POST_TYPES = ['page', 'post', 'product'];
const TAXONOMIES = ['product_cat', 'product_brand'];

function meta($object, string $field): string {
    if ($object instanceof \WP_Post) return (string)get_post_meta($object->ID, '_sbd_search_'.$field, true);
    if ($object instanceof \WP_Term) return (string)get_term_meta($object->term_id, '_sbd_search_'.$field, true);
    return '';
}

function private_page_ids(): array {
    return array_filter(array_map('wc_get_page_id', ['cart','checkout','myaccount']), static fn($id) => $id > 0);
}

// A previous Woo setup can leave published cart/checkout blocks at their original URLs.
const PRIVATE_CONTENT = ['<!-- wp:woocommerce/cart','<!-- wp:woocommerce/checkout','<!-- wp:woocommerce/customer-account',
    '[woocommerce_cart', '[woocommerce_checkout', '[woocommerce_my_account', '[woocommerce_order_tracking'];
function private_content(\WP_Post $page): bool {
    if ($page->post_name === 'track-order') return true;
    foreach (PRIVATE_CONTENT as $marker) if (stripos($page->post_content,$marker) !== false) return true;
    return false;
}

function listed($object): bool {
    if ($object instanceof \WP_Term) return in_array($object->taxonomy, TAXONOMIES, true) && $object->count > 0 && !meta($object,'noindex');
    if (!$object instanceof \WP_Post || !in_array($object->post_type, POST_TYPES, true) ||
        $object->post_status !== 'publish' || $object->post_password !== '' || meta($object,'noindex')) return false;
    if ($object->post_type === 'page') return !in_array($object->ID, private_page_ids(), true) && !private_content($object) &&
        get_post_meta($object->ID,'_sbd_local_policy_preview',true) !== 'yes';
    return $object->post_type !== 'product' || !has_term('exclude-from-catalog','product_visibility',$object);
}

function object_url($object): string {
    if ($object instanceof \WP_Term) {
        $url = get_term_link($object);
        return is_wp_error($url) ? '' : $url;
    }
    if (!$object instanceof \WP_Post) return '';
    if ($object->ID === wc_get_page_id('shop')) return (string)get_post_type_archive_link('product');
    return (string)get_permalink($object);
}

function current_object() {
    return is_shop() && !is_search() && wc_get_page_id('shop') > 0 ? get_post(wc_get_page_id('shop')) : get_queried_object();
}

// Accept only native content selectors. Campaign parameters and session/action URLs never enter metadata.
function clean_query(array $query): bool {
    return !array_diff(array_keys($query), ['p','page_id','page','paged','pagename','name','product','product_cat','product_brand','post_type']) &&
        count(array_filter($query,'is_scalar')) === count($query) &&
        (!isset($query['post_type']) || $query['post_type'] === 'product');
}

function content_route(): bool {
    if (is_search() || is_404() || is_preview() || is_feed() || is_embed() || is_cart() || is_checkout() ||
        is_account_page() || is_wc_endpoint_url() || !clean_query($_GET)) return false;
    $object = current_object();
    if ($ref = meta($object,'canonical')) {
        $other = target($ref);
        if (!listed($other) || meta($other,'canonical')) return false;
    }
    if ($object instanceof \WP_Post || $object instanceof \WP_Term) return listed($object) &&
        (is_singular(POST_TYPES) || is_tax(TAXONOMIES) || is_home() || is_shop());
    return is_front_page() || is_shop();
}

function public_site(string $environment): bool {
    return $environment === 'production' && (bool)get_option('blog_public') && get_option('woocommerce_coming_soon') !== 'yes';
}

function same_origin(string $url): bool {
    $parts = wp_parse_url($url);
    $home = wp_parse_url(home_url('/'));
    return is_array($parts) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['fragment']) &&
        strtolower($parts['host'] ?? '') === strtolower($home['host']) && ($parts['scheme'] ?? '') === $home['scheme'] &&
        ($parts['port'] ?? null) === ($home['port'] ?? null) && !str_contains($url,'\\') && !preg_match('/[\x00-\x20]/',$url);
}

function target(string $ref) {
    if (!preg_match('/^(post|term):([1-9][0-9]*)$/D',$ref,$match)) return null;
    return $match[1] === 'post' ? get_post((int)$match[2]) : get_term((int)$match[2]);
}

function reference($object): string {
    return $object instanceof \WP_Post ? 'post:'.$object->ID : 'term:'.$object->term_id;
}

function canonical(): string {
    if (!content_route()) return '';
    $object = current_object();
    $page = max(1,(int)get_query_var('paged'));
    if ($page === 1 && (int)get_query_var('page') < 2 && ($ref = meta($object,'canonical'))) {
        $other = target($ref);
        if (listed($other) && !meta($other,'canonical')) return object_url($other);
    }
    $url = is_singular() ? (string)wp_get_canonical_url() : object_url($object);
    if (is_shop()) $url = (string)get_post_type_archive_link('product');
    if (!$url) $url = home_url('/');
    if ($page < 2) return $url;
    if (!get_option('permalink_structure')) return add_query_arg('paged',$page,$url);
    global $wp_rewrite;
    return trailingslashit($url).user_trailingslashit($wp_rewrite->pagination_base.'/'.$page,'paged');
}

function plain(string $text): string {
    $text = \StockifyBD\Commerce\ProductFormatting\render_pasted($text);
    $text = preg_replace('/<\/(?:p|li|h[1-6]|td|div)>/i',' $0',$text);
    return trim(preg_replace('/\s+/u',' ',html_entity_decode(wp_strip_all_tags(strip_shortcodes($text)),ENT_QUOTES | ENT_HTML5,'UTF-8')));
}

function description($object): string {
    if ($value = meta($object,'description')) return $value;
    if ($object instanceof \WP_Term) $copy = $object->description;
    elseif ($object instanceof \WP_Post) $copy = $object->post_excerpt ?: $object->post_content;
    else $copy = '';
    $copy = plain($copy);
    if ($object instanceof \WP_Post && $object->post_type==='product') {
        $name=plain($object->post_title);
        $copy=preg_replace('/^product specifications?\s*:\s*/iu','',$copy);
        if ($copy && $name && mb_stripos($copy,$name)!==0) $copy=$name.' — '.$copy;
    }
    if ($copy === '' && $object instanceof \WP_Term) $copy = sprintf(__('Browse %s products at %s.','stockifybd-commerce'),$object->name,get_bloginfo('name'));
    if ($copy === '' && $object instanceof \WP_Post) $copy = plain(get_the_title($object));
    return wp_html_excerpt($copy,170,'…');
}

remove_action('wp_head','rel_canonical');
add_filter('pre_get_document_title', static function ($title) {
    if (!content_route() || !($override = meta(current_object(),'title'))) return $title;
    $page = max((int)get_query_var('paged'),(int)get_query_var('page'));
    return esc_html($override.($page > 1 ? ' · '.sprintf(__('Page %d'),$page) : ''));
});
add_filter('wp_robots',static function ($robots) {
    if (!public_site(wp_get_environment_type()) || !content_route()) {
        unset($robots['index']);
        $robots['noindex'] = true;
    }
    return $robots;
},99);
add_action('template_redirect',static function () {
    if (get_query_var('sitemap') && public_site(wp_get_environment_type())) return;
    if (!public_site(wp_get_environment_type()) || !content_route()) header('X-Robots-Tag: noindex',true);
}, 1);

add_action('wp_head',static function () {
    if (!($url = canonical())) return;
    $object = current_object();
    $desc = description($object);
    printf('<link rel="canonical" href="%s">'."\n",esc_url($url));
    if ($desc !== '') printf('<meta name="description" content="%s">'."\n",esc_attr($desc));
    $image = (int)meta($object,'image');
    if (!$image && $object instanceof \WP_Post) $image = (int)get_post_thumbnail_id($object);
    if (!$image && $object instanceof \WP_Term) $image = (int)get_term_meta($object->term_id,'thumbnail_id',true);
    $open = ['og:site_name'=>get_bloginfo('name'),'og:type'=>is_singular('post')?'article':'website','og:url'=>$url,
        'og:title'=>meta($object,'og_title') ?: html_entity_decode(wp_get_document_title(),ENT_QUOTES | ENT_HTML5,'UTF-8'),
        'og:description'=>meta($object,'og_description') ?: $desc,'og:image'=>$image ? wp_get_attachment_image_url($image,'large') : ''];
    if (!empty($open['og:image'])) $open['og:image:alt'] = get_post_meta($image,'_wp_attachment_image_alt',true);
    foreach ($open as $name=>$value) if ($value !== '' && $value !== false) printf('<meta property="%s" content="%s">'."\n",esc_attr($name),esc_attr($value));
},4);

// Keep the Woo renderer as the sole JSON-LD writer, including genuine ratings and breadcrumbs.
add_action('wp',static function () {
    if (!content_route() || meta(current_object(),'canonical')) {
        remove_action('wp_footer',[WC()->structured_data,'output_structured_data'],10);
    }
});
add_filter('woocommerce_structured_data_product_offer',static function ($offer,$product) {
    if (!$product->managing_stock() && ($offer['availability'] ?? '') === 'https://schema.org/InStock') unset($offer['availability']);
    $end = $product->is_type('simple') && $product->is_on_sale() ? $product->get_date_on_sale_to() : null;
    if ($end) $offer['priceValidUntil'] = $end->date('Y-m-d');
    else unset($offer['priceValidUntil']);
    foreach ($offer['priceSpecification'] ?? [] as $i=>$spec) {
        if ($end && !isset($spec['priceType'])) $offer['priceSpecification'][$i]['validThrough'] = $end->date('Y-m-d');
        else unset($offer['priceSpecification'][$i]['validThrough']);
    }
    return $offer;
},20,2);
add_filter('woocommerce_structured_data_product',static function ($data,$product) {
    if (!$product->get_sku()) unset($data['sku']);
    $data['description'] = plain($product->get_short_description() ?: $product->get_description());
    if ($model = $product->get_meta('_stockifybd_model')) $data['model'] = $model;
    return $data;
},30,2);
add_action('wp_footer',static function () {
    if (!content_route()) return;
    $data = WC()->structured_data;
    if (is_front_page()) $data->set_data(['@type'=>'Organization','@id'=>home_url('/#organization'),'name'=>get_bloginfo('name'),'url'=>home_url('/')]);
    if (is_singular('post')) {
        $id = get_queried_object_id();
        $data->set_data(['@type'=>'Article','headline'=>plain(get_the_title($id)),'url'=>get_permalink($id),
            'author'=>['@type'=>'Person','name'=>get_the_author_meta('display_name',(int)get_post_field('post_author',$id))],
            'datePublished'=>get_post_time(DATE_W3C,true,$id),'dateModified'=>get_post_modified_time(DATE_W3C,true,$id)]);
    }
},8);
add_filter('woocommerce_structured_data_type_for_page',static function ($types) {
    if (doing_action('wp_footer')) {
        if (is_front_page()) $types[] = 'organization';
        if (is_singular('post')) $types[] = 'article';
    }
    return $types;
});
require_once __DIR__.'/seo-editor.php';
require_once __DIR__.'/seo-discovery.php';
