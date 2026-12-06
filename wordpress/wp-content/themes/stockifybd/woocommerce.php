<?php
get_header();
if (is_product()) :
    woocommerce_breadcrumb(['wrap_before'=>'<nav class="woocommerce-breadcrumb product-path" aria-label="Product navigation">', 'before'=>'<span class="path-step">','after'=>'</span>','delimiter'=>'']); ?>
    <div class="product-detail"><?php woocommerce_content(); ?></div>
<?php else :
    $shop = is_shop() && !is_search();
    $title = $shop ? __('Shop all products', 'stockifybd') : woocommerce_page_title(false);
    $feature_id = $shop ? get_post_thumbnail_id((int)get_option('page_on_front')) : 0;
    // The shared toolbar owns sorting/count. Woo still renders notices, cards, pagination and empty results.
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
    add_filter('woocommerce_show_page_title', '__return_false');
    ?>
    <section class="catalog-banner<?php echo $feature_id ? ' with-art' : ''; ?>">
        <div class="catalog-intro">
            <?php woocommerce_breadcrumb(['delimiter'=>' <span aria-hidden="true">/</span> ']); ?>
            <h1><?php echo esc_html($title); ?></h1>
        </div>
        <?php if ($feature_id) : ?><div class="catalog-art" aria-hidden="true"><?php echo wp_get_attachment_image($feature_id,'medium_large',false,['alt'=>'','loading'=>'eager']); ?></div><?php endif; ?>
    </section>
    <div class="catalog-layout">
        <?php do_action('stockifybd_catalog_form', true); ?>
        <div class="catalog-toolbar">
            <?php if (wc_get_loop_prop('total')) { woocommerce_result_count(); woocommerce_catalog_ordering(); } ?>
        </div>
        <div class="archive-view"><?php woocommerce_content(); ?></div>
    </div>
<?php endif; get_footer(); ?>
