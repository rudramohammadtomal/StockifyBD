<?php
if (!get_post_meta(get_queried_object_id(),'_sbd_store_page',true)) { require get_theme_file_path('/index.php'); return; }
get_header();
while (have_posts()) : the_post(); ?>
<article class="info-page">
<header><h1><?php the_title(); ?></h1>
<?php if (get_post_meta(get_the_ID(),'_sbd_local_policy_preview',true)==='yes' && in_array(get_post_meta(get_the_ID(),'_sbd_store_page',true),['cookie-policy','terms-and-conditions','returns-and-refunds'],true)): ?>
<p class="review-note">Local policy preview · pending final publication approval</p><?php endif; ?></header>
<?php the_content(); ?></article>
<?php endwhile; get_footer(); ?>
