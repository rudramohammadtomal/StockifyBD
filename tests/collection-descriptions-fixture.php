<?php
// The editor portability test uses new terms only in a marked disposable database.
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1') {
    WP_CLI::error('Disposable offline store required.');
}
$phase = $args[0] ?? '';
if (!in_array($phase, ['seed','empty','verify'], true)) WP_CLI::error('Unknown fixture phase.');
foreach (['brand'=>'product_brand','category'=>'product_cat'] as $kind=>$taxonomy) {
    $copy = json_decode(file_get_contents(__DIR__."/../scripts/local-{$kind}-descriptions.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($copy as $slug=>$entry) {
        // Use unique synthetic names even for two original brands with the same display name.
        $expected = $slug === 'hoco' ? 'Merchant copy / সম্পাদিত লেখা' : '';
        if ($phase === 'seed') {
            $created = wp_insert_term('Fixture '.$slug, $taxonomy, ['slug'=>$slug, 'description'=>$expected]);
            if (is_wp_error($created)) WP_CLI::error($created->get_error_message());
        } else {
            if ($phase === 'verify' && $expected === '') $expected = $entry['en']."\n\n".$entry['bn'];
            $term = get_term_by('slug', $slug, $taxonomy, OBJECT, 'raw');
            if (!$term || $term->description !== $expected) WP_CLI::error($phase.' mismatch: '.$slug);
        }
    }
    WP_CLI::log($phase.' '.count($copy).' '.$kind.' descriptions');
}
