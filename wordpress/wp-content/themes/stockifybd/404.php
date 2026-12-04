<?php
status_header(404);
nocache_headers();
header('X-Robots-Tag: noindex, nofollow');
get_header();
?>
<article class="missing-page"><p class="error-code">404</p><h1>We couldn’t find that page</h1>
<p>The link may have changed. Search by product name, model or SKU, or browse a category below.</p>
<form method="get" action="<?php echo esc_url(home_url('/')); ?>" role="search"><label for="missing-search">Search the shop</label><div><input id="missing-search" name="s" type="search" required><input type="hidden" name="post_type" value="product"><button type="submit">Search</button></div></form>
<?php $categories=taxonomy_exists('product_cat')?get_terms(['taxonomy'=>'product_cat','hide_empty'=>true,'parent'=>0,'number'=>4,'orderby'=>'count','order'=>'DESC']):[];
if (!is_wp_error($categories) && $categories): ?><nav class="error-categories" aria-label="Product categories"><?php foreach ($categories as $cat): $url=get_term_link($cat); if (!is_wp_error($url)): ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($cat->name); ?></a><?php endif; endforeach; ?></nav><?php endif; ?>
<p><a href="<?php echo esc_url(home_url('/')); ?>">Go to homepage</a> <?php if(function_exists('StockifyBD\\Commerce\\Pages\\page_links')) \StockifyBD\Commerce\Pages\page_links(['contact']); ?></p>
</article><?php get_footer(); ?>
