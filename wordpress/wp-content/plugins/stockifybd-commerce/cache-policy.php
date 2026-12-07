<?php
namespace StockifyBD\Commerce\Cache;
use StockifyBD\Commerce\Search;
use StockifyBD\Commerce\Shopping;
defined('ABSPATH') || exit;

const PRIVATE_POLICY='private, no-store, no-cache, must-revalidate, max-age=0';
const PUBLIC_POLICY='no-cache, max-age=0, must-revalidate';

function personal_request(): bool {
    return is_user_logged_in() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','HEAD'],true) ||
        !empty($_SERVER['HTTP_AUTHORIZATION']) || isset($_SERVER['HTTP_CART_TOKEN']) ||
        isset($_COOKIE[Shopping\session_cookie()]) || isset($_COOKIE['woocommerce_items_in_cart']) ||
        isset($_COOKIE['sbd_campaign_choice']) || isset($_COOKIE['sbd_private_tracking']) ||
        isset($_COOKIE['sbd_remember_cart']) || isset($_COOKIE['wp-postpass_'.COOKIEHASH]) ||
        (bool)array_intersect(['wc-ajax','wc-api','add-to-cart','key','order-pay','order-received','sbd_track'],array_keys($_GET));
}

function existing_private_policy(): bool {
    if (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) return true;
    foreach (headers_list() as $header) {
        if (preg_match('/^Cache-Control:.*(?:private|no-store)/i',$header)) return true;
    }
    return false;
}

function prevent_storage(): void {
    if (headers_sent()) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
    if (!defined('SBD_PRIVATE_RESPONSE')) define('SBD_PRIVATE_RESPONSE',true);
    nocache_headers();
    header('Cache-Control: '.PRIVATE_POLICY);
    header('Referrer-Policy: no-referrer');
}

add_filter('nocache_headers',static function (array $headers): array {
    if (defined('SBD_PRIVATE_RESPONSE') && SBD_PRIVATE_RESPONSE) $headers['Cache-Control']=PRIVATE_POLICY;
    return $headers;
},PHP_INT_MAX);

add_action('wp_loaded',static function () {
    if (PHP_SAPI==='cli') return;
    if (personal_request() || is_admin()) prevent_storage();
},2);

add_action('template_redirect',static function () {
    if (defined('SBD_PRIVATE_RESPONSE') || headers_sent()) return;
    $page=get_queried_object();
    $policy=(int)(((array)get_option('stockifybd_store_pages',[]))['cookie-policy'] ?? 0);
    if (is_cart() || is_checkout() || is_account_page() || is_wc_endpoint_url() ||
        ($page instanceof \WP_Post && ($page->ID===$policy || $page->post_password!=='' || Search\private_content($page)))) {
        prevent_storage();
        return;
    }
    if (existing_private_policy()) return;
    if (is_front_page() || is_shop() || is_product() || is_product_taxonomy() || is_search() || is_page_template('campaign.php')) {
        // Prices and stock can change independently of a post's last-modified time.
        header_remove('ETag');
        header_remove('Last-Modified');
        header('Cache-Control: '.PUBLIC_POLICY);
    }
},-100);

add_filter('rest_post_dispatch',static function ($response,$server,$request) {
    $route=$request->get_route();
    if (personal_request() || preg_match('~^/wc/(?:v[0-9]+/|store/v[0-9]+/(?:cart|checkout|order)(?:/|$))~',$route)) {
        $response->header('Cache-Control',PRIVATE_POLICY);
        $response->header('Referrer-Policy','no-referrer');
    } elseif (!existing_private_policy() && !preg_match('/private|no-store/i',(string)($response->get_headers()['Cache-Control'] ?? '')) && preg_match('~^/wc/store/v[0-9]+/products(?:/|$)~',$route)) {
        $response->header('Cache-Control',PUBLIC_POLICY);
    }
    return $response;
},99,3);
