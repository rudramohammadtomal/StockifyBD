<?php
use function StockifyBD\Commerce\Pages\provision;

if (!defined('WP_CLI') || !WP_CLI || DB_NAME !== 'stockifybd_hpos_fixture' || !getenv('SBD_LAB_SITE')) {
    throw new RuntimeException('Disposable HPOS fixture required.');
}

function expect_page($ok, string $reason): void {
    if (!$ok) throw new RuntimeException($reason);
}

$collision = wp_insert_post(['post_type'=>'page', 'post_name'=>'about-us', 'post_title'=>'Existing owner page', 'post_status'=>'publish']);
try {
    provision(false);
    throw new RuntimeException('An unrelated page was accepted.');
} catch (RuntimeException $error) {
    expect_page(str_contains($error->getMessage(), 'Existing page needs owner review'), $error->getMessage());
}
expect_page(get_the_title($collision)==='Existing owner page', 'Owner page changed');
wp_update_post(['ID'=>$collision,'post_name'=>'existing-owner-page']);
$first = provision(false);
expect_page(count($first)===7 && count(array_unique($first))===7,'Expected seven distinct pages');
foreach ($first as $id) {
    $page = get_post($id);
    expect_page($page->post_status==='draft' && str_contains($page->post_content,'lang="bn"'), 'Expected bilingual draft');
}
$terms = get_post_field('post_content', $first['terms-and-conditions']);
$returns = get_post_field('post_content', $first['returns-and-refunds']);
expect_page(str_contains($terms, 'within two days of your order') && str_contains($terms, 'আপনার সম্মতি নেব'), 'Availability callback and substitute consent');
expect_page(str_contains($returns, 'within two days of inspection') && str_contains($returns, 'টাকা ফেরত নিতে পারেন'), 'Inspected replacement or refund');
$edited = $first['terms-and-conditions'];
wp_update_post(['ID'=>$edited, 'post_content'=>'Editorial revision']);
expect_page(provision(true)===$first, 'Page identifiers changed');
expect_page(get_post($edited)->post_content==='Editorial revision' && get_post_status($edited)==='draft', 'Editorial revision or publication status changed');
expect_page(get_option('woocommerce_feature_order_attribution_enabled')==='no', 'Optional attribution enabled');
echo "PASS seven editable drafts, owner edit, rerun, slug collision and cookie setting\n";
