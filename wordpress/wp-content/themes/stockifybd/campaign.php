<?php
/**
 * Template Name: Product campaign
 * Template Post Type: page
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); ?>
<article class="info-page campaign-page">
<header><h1><?php the_title(); ?></h1></header>
<?php the_content(); ?>
</article>
<?php endwhile;
get_footer();
