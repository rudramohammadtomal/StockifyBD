<?php
/** StockifyBD account overview. WooCommerce myaccount/dashboard.php version 4.4.0. */
defined('ABSPATH') || exit;
?>
<section class="account-overview">
<h2><?php echo esc_html(sprintf(__('Welcome, %s','stockifybd'),$current_user->display_name)); ?></h2>
<p>Choose what you’d like to do.</p>
<div class="account-actions">
<?php $descriptions=['orders'=>'See purchases and order updates.','edit-address'=>'Update delivery and billing details.','edit-account'=>'Change your name, email or password.','downloads'=>'Find files from your purchases.'];
foreach (wc_get_account_menu_items() as $key=>$label) {
    if (in_array($key,['dashboard','customer-logout'],true)) continue;
    ?><a href="<?php echo esc_url(wc_get_account_endpoint_url($key)); ?>"><strong><?php echo esc_html($label); ?></strong><?php if (isset($descriptions[$key])) : ?><small><?php echo esc_html($descriptions[$key]); ?></small><?php endif; ?></a><?php
} ?>
<a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>"><strong>Continue shopping</strong><small>Browse the product catalog.</small></a>
</div></section>
<?php
do_action('woocommerce_account_dashboard');
do_action('woocommerce_before_my_account');
do_action('woocommerce_after_my_account');
