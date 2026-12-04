<?php
namespace StockifyBD\Commerce\Catalog;

defined('ABSPATH') || exit;

function normalize(string $value): string {
    $value = strtr($value, array_combine(preg_split('//u', '০১২৩৪৫৬৭৮৯', -1, PREG_SPLIT_NO_EMPTY), str_split('0123456789')));
    $value = str_replace(["\u{200C}", "\u{200D}"], '', $value);
    if (class_exists(\Normalizer::class)) {
        $value = \Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value;
    }
    return trim(preg_replace('/\s+/u', ' ', mb_strtolower($value)));
}

function field(string $name): string {
    $raw = $_GET[$name] ?? '';
    if (!is_string($raw)) return '';
    $raw = wp_unslash($raw);
    // WordPress stores some non-Latin term slugs as percent escapes, which text sanitization strips.
    if (in_array($name, ['department', 'maker'], true)) $raw = rawurldecode($raw);
    return sanitize_text_field($raw);
}

function catalog_query(\WP_Query $query): bool {
    return !is_admin() && $query->is_main_query() && ($query->is_post_type_archive('product') ||
        $query->is_tax(['product_cat','product_brand']) || $query->get('post_type') === 'product' && $query->is_search());
}

add_action('woocommerce_product_options_general_product_data', static function () {
    woocommerce_wp_text_input(['id'=>'_stockifybd_model','label'=>__('Model identifier','stockifybd-commerce')]);
    woocommerce_wp_textarea_input(['id'=>'_stockifybd_aliases','label'=>__('Search aliases','stockifybd-commerce'),
        'description'=>__('Enter alternative spellings, Bangla names and transliterations.','stockifybd-commerce')]);
});
add_action('woocommerce_admin_process_product_object', static function ($product) {
    // Woo checks product-edit capabilities and its meta-box nonce before invoking this hook.
    foreach (['_stockifybd_model','_stockifybd_aliases'] as $key) {
        if (isset($_POST[$key]) && is_string($_POST[$key])) {
            $product->update_meta_data($key, normalize(sanitize_text_field(wp_unslash($_POST[$key]))));
        }
    }
});

add_filter('posts_search', static function ($search, $query) {
    if (!catalog_query($query) || !$query->is_search()) return $search;
    global $wpdb;
    $phrase = normalize((string)$query->get('s'));
    if ($phrase === '') return $search;
    $words = explode(' ', $phrase);
    if (count($words) > 10 || mb_strlen($phrase) > 120) return ' AND 1=0 ';
    $id = "{$wpdb->posts}.ID";
    $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
    $conditions = [];
    foreach ($words as $word) {
        $like = '%' . $wpdb->esc_like($word) . '%';
        $conditions[] = $wpdb->prepare("({$wpdb->posts}.post_title LIKE %s
            OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s
            OR EXISTS (SELECT 1 FROM $lookup lu WHERE lu.product_id=$id AND lu.sku LIKE %s)
            OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id=$id
                AND pm.meta_key IN ('_stockifybd_model','_stockifybd_aliases') AND pm.meta_value LIKE %s)
            OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} rel
                JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=rel.term_taxonomy_id
                JOIN {$wpdb->terms} t ON t.term_id=tt.term_id
                WHERE rel.object_id=$id AND tt.taxonomy='product_brand' AND t.name LIKE %s))", $like,$like,$like,$like,$like,$like);
    }
    $match = implode(' AND ', $conditions);
    if ($query->get('stockifybd_variation_parent')) {
        $match = '(' . $match . $wpdb->prepare(" OR $id=%d)", $query->get('stockifybd_variation_parent'));
    }
    return ' AND ' . $match . (is_user_logged_in() ? '' : " AND {$wpdb->posts}.post_password='' ");
}, 15, 2);

function filters(): array {
    return [
        'department'=>sanitize_title(field('department')), 'maker'=>sanitize_title(field('maker')),
        'availability'=>field('availability'), 'price_from'=>normalize(field('price_from')), 'price_to'=>normalize(field('price_to'))
    ];
}

