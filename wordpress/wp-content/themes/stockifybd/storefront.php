<?php
get_header();
$featured = wc_get_product(wc_get_product_id_by_sku('STOCKIFY-DEMO-101'));
if ($featured && $featured->is_visible() && $featured->get_image_id()) :
?>
<section class="spotlight" aria-labelledby="spot-title">
    <div class="spot-copy">
        <p class="kicker"><i aria-hidden="true"></i> In the spotlight</p>
        <h1 id="spot-title"><?php echo esc_html(explode(' · ', $featured->get_name())[0]); ?></h1>
        <p class="spot-price"><?php echo wp_kses_post($featured->get_price_html()); ?></p>
        <a class="spot-link" href="<?php echo esc_url($featured->get_permalink()); ?>">View headphones</a>
    </div>
    <div class="spot-art"><?php echo $featured->get_image('large', ['loading'=>'eager','fetchpriority'=>'high','alt'=>'']); ?></div>
</section>
<?php endif; ?>
<section class="catalog" id="collection" aria-labelledby="collection-title">
<header class="catalog-head"><h2 id="collection-title">Shop the collection</h2>
<?php if (woocommerce_product_loop()) : ?><span><?php echo esc_html(sprintf(_n('%s product','%s products',wc_get_loop_prop('total'),'stockifybd'), number_format_i18n(wc_get_loop_prop('total')))); ?></span><?php endif; ?></header>
<?php woocommerce_output_all_notices(); ?>
<?php if (woocommerce_product_loop()) : ?>
<div class="tiles">
<?php while (have_posts()) : the_post();
    $item = wc_get_product(get_the_ID());
    if (!$item || !$item->is_visible()) continue;
    $parts = explode(' · ', $item->get_name(), 2);
?>
<article class="tile">
<a class="tile-link" href="<?php echo esc_url($item->get_permalink()); ?>">
<div class="tile-art"><?php echo $item->get_image('woocommerce_thumbnail', ['alt'=>'']); ?></div>
<h3><?php echo esc_html($parts[0]); ?></h3></a>
<?php if (isset($parts[1])) : ?><p class="finish"><?php echo esc_html($parts[1]); ?></p><?php endif; ?>
<div class="tile-price"><?php echo wp_kses_post($item->get_price_html()); ?></div>
</article>
<?php endwhile; ?></div><?php woocommerce_pagination(); ?>
<?php else : ?><p>Our collection will be available soon.</p><?php endif; ?>
</section>
<?php get_footer(); ?>