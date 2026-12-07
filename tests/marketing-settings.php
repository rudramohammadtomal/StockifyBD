<?php
// Copied only into the throwaway HPOS site by the marketing test switch.
if (wp_get_environment_type() !== 'local' || DB_NAME !== 'stockifybd_hpos_fixture' ||
    realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker')) !== 'stockifybd-wc002-offline-v1' ||
    !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON) throw new RuntimeException('Disposable offline fixture required.');
define('SBD_MARKETING_MOCK',getenv('SBD_TEST_MARKETING_OFF')!=='1');
define('SBD_META_MOCK',getenv('SBD_TEST_META_MOCK')==='1');
define('SBD_CAMPAIGNS',['fixture/social/first','fixture/social/latest']);

// Repeat the actual checkout callback in the same request to check its durable unique occurrence.
add_filter('woocommerce_payment_successful_result',static function ($result,$id) {
    static $replaying=false;
    if ($replaying) return $result;
    $replaying=true;
    try { return apply_filters('woocommerce_payment_successful_result',$result,$id); }
    finally { $replaying=false; }
},20,2);
