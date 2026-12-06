<?php
namespace StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

add_filter('wp_sitemaps_enabled',static fn($enabled) => $enabled && public_site(wp_get_environment_type()));
add_filter('wp_sitemaps_add_provider',static fn($provider,$name) => $name === 'users' ? false : $provider,10,2);
add_filter('wp_sitemaps_post_types',static fn($types) => array_intersect_key($types,array_flip(POST_TYPES)));
add_filter('wp_sitemaps_taxonomies',static fn($tax) => array_intersect_key($tax,array_flip(TAXONOMIES)));

function sitemap_meta(array $args): array {
    $clauses = ['relation'=>'AND'];
    if (!empty($args['meta_query'])) $clauses[] = $args['meta_query'];
    foreach (['noindex','canonical'] as $field) $clauses[] = ['key'=>'_sbd_search_'.$field,'compare'=>'NOT EXISTS'];
    $args['meta_query'] = $clauses;
    return $args;
}
add_filter('wp_sitemaps_taxonomies_query_args',__NAMESPACE__.'\sitemap_meta');
add_filter('wp_sitemaps_posts_query_args',static function ($args,$type) {
    $args = sitemap_meta($args);
    $args['has_password'] = false;
    if ($type === 'page') {
        $args['sbd_search_sitemap_pages'] = true;
        $args['post__not_in'] = array_unique(array_merge($args['post__not_in'] ?? [],private_page_ids()));
        $args['meta_query'][] = ['relation'=>'OR',['key'=>'_sbd_local_policy_preview','compare'=>'NOT EXISTS'],
            ['key'=>'_sbd_local_policy_preview','compare'=>'!=','value'=>'yes']];
    }
    if ($type === 'product') $args['tax_query'][] = ['taxonomy'=>'product_visibility','field'=>'slug','terms'=>['exclude-from-catalog'],'operator'=>'NOT IN'];
    return $args;
},20,2);
add_filter('posts_where',static function ($where,$query) {
    if (!$query->get('sbd_search_sitemap_pages')) return $where;
    global $wpdb;
    $where .= $wpdb->prepare(" AND {$wpdb->posts}.post_name <> %s",'track-order');
    foreach (PRIVATE_CONTENT as $marker) {
        $where .= $wpdb->prepare(" AND {$wpdb->posts}.post_content NOT LIKE %s",'%'.$wpdb->esc_like($marker).'%');
    }
    return $where;
},10,2);
add_filter('wp_sitemaps_posts_entry',static function ($entry,$post) {
    $entry['loc'] = object_url($post);
    return $entry;
},10,2);

// A previous URL points to an object ID. On every hit the current permalink is resolved afresh.
function route_key(string $url): string {
    if (!same_origin($url) || strlen($url) > 1800) return '';
    $path = (string)wp_parse_url($url,PHP_URL_PATH);
    $base = trailingslashit((string)wp_parse_url(home_url('/'),PHP_URL_PATH));
    if (!str_starts_with($path,$base)) return '';
    $relative = trim(substr($path,strlen($base)),'/');
    $decoded = rawurldecode($relative);
    if (preg_match('~(?:^|/)(?:wp-[^/]*|track-order|cart|checkout|my-account|order-received|order-pay|wc-api)(?:/|$)|[.\\\\?#\x00-\x20]~i',$decoded)) return '';
    $raw = (string)wp_parse_url($url,PHP_URL_QUERY);
    if ($raw === '') return $relative !== '' ? '/'.$relative : '';
    // Plain permalink migrations only need public slug selectors. Never persist arbitrary request queries.
    if ($relative !== '' || !preg_match('~^(product|name|pagename|product_cat|product_brand)=([^&=]+)$~D',$raw,$matches)) return '';
    $slug = rawurldecode($matches[2]);
    if (!preg_match('~^[\pL\pM\pN_-]+$~uD',$slug)) return '';
    return '/?'.$matches[1].'='.rawurlencode($slug);
}

function alias_option(string $key): string { return 'sbd_search_alias_'.hash('sha256',$key); }

function forget_alias(string $old,$object): bool {
    $key = route_key($old);
    if (!$key) return false;
    $option = alias_option($key);
    $record = get_option($option);
    return $record && ($record['target'] ?? '') === reference($object) && delete_option($option);
}

