<?php
namespace StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

function resolve_url(string $url) {
    if (!same_origin($url)) return null;
    $query = [];
    wp_parse_str((string)wp_parse_url($url,PHP_URL_QUERY),$query);
    if (!clean_query($query)) return null;
    $id = url_to_postid($url);
    $candidates = [];
    if ($id) $candidates[] = get_post($id);
    if ($url === get_post_type_archive_link('product') && wc_get_page_id('shop') > 0) $candidates[] = get_post(wc_get_page_id('shop'));
    $parts = explode('/',trim((string)wp_parse_url($url,PHP_URL_PATH),'/'));
    foreach (TAXONOMIES as $taxonomy) {
        $slug = $query[$taxonomy] ?? end($parts);
        if ($slug) $candidates[] = get_term_by('slug',sanitize_title(rawurldecode($slug)),$taxonomy);
    }
    if (isset($query['product'])) $candidates[] = get_page_by_path(sanitize_title($query['product']),OBJECT,'product');
    foreach ($candidates as $object) {
        if (listed($object) && untrailingslashit(object_url($object)) === untrailingslashit($url)) return $object;
    }
    return null;
}

function fields($object): void {
    $ref = target(meta($object,'canonical'));
    $values = [
        'title'=>['Search title','text',meta($object,'title')],
        'description'=>['Search description','text',meta($object,'description')],
        'canonical'=>['Canonical URL of another public page on this store','url',object_url($ref)],
        'og_title'=>['Social sharing title','text',meta($object,'og_title')],
        'og_description'=>['Social sharing description','text',meta($object,'og_description')],
        'image'=>['Social image attachment ID (Media Library)','number',meta($object,'image')],
        'alias'=>['Previous store URL to redirect here','url',''],
        'remove_alias'=>['Previous URL to remove from this item','url',''],
    ];
    if ($object instanceof \WP_Post && $object->post_type === 'product') {
        $values['source'] = ['Manufacturer specification or manual URL','url',meta($object,'source')];
    }
    wp_nonce_field('sbd_search_'.reference($object),'sbd_search_nonce',false);
    echo '<p>Leave fields empty to use storefront content. Edit the slug in the permalink settings and image alt text in the Media Library.</p>';
    foreach ($values as $key=>[$label,$type,$value]) {
        printf('<p><label>%s<br><input class="widefat" type="%s" name="sbd_search[%s]" value="%s"></label></p>',
            esc_html($label),esc_attr($type),esc_attr($key),esc_attr($value));
    }
    echo '<label><input type="checkbox" name="sbd_search[noindex]" value="1" '.checked(meta($object,'noindex'),'1',false).'> Exclude from search and sitemap</label>';
}

add_action('add_meta_boxes',static function () {
    foreach (POST_TYPES as $type) add_meta_box('sbd-search','Search and sharing',__NAMESPACE__.'\fields',$type,'normal','default');
});
foreach (TAXONOMIES as $taxonomy) {
    add_action($taxonomy.'_edit_form_fields',static function ($term) {
        echo '<tr class="form-field"><th scope="row">Search and sharing</th><td>';
        fields($term);
        echo '</td></tr>';
    });
    add_action('edited_'.$taxonomy,static function ($id) { save_fields(get_term($id)); });
}
add_action('save_post',static function ($id,$post) {
    if (in_array($post->post_type,POST_TYPES,true) && !wp_is_post_autosave($id) && !wp_is_post_revision($id)) save_fields($post);
},10,2);

function put($object,string $field,string $value): void {
    $kind = $object instanceof \WP_Post ? 'post' : 'term';
    $id = $kind === 'post' ? $object->ID : $object->term_id;
    $key = '_sbd_search_'.$field;
    if ($value === '') delete_metadata($kind,$id,$key);
    else update_metadata($kind,$id,$key,wp_slash($value));
}

function field_error(): void {
    set_transient('sbd_search_error_'.get_current_user_id(),1,120);
}
add_action('admin_notices',static function () {
    $key = 'sbd_search_error_'.get_current_user_id();
    if (!get_transient($key)) return;
    delete_transient($key);
    echo '<div class="notice notice-warning"><p>A search field could not be saved. Use an existing public canonical page, a valid media image, an HTTPS source, or an unused previous store URL. Other valid fields were saved.</p></div>';
});

function save_fields($object): void {
    $nonce = $_POST['sbd_search_nonce'] ?? null;
    $raw = $_POST['sbd_search'] ?? null;
    if (!is_array($raw) || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce),'sbd_search_'.reference($object))) return;
    $post = $object instanceof \WP_Post;
    if (!current_user_can($post ? 'edit_post' : 'edit_term',$post ? $object->ID : $object->term_id)) return;
    $data = wp_unslash($raw);
    foreach (['title','description','og_title','og_description','canonical','image','source','alias','remove_alias'] as $key) {
        if (!isset($data[$key]) || !is_string($data[$key])) continue;
        $value = trim($data[$key]);
        if ($key === 'remove_alias') {
            if ($value !== '' && !forget_alias($value,$object)) field_error();
            continue;
        }
        if ($key === 'alias') {
            if ($value !== '' && !remember_alias($value,$object)) field_error();
            continue;
        }
        if ($value !== '' && $key === 'canonical') {
            $other = resolve_url($value);
            if (!$other || meta($other,'canonical')) { field_error(); continue; }
            $value = reference($other) === reference($object) ? '' : reference($other);
        } elseif ($value !== '' && $key === 'image') {
            if (!ctype_digit($value) || !wp_attachment_is_image((int)$value) || get_post_status((int)$value) === 'private') { field_error(); continue; }
        } elseif ($key === 'source') {
            if (!$post || $object->post_type !== 'product') continue;
            if ($value !== '' && (!filter_var($value,FILTER_VALIDATE_URL) || wp_parse_url($value,PHP_URL_SCHEME) !== 'https' ||
                wp_parse_url($value,PHP_URL_USER) !== null || wp_parse_url($value,PHP_URL_PASS) !== null)) { field_error(); continue; }
            $value = esc_url_raw($value,['https']);
        } else {
            $value = mb_substr(sanitize_text_field($value),0,320);
        }
        put($object,$key,$value);
    }
    put($object,'noindex',($data['noindex'] ?? '') === '1' ? '1' : '');
}

add_action('woocommerce_single_product_summary',static function () {
    $url = meta(get_queried_object(),'source');
    if ($url) printf('<p><a href="%s">%s</a></p>',esc_url($url,['https']),esc_html__('Manufacturer specifications','stockifybd-commerce'));
},36);
