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
$confirmed = json_decode(file_get_contents(__DIR__.'/local-confirmed-brands.json'), true, 512, JSON_THROW_ON_ERROR);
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
        // A first-generation journal identifies products whose unverified brand we cleared.
        $is_confirmation = $tax === 'product_brand' && isset($confirmed[$source]);
        $was_cleared = $is_confirmation && ($journal[$key] ?? null) === true;
        if ($is_confirmation && (!$reverse || !$was_cleared)) $after = $confirmed[$source];
        $old = wc035_slugs($reverse ? $after : $before);
        $next = wc035_slugs($reverse ? $before : $after);
        $current = wc035_result(wp_get_object_terms((int)$p->ID, $tax, ['fields'=>'slugs']));
        sort($current, SORT_STRING);
        if ($current === $next) {
            $summary['already']++;
            if ($reverse) unset($journal[$key]);
            continue;
        }
        $advance_review = !$reverse && $was_cleared && $current === [];
        if (!$advance_review && ($current !== $old || (!$reverse && isset($journal[$key])))) {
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
        if ($reverse) unset($journal[$key]); else $journal[$key] = $is_confirmation ? 'model-confirmed' : true;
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
        $source = $photo['target'];
        $key = $source.'-photo';
        if (!isset($products[$source])) throw new RuntimeException('Missing photo target '.$source);
        $target = wc_get_product($products[$source]->ID);
        $current = (int)$target->get_image_id('edit');
        $self = ($photo['donor'] ?? '') === $source;
        if (isset($photo['donor'])) {
            if (!isset($products[$photo['donor']])) throw new RuntimeException('Missing photo donor.');
            $attachment = (int)wc_get_product($products[$photo['donor']]->ID)->get_image_id('edit');
            $path = $attachment ? get_attached_file($attachment) : false;
        } else {
            // Prepared offline from the reviewed source URL. This migration never fetches remote files.
            $digest = $photo['sha256'];
            if (!preg_match('/^[a-f0-9]{64}$/D', $digest)) throw new RuntimeException('Invalid reviewed image hash.');
            $relative = 'catalog/'.substr($digest,0,2).'/'.$digest.'.webp';
            $uploads = wp_get_upload_dir();
            $path = $uploads['basedir'].'/'.$relative;
            $attachment = (int)attachment_url_to_postid($uploads['baseurl'].'/'.$relative);
            if ($reverse && !$attachment && empty($journal[$key])) continue;
        }
        if (!$path || !is_file($path) || hash_file('sha256', $path) !== $photo['sha256']) {
            $summary['conflict']++;
            WP_CLI::warning('Missing or changed reviewed image for '.$source);
            continue;
        }
        if (!$attachment) {
            if ($reverse || $current || isset($journal[$key])) {
                $summary['conflict']++;
                continue;
            }
            if (!$writes) {
                $summary['primary_photos']++;
                $summary['metadata_changes']++;
                continue;
            }
            $attachment = wc035_result(wp_insert_attachment(['post_title'=>$target->get_name(),
                'post_mime_type'=>'image/webp','post_status'=>'inherit','guid'=>$uploads['baseurl'].'/'.$relative],$path,0,true));
            [$width,$height] = wp_getimagesize($path);
            wp_update_attachment_metadata($attachment,['file'=>$relative,'width'=>$width,'height'=>$height,
                'filesize'=>filesize($path),'sizes'=>[]]);
            if (get_post_meta($attachment,'_wp_attached_file',true) !== $relative) throw new RuntimeException('Attachment registration failed.');
        }
        $settings[] = ['post',$attachment,'_wp_attachment_image_alt',$photo['alt']];
        if ($self || ($reverse && empty($journal[$key]))) continue;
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
