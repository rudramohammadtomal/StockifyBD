<?php
// Refresh only unedited local WC-015 previews. A merchant-edited page goes to manual review.
use StockifyBD\Commerce\Pages;

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' ||
    home_url()!=='http://127.0.0.1:8895' || !defined('DB_ENGINE') || DB_ENGINE!=='sqlite' ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) WP_CLI::error('The local SQLite demo is required.');
$mode=$args[0] ?? 'check';
if (!in_array($mode,['check','apply'],true)) WP_CLI::error('Choose check or apply.');
require_once ABSPATH.'wp-admin/includes/post.php';
$original=[
    'about-us'=>'b68dad38a686a8be92704b13a358088004c0ce21cfc9c995b7268f36bf110691',
    'terms-and-conditions'=>'6d5808dfbe644ebe75cb90f193d27f62183d939ae16a6d3351e1d3cab464d3c9',
    'returns-and-refunds'=>'099f670ff292b9c0f43b0e468dd9ccb705b6cac8dd2a34bc5770e8f3f5e0d307',
    'shopping-faq'=>'daf11d834a944943d2d26714a773d38417e8c279d9e6f998279d111cae44347b',
];
$map=(array)get_option(Pages\PAGE_MAP,[]);
$pages=Pages\definitions();
foreach ($original as $slug=>$hash) {
    $id=(int)($map[$slug] ?? 0);
    $page=$id ? get_post($id) : null;
    if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' ||
        get_post_meta($id,'_sbd_store_page',true)!==$slug || get_post_meta($id,'_sbd_local_policy_preview',true)!=='yes') {
        WP_CLI::warning($slug.' skipped: no managed local preview.');
        continue;
    }
    $next=Pages\page_body($pages[$slug]);
    if ($page->post_content===$next) { WP_CLI::log($slug.' already current.'); continue; }
    if (hash('sha256',$page->post_content)!==$hash || wp_check_post_lock($id)) {
        WP_CLI::warning($slug.' skipped: review the editorial copy or active page edit.');
        continue;
    }
    if ($mode==='check') { WP_CLI::log($slug.' ready to update.'); continue; }
    $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$next]),true);
    if (is_wp_error($result) || get_post_field('post_content',$id,'raw')!==$next) WP_CLI::error($slug.' update needs review.');
    WP_CLI::log($slug.' updated.');
}
