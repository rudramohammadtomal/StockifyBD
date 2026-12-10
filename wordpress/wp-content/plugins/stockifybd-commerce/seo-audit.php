<?php
namespace StockifyBD\Commerce\Search;

defined('ABSPATH') || exit;

// Shared bounded inspection for the command and the optional daily WordPress job.
function audit_batch(string $type,int $limit,int $offset): array {
    global $wpdb;
    $limit = min(100,max(1,$limit));
    $offset = max(0,$offset);
    if (!in_array($type,array_merge(POST_TYPES,TAXONOMIES),true)) throw new \InvalidArgumentException('Choose product, page, post, product_cat or product_brand.');
    $objects = in_array($type,TAXONOMIES,true)
        ? get_terms(['taxonomy'=>$type,'number'=>$limit,'offset'=>$offset,'hide_empty'=>false,'orderby'=>'term_id'])
        : get_posts(['post_type'=>$type,'post_status'=>'publish','numberposts'=>$limit,'offset'=>$offset,'orderby'=>'ID','order'=>'ASC']);
    $findings = [];
    $seen = [];
    foreach ($objects as $object) {
        $id = reference($object);
        if ($ref = meta($object,'canonical')) {
            $other = target($ref);
            if (!listed($other) || meta($other,'canonical')) $findings[] = [$id,'stale canonical target'];
        }
        if (!listed($object)) continue;
        $is_post = $object instanceof \WP_Post;
        $title = meta($object,'title') ?: plain($is_post ? $object->post_title : $object->name);
        $desc = description($object);
        $raw_copy = $is_post ? ($object->post_excerpt ?: $object->post_content) : $object->description;
        if (!meta($object,'description') && plain($raw_copy) === '') $findings[] = [$id,'description uses only a title or generic fallback'];
        foreach (['title'=>$title,'description'=>$desc] as $label=>$value) {
            if ($value === '') { $findings[] = [$id,'missing '.$label]; continue; }
            if (isset($seen[$label][$value])) $findings[] = [$id,'duplicate '.$label.' in batch with '.$seen[$label][$value]];
            $seen[$label][$value] = $id;
        }
        $image = (int)meta($object,'image') ?: (int)($is_post ? get_post_thumbnail_id($object) : get_term_meta($object->term_id,'thumbnail_id',true));
        if ($image && !trim((string)get_post_meta($image,'_wp_attachment_image_alt',true))) $findings[] = [$id,'image missing alt text'];
        $copy = $is_post ? $object->post_content : $object->description;
        $tags = new \WP_HTML_Tag_Processor($copy);
        for ($n=0;$n<15 && $tags->next_tag('a');$n++) {
            $href = $tags->get_attribute('href');
            if (!is_string($href) || $href === '' || $href[0] === '#' || str_starts_with($href,'//')) continue;
            $href = \WP_Http::make_absolute_url($href,object_url($object));
            $href = explode('#',$href,2)[0];
            if (same_origin($href) && route_key($href) && !resolve_url($href)) {
                $findings[] = [$id,'review unresolved internal link'];
                break;
            }
        }
    }
    $aliases = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name LIMIT %d OFFSET %d",
        $wpdb->esc_like('sbd_search_alias_').'%',$limit,$offset));
    $stale = 0;
    foreach ($aliases as $key) {
        $alias = get_option($key);
        // An editor can remove a mapping between the sampled key list and this read.
        if ($alias && !alias_destination((string)($alias['path'] ?? ''))) $stale++;
    }
    $recent = [];
    for ($days=0;$days<7;$days++) {
        $stamp = time()-DAY_IN_SECONDS*$days;
        $bucket = get_transient('sbd_search_404_'.gmdate('w',$stamp));
        if ($bucket && $bucket['date'] === gmdate('Y-m-d',$stamp)) $recent[$bucket['date']] = $bucket['count'];
    }
    $sitemaps = wp_sitemaps_get_server();
    $providers = $sitemaps->registry->get_providers();
    $issues = [];
    if (public_site(wp_get_environment_type()) && (!$sitemaps->sitemaps_enabled() || !isset($providers['posts'],$providers['taxonomies']))) $issues[] = 'expected public sitemap providers missing';
    if (!public_site(wp_get_environment_type()) && $sitemaps->sitemaps_enabled()) $issues[] = 'nonpublic sitemap enabled';
    $plugins = array_merge((array)get_option('active_plugins'),array_keys((array)get_site_option('active_sitewide_plugins',[])));
    foreach (['wordpress-seo/wp-seo.php','seo-by-rank-math/rank-math.php','all-in-one-seo-pack/all_in_one_seo_pack.php'] as $plugin) {
        if (in_array($plugin,$plugins,true)) $issues[] = 'check competing metadata provider: '.$plugin;
    }
    return ['type'=>$type,'scanned'=>count($objects),'offset'=>$offset,'next_offset'=>$offset+count($objects),
        'findings'=>$findings,'redirects_sampled'=>count($aliases),'stale_redirects'=>$stale,
        'sitemap_enabled'=>$sitemaps->sitemaps_enabled(),'configuration_issues'=>$issues,'approximate_404_counts_utc'=>$recent];
}

const AUDIT_HOOK = 'sbd_search_daily_audit';
add_action(AUDIT_HOOK,static function () {
    if (!get_option('sbd_search_audit_enabled')) return;
    $state = get_option('sbd_search_audit_cursor',[]);
    $types = array_merge(['product','page','post'],TAXONOMIES);
    $index = min(count($types)-1,max(0,(int)($state['index'] ?? 0)));
    $report = audit_batch($types[$index],25,(int)($state['offset'] ?? 0));
    update_option('sbd_search_audit_last',['utc'=>gmdate('c'),'result'=>$report],false);
    $next = $report['scanned'] < 25 ? ['index'=>($index+1)%count($types),'offset'=>0] : ['index'=>$index,'offset'=>$report['next_offset']];
    update_option('sbd_search_audit_cursor',$next,false);
});

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd seo audit',static function ($args,$options) {
        try { $report = audit_batch($options['type'] ?? 'product',(int)($options['limit'] ?? 25),(int)($options['offset'] ?? 0)); }
        catch (\InvalidArgumentException $e) { \WP_CLI::error($e->getMessage()); }
        \WP_CLI::line(wp_json_encode($report,JSON_UNESCAPED_UNICODE));
    });
    \WP_CLI::add_command('stockifybd seo schedule',static function ($args) {
        $mode = $args[0] ?? 'status';
        if ($mode === 'enable') {
            if (!wp_next_scheduled(AUDIT_HOOK)) {
                $result = wp_schedule_event(time()+HOUR_IN_SECONDS,'daily',AUDIT_HOOK,[],true);
                if (is_wp_error($result)) \WP_CLI::error($result->get_error_message());
            }
            update_option('sbd_search_audit_enabled',1,false);
        } elseif ($mode === 'disable') {
            delete_option('sbd_search_audit_enabled');
            $result = wp_clear_scheduled_hook(AUDIT_HOOK,[],true);
            if (is_wp_error($result)) \WP_CLI::error($result->get_error_message());
        } elseif ($mode !== 'status') {
            \WP_CLI::error('Choose enable, disable or status.');
        }
        \WP_CLI::line(wp_json_encode(['next_utc'=>wp_next_scheduled(AUDIT_HOOK) ?: null,'last'=>get_option('sbd_search_audit_last',null)],JSON_UNESCAPED_UNICODE));
    });
}
