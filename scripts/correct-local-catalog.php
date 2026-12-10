<?php
// Replay reviewed export IDs against the guarded local catalog. WP handles taxonomy hooks and cache invalidation.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' ||
    !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite' || home_url() !== 'http://127.0.0.1:8895' ||
    !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON || !is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php')) {
    WP_CLI::error('Use the local StockifyBD SQLite preview.');
}
$mode = $args[0] ?? 'check';
if (!in_array($mode, ['check', 'apply', 'rollback'], true)) WP_CLI::error('Choose check, apply or rollback.');
$catalog_dir = dirname(ABSPATH).'/.local/catalog-import';
$lock = fopen($catalog_dir.'/catalog.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) WP_CLI::error('Another catalog operation is running.');
$definitions = json_decode(file_get_contents(__DIR__.'/local-catalog-terms.json'), true, 512, JSON_THROW_ON_ERROR);
$guides = [];
foreach (['product_brand'=>'brand', 'product_cat'=>'category'] as $taxonomy=>$kind) {
    $guides[$taxonomy] = json_decode(file_get_contents(__DIR__."/local-{$kind}-descriptions.json"), true, 512, JSON_THROW_ON_ERROR);
}
function wc035_slugs(string $value): array {
    $parts = $value === '' ? [] : explode('|', $value);
    sort($parts, SORT_STRING);
    return $parts;
}
function wc035_ids(array $slugs, array $ids): array {
    foreach ($slugs as $slug) if (!isset($ids[$slug])) throw new RuntimeException('Missing taxonomy term '.$slug);
    return array_map(static fn($slug)=>(int)$ids[$slug], $slugs);
}
function wc035_result($value) {
    if (is_wp_error($value)) throw new RuntimeException($value->get_error_message());
    return $value;
}
global $wpdb;
$products = [];
$map = $wpdb->get_results("SELECT p.ID,p.post_name,m.meta_value AS source_id FROM {$wpdb->posts} p
    JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type='product' AND m.meta_key='_stockifybd_catalog_id'");
foreach ($map as $row) {
    if (isset($products[$row->source_id])) WP_CLI::error('Duplicate catalog identifier '.$row->source_id);
    $products[$row->source_id] = $row;
}
$input = fopen(__DIR__.'/local-catalog-corrections.csv', 'rb');
if (!$input || fgetcsv($input, 0, ',', '"', '') !== ['source_id','product_slug','taxonomy','before','after']) {
    WP_CLI::error('Unexpected review file.');
}
$journal_key = 'sbd_wc035_catalog_changes';
$journal = get_option($journal_key, []);
$summary = ['changed'=>0, 'already'=>0, 'conflict'=>0, 'created_terms'=>0, 'metadata_changes'=>0];
$writes = $mode !== 'check';
$reverse = $mode === 'rollback';
$term_ids = [];
try {
    if ($writes && $wpdb->query('START TRANSACTION') === false) throw new RuntimeException('Cannot start catalog transaction.');
    foreach ($definitions as $tax=>$new_terms) {
        foreach (wc035_result(get_terms(['taxonomy'=>$tax,'hide_empty'=>false,'get'=>'all'])) as $term) {
            $term_ids[$tax][$term->slug] = $term->term_id;
        }
        if (!$reverse) foreach ($new_terms as $slug=>[$name,$parent]) {
            if (isset($term_ids[$tax][$slug])) continue;
            $parent_id = $parent === '' ? 0 : wc035_ids([$parent], $term_ids[$tax])[0];
            $summary['created_terms']++;
            if (!$writes) {
                $term_ids[$tax][$slug] = 0;
                continue;
            }
            $guide = $guides[$tax][$slug];
            $term = wc035_result(wp_insert_term($name, $tax, ['slug'=>$slug,'parent'=>$parent_id,
                'description'=>wp_slash($guide['en']."\n\n".$guide['bn'])]));
            $stored = get_term($term['term_id'], $tax);
            if (!$stored || $stored->slug !== $slug) throw new RuntimeException('Term slug mismatch for '.$slug);
            $term_ids[$tax][$slug] = (int)$term['term_id'];
        }
    }
    if ($writes) wp_defer_term_counting(true);
    while (($record = fgetcsv($input, 0, ',', '"', '')) !== false) {
        [$source,$slug,$tax,$before,$after] = $record;
        if (!isset($definitions[$tax])) throw new RuntimeException('Unexpected taxonomy.');
        $key = $source.'-'.$tax;
        if ($reverse && empty($journal[$key])) continue;
        $p = $products[$source] ?? null;
        if (!$p || $p->post_name !== $slug) throw new RuntimeException('Product identity mismatch for export ID '.$source);
        $old = wc035_slugs($reverse ? $after : $before);
        $next = wc035_slugs($reverse ? $before : $after);
        $current = wc035_result(wp_get_object_terms((int)$p->ID, $tax, ['fields'=>'slugs']));
        sort($current, SORT_STRING);
        if ($current === $next) {
            $summary['already']++;
            if ($reverse) unset($journal[$key]);
            continue;
        }
        if ($current !== $old || (!$reverse && isset($journal[$key]))) {
            $summary['conflict']++;
            WP_CLI::warning('Preserved edited assignment: '.$key);
            continue;
        }
        $ids = wc035_ids($next, $term_ids[$tax]);
        $summary['changed']++;
        if (!$writes) continue;
        wc035_result(wp_set_object_terms((int)$p->ID, $ids, $tax));
        $saved = wc035_result(wp_get_object_terms((int)$p->ID, $tax, ['fields'=>'slugs']));
        sort($saved, SORT_STRING);
        if ($saved !== $next) throw new RuntimeException('Assignment verification failed for '.$key);
        if ($reverse) unset($journal[$key]); else $journal[$key] = true;
    }
    fclose($input);
    if ($writes) wp_defer_term_counting(false);
    $preferred = $term_ids['product_cat']['power-banks'];
    $settings = [
        ['term',$term_ids['product_cat']['power-bank'],'_sbd_search_canonical','term:'.$preferred],
        ['term',$term_ids['product_cat']['powerbank'],'_sbd_search_canonical','term:'.$preferred],
        ['post',wc_get_page_id('shop'),'_sbd_search_description','Browse electronics and accessories in Bangladesh. Compare models, prices in taka and delivery charges, then order from StockifyBD with cash on delivery.'],
    ];
    $photos = json_decode(file_get_contents(__DIR__.'/local-catalog-photo-corrections.json'), true, 512, JSON_THROW_ON_ERROR);
    $summary['primary_photos'] = 0;
    foreach ($photos as $photo) {
        if (!isset($products[$photo['target']], $products[$photo['donor']])) throw new RuntimeException('Photo review source ID missing.');
        $target = wc_get_product($products[$photo['target']]->ID);
        $donor = wc_get_product($products[$photo['donor']]->ID);
        if (!$target || !$donor) throw new RuntimeException('Photo review product missing.');
        $attachment = (int)$donor->get_image_id('edit');
        $path = get_attached_file($attachment);
        if (!$attachment || !$path || !is_file($path) || hash_file('sha256', $path) !== $photo['sha256']) {
            $summary['conflict']++;
            WP_CLI::warning('Preserved changed source photo for '.$photo['target']);
            continue;
        }
        $settings[] = ['post',$attachment,'_wp_attachment_image_alt',$photo['alt']];
        $key = $photo['target'].'-photo';
        if ($target->get_id() === $donor->get_id() || ($reverse && empty($journal[$key]))) continue;
        $current = (int)$target->get_image_id('edit');
        $next = $reverse ? 0 : $attachment;
        if ($current === $next) {
            if ($reverse) unset($journal[$key]);
            continue;
        }
        if ($current !== ($reverse ? $attachment : 0) || (!$reverse && isset($journal[$key]))) {
            $summary['conflict']++;
            continue;
        }
        $summary['primary_photos']++;
        if (!$writes) continue;
        $target->set_image_id($next);
        $target->save();
        if ((int)wc_get_product($target->get_id())->get_image_id('edit') !== $next) throw new RuntimeException('Photo verification failed for '.$key);
        if ($reverse) unset($journal[$key]); else $journal[$key] = true;
    }
    foreach ($settings as [$type,$id,$field,$value]) {
        if ($id <= 0) throw new RuntimeException('Required shop or archive is missing.');
        $key = $type.'-'.$id.'-'.$field;
        if ($reverse && empty($journal[$key])) continue;
        $current = (string)get_metadata($type,$id,$field,true);
        if ($current === ($reverse ? '' : $value)) {
            if ($reverse) unset($journal[$key]);
            continue;
        }
        if ($current !== ($reverse ? $value : '') || (!$reverse && isset($journal[$key]))) {
            $summary['conflict']++;
            continue;
        }
        $summary['metadata_changes']++;
        if (!$writes) continue;
        $existed = metadata_exists($type,$id,$field);
        $ok = $reverse
            ? (($journal[$key] === 'empty') ? update_metadata($type,$id,$field,'',$value) : delete_metadata($type,$id,$field,$value))
            : update_metadata($type,$id,$field,$value);
        if (!$ok) throw new RuntimeException('Could not update '.$key);
        if ($reverse) unset($journal[$key]); else $journal[$key] = $existed ? 'empty' : true;
    }
    if ($writes) {
        if ($journal) update_option($journal_key,$journal,false); else delete_option($journal_key);
        if (get_option($journal_key,[]) !== $journal) throw new RuntimeException('Journal verification failed.');
        if ($wpdb->query('COMMIT') === false) throw new RuntimeException('Catalog transaction commit failed.');
    }
} catch (Throwable $error) {
    if ($writes) $wpdb->query('ROLLBACK');
    WP_CLI::error($error->getMessage());
}
WP_CLI::log(wp_json_encode($summary));
if ($summary['conflict']) WP_CLI::error('Review preserved edits before continuing.');
