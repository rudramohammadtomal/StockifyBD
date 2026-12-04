<?php
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895') WP_CLI::error('Local StockifyBD demo only.');
$map = [
    '101'=>['SBD-MAX-01','অ্যাপল আপেল এয়ারপডস এয়ারপডস ম্যাক্স হেডফোন headphone headphones'],
    '103'=>['SBD-MINI-02','অ্যাপল আপেল হোমপড মিনি স্পিকার speaker'],
    '108'=>['SBD-CASE-12','অ্যাপল আপেল আইফোন ১২ সিলিকন কেস ফোন কাভার cover']
];
foreach ($map as $suffix=>[$model,$aliases]) {
    $product=wc_get_product(wc_get_product_id_by_sku('STOCKIFY-DEMO-'.$suffix));
    if (!$product) WP_CLI::error('Missing synthetic demo SKU '.$suffix);
    foreach (['_stockifybd_model'=>$model,'_stockifybd_aliases'=>$aliases] as $key=>$value) {
        if (!$product->meta_exists($key)) $product->update_meta_data($key, \StockifyBD\Commerce\Catalog\normalize($value));
    }
    $product->save();
}
WP_CLI::success('Three local demo search records verified.');
