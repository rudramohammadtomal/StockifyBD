<?php
// Explicit WP-CLI editorial import for the StockifyBD preview.
$demo = defined('DB_ENGINE') && DB_ENGINE === 'sqlite' && home_url() === 'http://127.0.0.1:8895';
$marker = dirname(ABSPATH).'/fixture-marker';
$lab = DB_NAME === 'stockifybd_hpos_fixture' && home_url() === 'http://127.0.0.1:8896' &&
    getenv('SBD_LAB_SITE') && realpath(ABSPATH) === realpath(getenv('SBD_LAB_SITE')) &&
    defined('WP_HTTP_BLOCK_EXTERNAL') && WP_HTTP_BLOCK_EXTERNAL && defined('DISABLE_WP_CRON') && DISABLE_WP_CRON &&
    is_file($marker) && trim(file_get_contents($marker)) === 'stockifybd-wc002-offline-v1';
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php') || (!$demo && !$lab)) {
    WP_CLI::error('The StockifyBD local preview or marked offline fixture is required.');
}
$kind = $args[0] ?? '';
$mode = $args[1] ?? 'check';
$taxonomies = ['brand' => 'product_brand', 'category' => 'product_cat'];
if (!isset($taxonomies[$kind]) || !in_array($mode, ['check','apply'], true)) {
    WP_CLI::error('Choose brand or category, followed by check or apply.');
}
$taxonomy = $taxonomies[$kind];
$copy = json_decode(file_get_contents(__DIR__."/local-{$kind}-descriptions.json"), true, 512, JSON_THROW_ON_ERROR);
$terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'get' => 'all']);
if (is_wp_error($terms)) WP_CLI::error($terms->get_error_message());
$counts = ['ready' => 0, 'updated' => 0, 'current' => 0, 'preserved' => 0, 'unwritten' => 0];
foreach ($terms as $term) {
    if (!isset($copy[$term->slug])) {
        if ($kind === 'brand' && $term->description === '') {
            ++$counts['unwritten'];
            WP_CLI::warning('Editorial copy needed for '.$term->slug);
        }
        continue;
    }
    $entry = $copy[$term->slug];
    if (empty($entry['en']) || empty($entry['bn'])) WP_CLI::error('Incomplete copy for '.$term->slug);
    $description = $entry['en']."\n\n".$entry['bn'];
    $stored = get_term_field('description', $term->term_id, $taxonomy, 'raw');
    if (is_wp_error($stored)) WP_CLI::error($stored->get_error_message());
    if ($stored === $description) {
        ++$counts['current'];
    } elseif ($stored !== '' && hash('sha256', $stored) !== ($entry['replaces_sha256'] ?? null)) {
        ++$counts['preserved'];
    } elseif ($mode === 'check') {
        ++$counts['ready'];
    } else {
        $saved = wp_update_term($term->term_id, $taxonomy, ['description' => wp_slash($description)]);
        if (is_wp_error($saved)) WP_CLI::error($saved->get_error_message());
        if (get_term_field('description', $term->term_id, $taxonomy, 'raw') !== $description) {
            WP_CLI::error('Review the saved description for '.$term->slug);
        }
        ++$counts['updated'];
    }
}
WP_CLI::log(wp_json_encode($counts));
if ($counts['unwritten']) WP_CLI::error('New brand pages need original editorial copy.');
