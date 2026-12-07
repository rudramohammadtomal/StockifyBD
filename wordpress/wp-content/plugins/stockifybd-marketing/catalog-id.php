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
    if (!$variation || get_post_status($variation)!=='publish') return 0;
    return (int)$variation;
}
