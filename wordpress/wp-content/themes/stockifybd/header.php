<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="mast"><div class="bar"><a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('/assets/stockify-logo-transparent.png')); ?>" width="700" height="512" alt="StockifyBD home"></a>
<?php if (function_exists('wc_get_page_permalink')) : ?>
<?php if (!is_shop() && !is_product_taxonomy() && !is_search()) do_action('stockifybd_catalog_form', false); ?>
<nav class="utilities" aria-label="Customer"><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">My account</a><a class="cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart</a></nav>
<?php endif; ?></div>
<nav class="collections" aria-label="Shop departments"><div class="bar">
<?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary', 'container'=>false, 'depth'=>1]); }
elseif (function_exists('wc_get_page_permalink')) { ?>
<a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop all</a>
<?php \StockifyBD\Theme\collection_links('product_cat'); } ?>
</div></nav></header><main id="main" class="content">
