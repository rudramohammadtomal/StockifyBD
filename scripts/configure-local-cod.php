<?php
// Explicit local provisioning; never executed by plugin activation.
if (wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== '127.0.0.1' ||
    !is_plugin_active('stockifybd-commerce/stockifybd-commerce.php') || !has_filter('pre_wp_mail')) {
    WP_CLI::error('Expected the guarded local StockifyBD store.');
}
foreach (['cart' => 'Cart', 'checkout' => 'Checkout'] as $key => $title) {
    $option = 'woocommerce_' . $key . '_page_id';
    $id = wc_get_page_id($key);
    $shortcode = '[woocommerce_' . $key . ']';
    if ($id > 0 && has_shortcode(get_post_field('post_content', $id), 'woocommerce_' . $key) &&
        !has_block('woocommerce/' . $key, $id)) continue;
    $slug = 'stockifybd-classic-' . $key;
    $page = get_page_by_path($slug);
    if ($page && ($page->post_content !== $shortcode || $page->post_status !== 'publish')) {
        WP_CLI::error('Existing local page needs review: ' . $slug);
    }
    $new_id = $page ? $page->ID : wp_insert_post(['post_type'=>'page','post_status'=>'publish',
        'post_name'=>$slug,'post_title'=>$title,'post_content'=>$shortcode], true);
    if (is_wp_error($new_id)) WP_CLI::error($new_id->get_error_message());
    add_option('stockifybd_before_classic_' . $key, $id, '', false);
    update_option($option, $new_id);
}
$settings = (array) get_option('woocommerce_cod_settings', []);
$settings['enabled'] = 'yes';
update_option('woocommerce_cod_settings', $settings);
update_option('woocommerce_enable_guest_checkout', 'yes');
