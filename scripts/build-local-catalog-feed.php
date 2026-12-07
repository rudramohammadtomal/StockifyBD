<?php
if (!defined('WP_CLI') || !WP_CLI) exit;
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
try {
    $stats=\StockifyBD\Marketing\Feed\generate();
    WP_CLI::line(wp_json_encode($stats,JSON_UNESCAPED_SLASHES));
} catch (Throwable $error) {
    WP_CLI::error($error->getMessage());
}