add_action('pre_get_posts', static function ($query) {
    if (!catalog_query($query)) return;
    if ($query->is_search() && is_string($query->get('s'))) {
        $sku = normalize($query->get('s'));
        if ($sku !== '' && mb_strlen($sku) <= 120) {
            $exact_id = wc_get_product_id_by_sku($sku);
            $exact = $exact_id ? wc_get_product($exact_id) : false;
            if ($exact && $exact->is_type('variation') && $exact->get_status() === 'publish') {
                $query->set('stockifybd_variation_parent', $exact->get_parent_id());
            }
        }
    }
    $values = filters();
    $terms = [];
    foreach (['department'=>'product_cat','maker'=>'product_brand'] as $key=>$tax) {
        if ($values[$key] !== '') $terms[] = ['taxonomy'=>$tax,'field'=>'slug','terms'=>[$values[$key]]];
    }
    if ($terms) {
        $existing = $query->get('tax_query');
        if ($existing) $terms[] = $existing;
        $query->set('tax_query', $terms);
    }
}, 30);

add_filter('posts_clauses', static function ($clauses,$query) {
    if (!catalog_query($query)) return $clauses;
    global $wpdb;
    $v = filters();
    $phrase = normalize((string)$query->get('s'));
    $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
    $id = "{$wpdb->posts}.ID";
    if ($phrase !== '' && field('orderby') === '') {
        $rank = $wpdb->prepare("CASE WHEN EXISTS (SELECT 1 FROM $lookup l WHERE l.product_id=$id AND LOWER(l.sku)=%s)
            OR $id=%d OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=$id AND m.meta_key='_stockifybd_model' AND m.meta_value=%s)
            THEN 0 ELSE 1 END", $phrase,(int)$query->get('stockifybd_variation_parent'),$phrase);
        $clauses['orderby'] = $rank . ', ' . ($clauses['orderby'] ?: "$id DESC");
    }
    $limits = [];
    foreach (['price_from'=>'max_price >=','price_to'=>'min_price <='] as $key=>$expr) {
        if ($v[$key] === '') continue;
        if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D',$v[$key])) { $limits[]='1=0'; continue; }
        $limits[] = $wpdb->prepare("l.$expr %f", (float)$v[$key]);
    }
    if ($v['price_from'] !== '' && $v['price_to'] !== '' && (float)$v['price_from'] > (float)$v['price_to']) $limits[]='1=0';
    if ($v['availability'] !== '') {
        $limits[] = in_array($v['availability'], ['instock','outofstock','onbackorder'], true)
            ? $wpdb->prepare('l.stock_status=%s',$v['availability']) : '1=0';
    }
    if ($limits) $clauses['where'] .= " AND EXISTS (SELECT 1 FROM $lookup l WHERE l.product_id=$id AND " . implode(' AND ',$limits) . ')';
    return $clauses;
}, 30, 2);

add_filter('woocommerce_redirect_single_search_result','__return_false');
add_filter('wp_robots', static function ($robots) {
    if (catalog_query($GLOBALS['wp_query']) && (is_search() || array_filter(filters(), 'strlen'))) {
        unset($robots['index']);
        $robots['noindex'] = true;
    }
    return $robots;
});

add_action('stockifybd_catalog_form', static function (bool $expanded = false) {
    $values = filters();
    if (is_tax('product_cat') && !$values['department']) $values['department'] = get_queried_object()->slug;
    if (is_tax('product_brand') && !$values['maker']) $values['maker'] = get_queried_object()->slug;
    require __DIR__ . '/catalog-form.php';
});

add_filter('request', static function (array $vars): array {
    if (($vars['post_type'] ?? '') === 'product' && isset($vars['s']) && $vars['s'] === '') unset($vars['s']);
    return $vars;
});

add_action('woocommerce_no_products_found', static function () {
    if (is_search() || array_filter(filters(), 'strlen')) {
        printf('<p>Try another spelling or SKU, or <a href="%s">browse all products</a>.</p>', esc_url(wc_get_page_permalink('shop')));
    }
}, 15);
