<?php
namespace StockifyBD\Marketing;
defined('ABSPATH') || exit;

function catalog_id(int $product,int $variation=0): string {
    return (string)($variation ?: $product);
}

function catalog_item(int $product,int $variation,int $quantity): array {
    return ['id'=>catalog_id($product,$variation),'quantity'=>$quantity];
}
