<?php
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' ||
    home_url()!=='http://127.0.0.1:8895' || !defined('DB_ENGINE') || DB_ENGINE!=='sqlite') WP_CLI::error('Local demo required.');
$id=(int)get_option('page_on_front');
$page=$id ? get_post($id) : null;
if (!$page || $page->post_type!=='page' || !get_post_meta($id,'_stockifybd_seeded_home',true)) WP_CLI::error('Managed demo homepage required.');
$old='[products limit="6" columns="3" orderby="date" order="ASC"]';
$new='[stockifybd_home_collection skus="T29" categories="smart-watch,smartwatches"]';
if (has_shortcode($page->post_content,'stockifybd_home_collection')) { WP_CLI::success('Collection already installed.'); return; }
if (substr_count($page->post_content,$old)!==1) WP_CLI::error('Existing collection was edited. Review it in the homepage editor.');
$result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>str_replace($old,$new,$page->post_content)]),true);
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
WP_CLI::success('Updated the existing homepage collection.');
