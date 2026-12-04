<?php
if (!is_page()) { require get_theme_file_path('index.php'); return; }
get_header();
while (have_posts()) : the_post(); ?>
<section class="feature<?php echo has_post_thumbnail() ? '' : ' text-only'; ?>">
<div class="feature-copy"><h1><?php the_title(); ?></h1>
<?php if (has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
<?php if (function_exists('wc_get_page_permalink')) : ?><a class="shop-button" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop the collection</a><?php endif; ?></div>
<?php if (has_post_thumbnail()) : ?><div class="feature-art"><?php the_post_thumbnail('large', ['loading'=>'eager','fetchpriority'=>'high','sizes'=>'(max-width: 760px) 46vw, (max-width: 1250px) 45vw, 560px']); ?></div><?php endif; ?>
</section><div class="home-blocks"><?php the_content(); ?></div>
<?php endwhile; get_footer(); ?>
