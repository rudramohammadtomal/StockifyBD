<?php
namespace StockifyBD\Commerce\Catalog;
defined('ABSPATH') || exit;

$selection = array_filter($values, 'strlen');
$term_fields = ['department'=>['Category','product_cat'], 'maker'=>['Brand','product_brand']];
$availability = [''=>'Any availability','instock'=>'Available to order','outofstock'=>'Out of stock','onbackorder'=>'On backorder'];
$search = get_search_query(false);
$sort = field('orderby');
if (!$expanded) : ?>
<form class="catalog-form quick-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <input type="hidden" name="post_type" value="product">
    <?php if (is_shop() || is_product_taxonomy() || is_search()) :
        foreach ($selection as $name=>$value) : ?>
        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
    <?php endforeach; if ($sort !== '') : ?><input type="hidden" name="orderby" value="<?php echo esc_attr($sort); ?>"><?php endif; endif; ?>
    <label class="search-box"><span class="screen-reader-text">Search products by SKU, model or brand</span>
    <input type="search" name="s" maxlength="120" list="catalog-names" value="<?php echo esc_attr($search); ?>" placeholder="Search products, brands or SKUs"></label>
    <button type="submit" aria-label="Search products"><span class="dashicons dashicons-search" aria-hidden="true"></span></button>
    <datalist id="catalog-names"><?php
    foreach (wc_get_products(['limit'=>6,'status'=>'publish','visibility'=>'visible','orderby'=>'date']) as $p) {
        if (get_post_field('post_password',$p->get_id()) !== '') continue;
        foreach ([$p->get_name(),$p->get_sku(),$p->get_meta('_stockifybd_model')] as $text) {
            if ($text !== '') printf('<option value="%s"></option>', esc_attr($text));
        }
    }
    ?></datalist>
</form>
<?php return; endif;
$labels = [];
?>
<details class="filter-panel">
    <summary><span class="dashicons dashicons-filter" aria-hidden="true"></span>Filters<?php if ($selection) : ?><span class="filter-count"><?php echo count($selection); ?></span><?php endif; ?><span class="filter-chevron" aria-hidden="true"></span></summary>
    <div class="filter-content">
        <div class="sheet-heading"><h2 id="filter-heading">Filters</h2><button type="button" data-close-filters aria-label="Close filters">×</button></div>
        <form class="catalog-form full-search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input type="hidden" name="post_type" value="product">
            <?php if ($search !== '') : ?><input type="hidden" name="s" value="<?php echo esc_attr($search); ?>"><?php endif; ?>
            <?php if ($sort !== '') : ?><input type="hidden" name="orderby" value="<?php echo esc_attr($sort); ?>"><?php endif; ?>
            <?php foreach ($term_fields as $key=>[$label,$taxonomy]) :
                $terms = get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>true,'update_term_meta_cache'=>false,'orderby'=>'name']);
                if (is_wp_error($terms) || !$terms) continue; ?>
                <label class="facet"><?php echo esc_html($label); ?>
                    <select name="<?php echo esc_attr($key); ?>"><option value=""><?php echo $key==='department' ? 'All categories' : 'All brands'; ?></option>
                    <?php foreach ($terms as $term) :
                        if ($term->slug === $values[$key]) $labels[$key] = $term->name; ?>
                        <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($term->slug,$values[$key]); ?>><?php echo esc_html($term->name); ?></option>
                    <?php endforeach; ?></select>
                </label>
            <?php endforeach; ?>
            <fieldset class="facet price-facet"><legend>Price range <span>(৳)</span></legend>
                <div class="price-pair">
                <?php foreach (['price_from'=>'Min','price_to'=>'Max'] as $key=>$label) : ?>
                    <label><?php echo esc_html($label); ?><input inputmode="decimal" placeholder="<?php echo $key==='price_from' ? '0' : 'Any'; ?>" name="<?php echo esc_attr($key); ?>" maxlength="12" value="<?php echo esc_attr($values[$key]); ?>"></label>
                <?php endforeach; ?></div>
            </fieldset>
            <label class="facet">Availability<select name="availability">
            <?php foreach ($availability as $key=>$label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($key,$values['availability']); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
            </select></label>
            <button class="apply-filters" type="submit">Apply filters <span aria-hidden="true">→</span></button>
        </form>
    </div>
</details>
<dialog class="filter-sheet" aria-label="Shop filters"></dialog>
<?php if ($selection || $search !== '') :
    $labels += ['price_from'=>'From ৳'.$values['price_from'], 'price_to'=>'Up to ৳'.$values['price_to'], 'availability'=>$availability[$values['availability']] ?? $values['availability']];
    $args = ['post_type'=>'product'] + $selection;
    if ($search !== '') { $args['s']=$search; $labels['s']=$search; }
    if ($sort !== '') $args['orderby']=$sort; ?>
    <nav class="active-filters" aria-label="Applied filters">
    <?php foreach (array_keys($selection + ($search !== '' ? ['s'=>$search] : [])) as $key) :
        $label = $labels[$key] ?? $args[$key];
        $remaining = $args;
        unset($remaining[$key]); ?>
        <a href="<?php echo esc_url(add_query_arg(urlencode_deep($remaining),home_url('/'))); ?>" aria-label="<?php echo esc_attr('Remove '.$label); ?>"><?php echo esc_html($label); ?><span aria-hidden="true">×</span></a>
    <?php endforeach; ?><a class="clear-filters" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Clear all</a>
    </nav>
<?php endif; ?>
