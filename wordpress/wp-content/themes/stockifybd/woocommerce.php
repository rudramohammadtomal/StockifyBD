<?php get_header(); woocommerce_breadcrumb(); ?>
<div class="<?php echo is_product() ? 'product-detail' : 'archive-view'; ?>">
<?php if (!is_product()) : ?><nav class="catalog-links" aria-label="Catalog collections"><?php \StockifyBD\Theme\collection_links('product_cat'); \StockifyBD\Theme\collection_links('product_brand'); ?></nav><?php endif; ?>
<?php if (!is_product()) do_action('stockifybd_catalog_form', true); ?>
<?php woocommerce_content(); ?></div><?php get_footer(); ?>
