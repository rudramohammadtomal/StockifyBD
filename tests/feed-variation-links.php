<?php
// Read each emitted variation URL and compare it with the storefront's ViewContent identity.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' ||
    home_url()!=='http://127.0.0.1:8895' || !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) WP_CLI::error('Local demo required.');
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/meta-mock.php';
$reader=new XMLReader();
if (!$reader->open(\StockifyBD\Marketing\Feed\local_directory().'/stockifybd-catalog.xml',null,LIBXML_NONET)) {
    WP_CLI::error('Generate the private local catalog first.');
}
$tested=0;
$original=$_GET;
try {
    while ($reader->read()) {
        if ($reader->nodeType!==XMLReader::ELEMENT || $reader->name!=='item') continue;
        $row=simplexml_load_string($reader->readOuterXml(),SimpleXMLElement::class,LIBXML_NONET)->children('http://base.google.com/ns/1.0');
        if (!isset($row->item_group_id)) continue;
        $id=(int)$row->id;
        $group=wc_get_product((int)$row->item_group_id);
        $url=(string)$row->link;
        parse_str((string)wp_parse_url($url,PHP_URL_QUERY),$params);
        $selectors=array_filter(array_keys($params),static fn($key)=>str_starts_with((string)$key,'attribute_'));
        $_GET=wp_slash($params);
        if (!$group instanceof WC_Product_Variable || remove_query_arg($selectors,$url)!==$group->get_permalink() ||
            \StockifyBD\Marketing\product_view($group)!==['content_type'=>'product','content_ids'=>[(string)$id]]) {
            WP_CLI::error('Landing URL does not identify variation '.$id.'.');
        }
        if (++$tested%128===0) wp_cache_flush_runtime();
    }
} finally {
    $reader->close();
    $_GET=$original;
}
if (!$tested) WP_CLI::error('No catalog variations were verified.');
WP_CLI::success($tested.' variation URLs matched their parent pages and exact ViewContent IDs.');
