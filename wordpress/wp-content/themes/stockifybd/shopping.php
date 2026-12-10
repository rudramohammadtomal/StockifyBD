<?php
namespace StockifyBD\Theme;

defined('ABSPATH') || exit;
add_action('after_setup_theme',static function () { register_nav_menu('browse',__('Browse dropdown','stockifybd')); });
add_action('wp_enqueue_scripts',static function () {
    wp_enqueue_script('sbd-shopping',get_theme_file_uri('/assets/shopping.js'),[],filemtime(get_theme_file_path('/assets/shopping.js')),['strategy'=>'defer','in_footer'=>true]);
});

function browse_menu(bool $hero=false): void {
    ?>
    <details class="browse-menu<?php if ($hero) echo ' hero-browse'; ?>"><summary><?php echo $hero?'Browse products':'Browse'; ?></summary>
    <div class="browse-links"><a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>">Shop</a>
    <?php if (has_nav_menu('browse')) wp_nav_menu(['theme_location'=>'browse','container'=>false,'depth'=>1,'items_wrap'=>'<ul>%3$s</ul>']);
    $categories=get_terms(['taxonomy'=>'product_cat','hide_empty'=>true,'meta_key'=>'_sbd_browse','meta_value'=>'1','update_term_meta_cache'=>false]);
    if (!is_wp_error($categories)) foreach ($categories as $category) {
        $url=get_term_link($category);
        if (!is_wp_error($url)) printf('<a href="%s">%s</a>',esc_url($url),esc_html($category->name));
    } ?></div></details><?php
}

add_filter('woocommerce_account_menu_items',static function ($items) {
    foreach (['dashboard'=>'Overview','orders'=>'My orders','edit-address'=>'Addresses','edit-account'=>'Profile & password'] as $k=>$v) {
        if (isset($items[$k])) $items[$k]=$v;
    }
    return $items;
});
add_action('woocommerce_before_customer_login_form',static function () {
    echo '<p class="account-intro">Sign in to see your orders, update a delivery address or change your password.</p>';
});
add_action('woocommerce_after_customer_login_form',static function () {
    echo '<nav class="guest-actions" aria-label="Guest shopping"><a href="'.esc_url(get_post_type_archive_link('product')).'">Continue shopping</a>';
    do_action('stockifybd_tracking_navigation');
    echo '</nav>';
});

add_filter('woocommerce_gallery_image_html_attachment_image_params',static function ($attrs,$id,$size,$main) {
    if ($main && is_product() && trim((string)get_post_meta($id,'_wp_attachment_image_alt',true))==='') {
        $attrs['alt']=get_the_title(get_queried_object_id());
    }
    return $attrs;
},20,4);
