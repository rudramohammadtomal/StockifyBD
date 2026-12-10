<?php
// Apply visually reviewed primary-photo descriptions only to the local catalog.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite' || home_url() !== 'http://127.0.0.1:8895' ||
    !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON || !has_filter('pre_http_request') ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) {
    WP_CLI::error('Use the guarded StockifyBD local preview.');
}
$mode = $args[0] ?? 'check';
if (!in_array($mode, ['check', 'apply'], true)) WP_CLI::error('Choose check or apply.');
$rows = json_decode(file_get_contents(__DIR__.'/local-reviewed-primary-alt.json'), true, 512, JSON_THROW_ON_ERROR);
$pending = [];
$current = 0;
foreach ($rows as $row) {
    $post = get_page_by_path($row['product'], OBJECT, 'product');
    $product = $post ? wc_get_product($post) : false;
    $id = $product ? $product->get_image_id() : 0;
    $file = $id ? get_attached_file($id) : false;
    if (!$file || !is_file($file) || hash_file('sha256', $file) !== $row['sha256']) {
        WP_CLI::error('Primary photo changed for '.$row['product']);
    }
    $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
    if ($alt === $row['alt']) {
        ++$current;
    } elseif ($alt === '') {
        $pending[$id] = $row['alt'];
    } else {
        WP_CLI::error('Preserve the edited description for '.$row['product']);
    }
}
if ($mode === 'apply') {
    foreach ($pending as $id => $alt) {
        update_post_meta($id, '_wp_attachment_image_alt', wp_slash($alt));
        if (get_post_meta($id, '_wp_attachment_image_alt', true) !== $alt) {
            WP_CLI::error('Could not save attachment '.$id);
        }
    }
}
WP_CLI::success(sprintf('%s %d, already current %d.', $mode === 'apply' ? 'Updated' : 'Ready', count($pending), $current));
