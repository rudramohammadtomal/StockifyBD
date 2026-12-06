<?php
namespace StockifyBD\Commerce\Media;

defined('WP_CLI') && WP_CLI || exit;

function inventory(string $root): array {
    $counts=['files'=>0,'directories'=>1,'links'=>0,'bytes'=>0];
    $dir=new \RecursiveDirectoryIterator($root,\FilesystemIterator::SKIP_DOTS);
    foreach (new \RecursiveIteratorIterator($dir,\RecursiveIteratorIterator::SELF_FIRST) as $entry) {
        if ($entry->isLink()) $counts['links']++;
        elseif ($entry->isDir()) $counts['directories']++;
        else { $counts['files']++; $counts['bytes']+=$entry->getSize(); }
    }
    $counts['entries']=$counts['files']+$counts['directories']+$counts['links'];
    return $counts;
}

function amount(array $options,string $key,int $default=0): int {
    if (!isset($options[$key])) return $default;
    $value=filter_var($options[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
    if ($value===false) \WP_CLI::error('Expected a nonnegative integer for --'.$key);
    return $value;
}

function budget(int $used,int $quota,int $added): array {
    $projected=$used+$added;
    $percent=$quota>0 ? 100*$projected/$quota : null;
    return ['added_entries'=>$added,'projected_used'=>$projected,'quota'=>$quota ?: null,
        'percent'=>$percent===null?null:round($percent,2),'status'=>$percent===null?'unknown':($percent>=95?'stop':($percent>=85?'critical':($percent>=70?'warning':'ok')))];
}

// No filesystem scan on normal web requests. Run this command during a quiet period.
\WP_CLI::add_command('stockifybd media audit',static function ($args,$options) {
    if (isset($options['apply'])) \WP_CLI::error('Audit is read-only.');
    $quota=amount($options,'quota');
    if (isset($options['used']) !== isset($options['quota']) || (isset($options['quota']) && !$quota)) \WP_CLI::error('Supply both the hosting volume usage and a positive quota.');
    $site=inventory(ABSPATH);
    $upload=wp_get_upload_dir();
    $uploads=inventory($upload['basedir']);
    $new=amount($options,'new-assets');
    // Large uploads can retain an original in addition to a scaled main and three variants.
    $plan=budget(amount($options,'used',$site['entries']),$quota,5*$new+amount($options,'extra-entries'));
    global $wpdb;
    $total=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%'");
    $after=amount($options,'after');
    $limit=amount($options,'limit',50);
    if ($limit<1 || $limit>200) \WP_CLI::error('Choose a metadata sample of 1 through 200.');
    $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%%' AND ID>%d ORDER BY ID LIMIT %d",$after,$limit));
    $sample=['attachments'=>count($ids),'derivatives'=>0,'retained_originals'=>0,'missing_main'=>0,'missing_sizes'=>0];
    $known=[];
    foreach ($ids as $id) {
        $path=get_attached_file($id);
        $meta=wp_get_attachment_metadata($id) ?: [];
        if (!$path || !is_file($path)) $sample['missing_main']++;
        if (!empty($meta['original_image'])) $sample['retained_originals']++;
        if ($path) {
            $stem=pathinfo($path,PATHINFO_FILENAME);
            $known[dirname($path)][$stem]=[];
        }
        foreach (($meta['sizes'] ?? []) as $size) {
            if ($path) $known[dirname($path)][$stem][wp_basename($size['file'])]=true;
            $sample['derivatives']++;
            if (!$path || !is_file(dirname($path).'/'.wp_basename($size['file']))) $sample['missing_sizes']++;
        }
    }
    $unlisted=0;
    foreach ($known as $directory=>$stems) {
        if (!is_dir($directory) || is_link($directory)) continue;
        foreach (new \DirectoryIterator($directory) as $entry) {
            $name=$entry->getFilename();
            if ($entry->isFile() && !$entry->isLink() && preg_match('/^(.+)-[0-9]+x[0-9]+\.(?:webp|png|jpe?g|avif|gif)$/iD',$name,$m) &&
                isset($stems[$m[1]]) && !isset($stems[$m[1]][$name])) $unlisted++;
        }
    }
    $sample['unlisted_size_filenames_for_review']=$unlisted;
    \WP_CLI::line(wp_json_encode(['site'=>$site,'uploads'=>$uploads,'image_attachments'=>$total,'sample'=>$sample,
        'last_id'=>$ids ? (int)end($ids) : null,'registered_sizes'=>wp_get_registered_image_subsizes(),'planned'=>$plan]));
    if ($plan['status']==='stop') \WP_CLI::halt(2);
});

// Review only redundant, abandoned temporary files from the catalog image importer.
// Even an unreferenced attachment or thumbnail may have public inbound links.
function redundant_temp(string $dir,string $name): bool {
    if (!preg_match('/^([a-f0-9]{64})\.[0-9]+(?:\.[0-9]+)?\.tmp$/D',$name,$m) || basename($dir)!==substr($m[1],0,2)) return false;
    $temp=$dir.'/'.$name;
    $main=$dir.'/'.$m[1].'.webp';
    return !is_link($temp) && !is_link($main) && is_file($temp) && is_file($main) &&
        filemtime($temp)<time()-7*DAY_IN_SECONDS && filesize($temp)<=30*MB_IN_BYTES && filesize($temp)===filesize($main) &&
        hash_file('sha256',$main)===$m[1] && hash_file('sha256',$temp)===$m[1];
}

\WP_CLI::add_command('stockifybd media cleanup',static function ($args,$options) {
    $apply=isset($options['apply']);
    if ($apply && isset($options['dry-run'])) \WP_CLI::error('Choose one mode.');
    $shard=$options['shard'] ?? '';
    if (!is_string($shard) || !preg_match('/^[a-f0-9]{2}$/D',$shard)) \WP_CLI::error('Supply one two-digit lowercase hex --shard.');
    $uploads=wp_get_upload_dir()['basedir'];
    $catalog=$uploads.'/catalog';
    $dir=$catalog.'/'.$shard;
    if (is_link($catalog) || is_link($dir)) \WP_CLI::error('Linked shard refused.');
    if ($apply) \WP_CLI::confirm('Remove verified duplicate temporary files older than seven days from this shard?', $options);
    $matched=0; $removed=0;
    if (is_dir($dir)) foreach (new \DirectoryIterator($dir) as $file) {
        if (!redundant_temp($dir,$file->getFilename())) continue;
        $matched++;
        if ($apply) {
            if (!wp_delete_file_from_directory($file->getPathname(),$dir)) \WP_CLI::error('Failed to remove a verified temporary file.');
            $removed++;
        }
    }
    \WP_CLI::line(wp_json_encode(['mode'=>$apply?'apply':'dry-run','shard'=>$shard,'matched'=>$matched,'removed'=>$removed]));
});
