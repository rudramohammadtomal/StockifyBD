<?php
namespace StockifyBD\Commerce\Catalog;
defined('ABSPATH') || exit;
?>
<form class="catalog-form <?php echo $expanded ? 'full-search' : 'quick-search'; ?>" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
<input type="hidden" name="post_type" value="product">
<label class="search-box"><span class="screen-reader-text">Search products by SKU, model or brand</span>
<input type="search" maxlength="120" name="s" list="catalog-names" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="Search by SKU, model or brand"></label>
<datalist id="catalog-names"><?php
foreach (wc_get_products(['limit'=>6,'status'=>'publish','visibility'=>'visible','orderby'=>'date']) as $suggestion) {
    if (get_post_field('post_password', $suggestion->get_id()) !== '') continue;
    foreach ([$suggestion->get_name(),$suggestion->get_sku(),$suggestion->get_meta('_stockifybd_model')] as $choice) {
        if ($choice !== '') printf('<option value="%s"></option>', esc_attr($choice));
    }
}
?></datalist>
<?php if ($expanded) : ?>
<div class="filter-fields">
<?php foreach (['department'=>['Category','product_cat'],'maker'=>['Brand','product_brand']] as $key=>[$label,$taxonomy]) :
$terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>true,'number'=>100]);
if (is_wp_error($terms) || !$terms) continue; ?>
<label><?php echo esc_html($label); ?><select name="<?php echo esc_attr($key); ?>"><option value="">All</option>
<?php foreach ($terms as $term) : ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($term->slug,$values[$key]); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?>
<label>Availability<select name="availability"><?php foreach ([''=>'All','instock'=>'Available to order','outofstock'=>'Out of stock','onbackorder'=>'On backorder'] as $key=>$label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($key,$values['availability']); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
<?php foreach (['price_from'=>'Min ৳','price_to'=>'Max ৳'] as $key=>$label) : ?><label><?php echo esc_html($label); ?><input inputmode="decimal" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($values[$key]); ?>" maxlength="12"></label><?php endforeach; ?>
</div><?php endif; ?>
<button type="submit"><?php echo $expanded ? 'Show results' : 'Search'; ?></button>
<?php if ($expanded && (get_search_query(false) !== '' || array_filter($values,'strlen'))) : ?><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Clear all</a><?php endif; ?>
</form>
