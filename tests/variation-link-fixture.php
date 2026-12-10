<?php
use StockifyBD\Marketing as Marketing;
use StockifyBD\Marketing\Feed;

$marker = dirname(ABSPATH).'/fixture-marker';
if (!defined('WP_CLI') || !WP_CLI || DB_NAME !== 'stockifybd_hpos_fixture' || wp_get_environment_type() !== 'local' ||
    realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    !is_file($marker) || trim(file_get_contents($marker)) !== 'stockifybd-wc002-offline-v1') WP_CLI::error('Marked offline fixture required.');

require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/meta-mock.php';

$parent = new WC_Product_Variable();
$parent->set_name('Synthetic cable length');
$parent->set_description('Synthetic choices for the reporting test.');
$length = new WC_Product_Attribute();
$length->set_name('Length');
$length->set_options(['Short','Long']);
$length->set_variation(true);
$parent->set_attributes([$length]);
$parent->save();

function add_length($parent, $value, $price) {
    $child = new WC_Product_Variation();
    $child->set_parent_id($parent->get_id());
    $child->set_attributes(['length'=>$value]);
    $child->set_regular_price($price);
    $child->save();
    return $child;
}
function check_selection($parent, string $value, int $expected): void {
    $parent = wc_get_product($parent->get_id());
    $_GET = $value === '' ? [] : ['attribute_length'=>$value];
    $actual = Marketing\product_view($parent);
    $wanted = ['content_type'=>$expected ? 'product' : 'product_group','content_ids'=>[(string)($expected ?: $parent->get_id())]];
    if ($actual !== $wanted) WP_CLI::error("Variation view disagrees with expected identity for '$value'.");
}
$short = add_length($parent,'Short','100');
$long = add_length($parent,'Long','130');
$original = $_GET;
try {
    check_selection($parent,'',0);
    check_selection($parent,'Short',$short->get_id());
    check_selection($parent,'Long',$long->get_id());
    check_selection($parent,'Unknown',0);
    $any = add_length($parent,'','140');
    check_selection($parent,'Short',0);
    check_selection($parent,'Long',0);
    if (Feed\row($short)!=='variation_link_selects_other_or_group') WP_CLI::error('Ambiguous variation got through the link check.');
    $any->set_status('private');
    $any->save();
    check_selection($parent,'Short',$short->get_id());
    $duplicate = add_length($parent,'Short','120');
    check_selection($parent,'Short',0);
    check_selection($parent,'Long',$long->get_id());
    $short->set_status('private');
    $short->save();
    check_selection($parent,'Short',$duplicate->get_id());
    $long->set_regular_price('');
    $long->set_price('');
    $long->save();
    check_selection($parent,'Long',0);
    $finish = new WC_Product_Attribute();
    $finish->set_name('Finish');
    $finish->set_options(['Matte']);
    $finish->set_variation(true);
    $parent->set_attributes([$length,$finish]);
    $parent->save();
    $duplicate->set_attributes(['length'=>'Short','finish'=>'Matte']);
    $duplicate->save();
    check_selection($parent,'Short',0);
    $selection = ['attribute_length'=>'Short','attribute_finish'=>'Matte'];
    if (Marketing\selected_variation(wc_get_product($parent->get_id()),$selection)!==$duplicate->get_id()) {
        WP_CLI::error('Complete two-option selection should identify the exact variation.');
    }
    WP_CLI::success('Exact, partial, wildcard, duplicate, private sibling, and unpriced selections agree with the catalog and mock view rules.');
} finally {
    $_GET = $original;
}
