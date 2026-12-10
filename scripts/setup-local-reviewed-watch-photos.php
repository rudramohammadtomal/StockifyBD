<?php
// Only apply reviewed text to the exact photos and gallery order seen locally.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite' || home_url() !== 'http://127.0.0.1:8895' ||
    !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON || !has_filter('pre_http_request') ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) {
    WP_CLI::error('Use the guarded StockifyBD local preview.');
}

$mode = $args[0] ?? 'check';

if (!in_array($mode, ['check', 'apply'], true)) WP_CLI::error('Choose check or apply.');

$collection = $args[1] ?? 'watch';
if (!in_array($collection, ['watch', 'power-bank', 'router'], true)) WP_CLI::error('Unknown photo collection.');
$manifest = json_decode(file_get_contents(__DIR__.'/local-reviewed-'.$collection.'-photos.json'), true, 512, JSON_THROW_ON_ERROR);
$pending = [];
$verified = [];
foreach ($manifest['products'] as $slug => $expected) {
    $post = get_page_by_path($slug, OBJECT, 'product');
    $product = $post ? wc_get_product($post) : false;
    if (!$product || $product->get_status() !== 'publish') WP_CLI::error('Missing product: '.$slug);
    $ids = array_unique(array_filter(array_merge([$product->get_image_id()], $product->get_gallery_image_ids())));
    $actual = [];
    foreach ($ids as $id) {
        if (!isset($verified[$id])) {
            $file = get_attached_file($id);
            $digest = $file && is_file($file) ? hash_file('sha256', $file) : '';
            if (!isset($manifest['photos'][$digest])) WP_CLI::error('Unreviewed photo: '.$slug);
            $alt = $manifest['photos'][$digest];
            $prior = get_post_meta($id, '_wp_attachment_image_alt', true);
            if ($prior === '') $pending[$id] = $alt;
            elseif ($prior !== $alt) WP_CLI::error('Preserve edited photo description: '.$slug);
            $verified[$id] = $digest;
        }
        $actual[] = $verified[$id];
    }
    if ($actual !== $expected) WP_CLI::error('Gallery changed: '.$slug);
}
if ($mode === 'apply') {
    foreach ($pending as $id => $alt) {
        if (get_post_meta($id, '_wp_attachment_image_alt', true) !== '') WP_CLI::error('Photo changed before save: '.$id);
        update_post_meta($id, '_wp_attachment_image_alt', wp_slash($alt));
        if (get_post_meta($id, '_wp_attachment_image_alt', true) !== $alt) WP_CLI::error('Failed to save: '.$id);
    }
}
WP_CLI::success(sprintf('%s %d, already current %d.', $mode === 'apply' ? 'Updated' : 'Ready', count($pending), count($verified)-count($pending)));
