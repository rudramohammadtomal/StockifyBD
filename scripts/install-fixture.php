<?php
// Only invoked by the offline harness with a marked, project-local lab directory.
if (PHP_SAPI !== 'cli' || empty($argv[1]) || !is_file($argv[1] . '/fixture-marker')) {
    exit(1);
}
$lab = realpath($argv[1]);
if (!$lab || dirname($lab) !== realpath(__DIR__ . '/../.local') ||
    trim(file_get_contents($lab . '/fixture-marker')) !== 'stockifybd-wc002-offline-v1') {
    exit(1);
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8896';
$_SERVER['REQUEST_URI'] = '/';
define('WP_INSTALLING', true);
require $lab . '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) {
    wp_install('StockifyBD-Lab', 'fixture', 'fixture@example.invalid', false, '', bin2hex(random_bytes(32)));
    if (!is_blog_installed()) exit(1);
}
