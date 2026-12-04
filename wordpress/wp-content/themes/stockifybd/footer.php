</main><footer class="foot"><div class="bar"><a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('/assets/stockify-logo-transparent.png')); ?>" width="700" height="512" alt="StockifyBD home"></a>
<nav aria-label="Footer"><?php if (has_nav_menu('footer')) { wp_nav_menu(['theme_location'=>'footer','depth'=>1,'container'=>false]); }
elseif (function_exists('wc_get_page_permalink')) { ?><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Browse the shop</a><?php } ?></nav></div></footer><?php wp_footer(); ?></body></html>
