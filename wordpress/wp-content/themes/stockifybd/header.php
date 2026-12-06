<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php $checkout_header = function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url(); ?>
<header class="mast<?php echo $checkout_header ? ' checkout-mast' : ''; ?>"><div class="bar">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('/assets/stockify-logo-transparent.png')); ?>" width="700" height="512" alt="StockifyBD home"></a>
<?php if ($checkout_header) : ?>
<nav aria-label="Cart"><a class="return-to-cart" href="<?php echo esc_url(wc_get_cart_url()); ?>"><span aria-hidden="true">←</span> Back to cart</a></nav>
<?php elseif (function_exists('wc_get_page_permalink')) : ?>
<nav class="shop-nav" aria-label="Browse"><?php \StockifyBD\Theme\browse_menu(); ?><?php do_action('stockifybd_tracking_navigation'); ?></nav>
<?php do_action('stockifybd_catalog_form', false); ?>
<nav class="utilities" aria-label="Customer">
<a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="My account"><span class="account-icon" aria-hidden="true"></span><span class="account-text">My account</span></a>
<a class="cart-link" data-count="<?php echo esc_url(\WC_AJAX::get_endpoint('sbd_cart_quantity')); ?>" href="<?php echo esc_url(wc_get_cart_url()); ?>"><span class="bag-icon" aria-hidden="true"></span><span class="cart-word">Cart</span><?php echo \StockifyBD\Commerce\Shopping\badge(); ?></a>
</nav><?php endif; ?></div>
<?php if (!$checkout_header && has_nav_menu('primary')) : ?><nav class="collections" aria-label="Store navigation"><div class="bar"><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1]); ?></div></nav><?php endif; ?>
</header><main id="main" class="content">
