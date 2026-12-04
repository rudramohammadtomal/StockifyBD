<?php
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895') WP_CLI::error('Synthetic demo only.');
add_filter('loop_shop_per_page', static fn() => 1);
$found = [];
foreach ([1,2,3] as $page) {
    $_GET = ['post_type'=>'product','s'=>'অ্যাপল','paged'=>$page];
    $GLOBALS['wp']->main($_GET);
    $result = $GLOBALS['wp_query'];
    if ($result->found_posts != 3 || $result->max_num_pages != 3 || count($result->posts) !== 1) {
        WP_CLI::error('Unexpected paginated query: '.wp_json_encode([$result->found_posts,$result->max_num_pages,count($result->posts)]));
    }
    $found[] = $result->posts[0]->ID;
}
if (count(array_unique($found)) !== 3) WP_CLI::error('Pages repeat products.');
WP_CLI::success('Three distinct products across three search result pages.');
