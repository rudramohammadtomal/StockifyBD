<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
<article><header><h1><?php the_title(); ?></h1>
<p><?php echo esc_html(get_the_author()); ?> · <?php esc_html_e('Updated','stockifybd'); ?>
<time datetime="<?php echo esc_attr(get_the_modified_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></p>
</header><?php the_content(); ?></article>
<?php endwhile; get_footer(); ?>
