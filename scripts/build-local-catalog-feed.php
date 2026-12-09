<?php
if (!defined('WP_CLI') || !WP_CLI) exit;
require_once WP_PLUGIN_DIR.'/stockifybd-marketing/catalog-feed.php';
try {
    if (!$args) {
        $stats=\StockifyBD\Marketing\Feed\generate();
    } elseif ($args===['review']) {
        require_once __DIR__.'/catalog-review.php';
        $stats=\StockifyBD\CatalogReview\generate();
    } else {
        WP_CLI::error('Use no argument to build the feed or review to build the private correction report.');
    }
    WP_CLI::line(wp_json_encode($stats,JSON_UNESCAPED_SLASHES));
} catch (Throwable $error) {
    WP_CLI::error($error->getMessage());
}
