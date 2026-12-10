<?php
namespace StockifyBD\Marketing;
defined('ABSPATH') || exit;

function catalog_id(int $product,int $variation=0): string {
    return (string)($variation ?: $product);
}

function catalog_item(int $product,int $variation,int $quantity): array {
    return ['id'=>catalog_id($product,$variation),'quantity'=>$quantity];
}

function selected_variation(\WC_Product_Variable $product,array $selectors): int {
    $attributes=[];
    foreach ($product->get_variation_attributes() as $name=>$options) {
        $key=wc_variation_attribute_name($name);
        $value=isset($selectors[$key]) && is_string($selectors[$key]) ? wc_clean($selectors[$key]) : '';
        if ($value==='' || !in_array($value,$options,true)) return 0;
        $attributes[$key]=$value;
    }
    $variation=$attributes ? \WC_Data_Store::load('product')->find_matching_product_variation($product,$attributes) : 0;
    if (!$variation) return 0;
    $selected=wc_get_product($variation);
    if (!$selected instanceof \WC_Product_Variation || $selected->get_status()!=='publish' || $selected->get_price()==='') return 0;

    // Woo's cart matcher returns the first match. A reporting URL must identify exactly one published child.
    $children=$product->get_children();
    if (count($children)>1) _prime_post_caches($children,false,true);
    foreach ($children as $child_id) {
        if ((int)$child_id===(int)$variation || get_post_status($child_id)!=='publish') continue;
        $sibling=wc_get_product($child_id);
        if (!$sibling instanceof \WC_Product_Variation) continue;
        // An empty variation option means “Any”. All of its fixed choices must match this URL.
        $fixed=array_filter($sibling->get_variation_attributes(),static fn($value)=>$value!=='');
        if (!array_diff_assoc($fixed,$attributes)) return 0;
    }
    return (int)$variation;
}
