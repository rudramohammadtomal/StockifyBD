<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="mast"><div class="bar"><a class="brand" href="<?php echo esc_url(home_url('/')); ?>">StockifyBD<span>.</span></a>
<?php if (function_exists('wc_get_page_permalink')) : ?><nav aria-label="Store"><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop</a><a href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart</a><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Account</a></nav><?php endif; ?></div></header>
<main id="main" class="content">