function remember_alias(string $old,$object): bool {
    $key = route_key($old);
    if (!$key || !listed($object) || $key === route_key(object_url($object))) return false;
    $name = alias_option($key);
    $value = ['path'=>$key,'target'=>reference($object)];
    if (get_option($name) === $value) return true;
    if (resolve_url($old)) return false;
    return add_option($name,$value,'',false);
}

add_action('post_updated',static function ($id,$after,$before) {
    if ($before->post_status !== 'publish' || !in_array($before->post_type,POST_TYPES,true) ||
        ($before->post_name === $after->post_name && $before->post_parent === $after->post_parent)) return;
    // Capture before the database update: hierarchical links and Woo products can read the persisted parent/slug.
    $url = $GLOBALS['sbd_search_old_post'][$id] ?? '';
    unset($GLOBALS['sbd_search_old_post'][$id]);
    if ($url) remember_alias($url,$after);
},10,3);
add_action('pre_post_update',static function ($id,$data) {
    $before = get_post($id);
    if (!$before || !in_array($before->post_type,POST_TYPES,true) || $before->post_status !== 'publish') return;
    if (($data['post_name'] ?? $before->post_name) !== $before->post_name || (int)($data['post_parent'] ?? $before->post_parent) !== $before->post_parent) {
        $GLOBALS['sbd_search_old_post'][$id] = object_url($before);
    }
},10,2);
add_action('edit_terms',static function ($id,$taxonomy) {
    if (in_array($taxonomy,TAXONOMIES,true)) $GLOBALS['sbd_search_old_term'][$id] = object_url(get_term($id,$taxonomy));
},10,2);
add_action('edited_term',static function ($id,$tt,$taxonomy) {
    $old = $GLOBALS['sbd_search_old_term'][$id] ?? '';
    unset($GLOBALS['sbd_search_old_term'][$id]);
    if ($old && in_array($taxonomy,TAXONOMIES,true)) {
        $term = get_term($id,$taxonomy);
        if ($old !== object_url($term)) remember_alias($old,$term);
    }
},10,3);

function alias_destination(string $key): string {
    if ($key === '') return '';
    // get_option() caches every missing key. Keep random 404 URLs out of persistent negative caches.
    global $wpdb;
    $stored = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",alias_option($key)));
    if (!is_string($stored)) return '';
    $record = maybe_unserialize($stored);
    if (!is_array($record) || ($record['path'] ?? '') !== $key || !is_string($record['target'] ?? null)) return '';
    $object = target($record['target']);
    if (!listed($object) || meta($object,'canonical')) return '';
    $url = object_url($object);
    return same_origin($url) && route_key($url) !== $key ? $url : '';
}

add_filter('do_redirect_guess_404_permalink','__return_false');
add_filter('old_slug_redirect_url',static function ($url) {
    if (!clean_query($_GET) || !$url) return false;
    $object = resolve_url($url);
    return $object && !meta($object,'canonical') ? $url : false;
});
add_action('template_redirect',static function () {
    if (!is_404() || !in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) return;
    $uri = wp_unslash($_SERVER['REQUEST_URI'] ?? '');
    $home = wp_parse_url(home_url());
    $origin = $home['scheme'].'://'.$home['host'].(isset($home['port']) ? ':'.$home['port'] : '');
    $destination = alias_destination(route_key($origin.$uri));
    if ($destination) {
        wp_safe_redirect($destination,301,'StockifyBD');
        exit;
    }
}, 0);

// Seven aggregate UTC buckets. No paths, query strings, addresses or identifiers are recorded.
add_action('template_redirect',static function () {
    if (!is_404() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') return;
    $slot = 'sbd_search_404_'.gmdate('w');
    $date = gmdate('Y-m-d');
    $bucket = get_transient($slot);
    $count = ($bucket['date'] ?? '') === $date ? (int)$bucket['count'] : 0;
    set_transient($slot,['date'=>$date,'count'=>$count+1],7*DAY_IN_SECONDS);
},PHP_INT_MAX);

require_once __DIR__.'/seo-audit.php';
