<?php
// Copied only into the disposable fixture; both workers must reach checkout validation.
if (!getenv('SBD_LAB_SITE') || realpath(ABSPATH) !== realpath(getenv('SBD_LAB_SITE'))) return;
add_action('woocommerce_after_checkout_validation', static function ($data,$errors) {
    $tag = $_SERVER['HTTP_X_FIXTURE_PAIR'] ?? '';
    if (!$tag) return;
    if ($errors->has_errors() || !in_array($tag,['last','duplicate','variant','sourced'],true)) throw new RuntimeException('Fixture validation failed');
    $prefix = dirname(ABSPATH) . '/barrier-' . $tag . '-';
    touch($prefix . getmypid());
    $end = microtime(true) + 12;
    while (count(glob($prefix . '*')) < 2) {
        if (microtime(true) > $end) throw new RuntimeException('Second fixture worker did not arrive');
        usleep(10000);
    }
}, 90, 2);
