<?php
/**
 * Plugin Name: StockifyBD Marketing
 * Description: First-party consent, campaign attribution and a local mock event outbox.
 * Version: 0.5.0
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce, stockifybd-commerce
 * License: GPL-2.0-or-later
 */
namespace StockifyBD\Marketing;

defined('ABSPATH') || exit;
require_once __DIR__.'/storage.php';
require_once __DIR__.'/confirmed-purchase.php';
require_once __DIR__.'/meta-mock.php';
if (is_admin()) require_once __DIR__.'/campaign-report.php';

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables',__FILE__,true);
    }
});

function privacy_signal(): bool {
    return ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1';
}

function campaign_landing(): bool {
    return is_page() && is_page_template('campaign.php');
}

function cookie_page(): int {
    return (int)(((array)get_option('stockifybd_store_pages',[]))['cookie-policy'] ?? 0);
}

function active_grant(): bool {
    global $wpdb;
    $key = grant_key();
    if (!$key || !ready() || privacy_signal()) return false;
    [$grants] = tables();
    return (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM $grants WHERE grant_id=%s AND notice=%d AND expires>%d",$key,NOTICE,time()));
}

function preference_cookie(string $token,int $expires): void {
    setcookie('sbd_campaign_choice',$token,['expires'=>$expires,'path'=>COOKIEPATH ?: '/',
        'secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
}

// The delete cascades to pending, leased and already simulated events.
function revoke(): bool {
    global $wpdb;
    [$grants] = tables();
    $key = grant_key();
    if ($key && $wpdb->delete($grants,['grant_id'=>$key]) === false) return false;
    preference_cookie('',time()-DAY_IN_SECONDS);
    unset($_COOKIE['sbd_campaign_choice']);
    return true;
}

function policy_form(string $content): string {
    if (!is_main_query() || !in_the_loop() || !is_page() || !cookie_page() || get_the_ID() !== cookie_page() ||
        (!ready() && !(grant_key() && privacy_storage()))) return $content;
    // Update only the original kit's two preview sentences; preserve merchant-edited content.
    $original=\StockifyBD\Commerce\Pages\definitions()['cookie-policy'][2][2];
    $content=str_replace([$original[1],$original[2]],[
        'Your basket works with either choice. You can change your campaign measurement choice below.',
        'কার্ট ব্যবহার করতে প্রচারণার পরিমাপে সম্মতি দেওয়ার প্রয়োজন নেই। নিচে আপনার পছন্দ বদলাতে পারবেন।'
    ],$content);
    $on=active_grant();
    $html='<section id="campaign-choice"><h2>Campaign measurement</h2><p>Optional. Allow StockifyBD to remember the first and latest recognized campaign for up to seven days on this browser. When you place a cash-on-delivery order, the local test records the order reference, quantity, total and campaign labels. The local event test can also record shop and product views, searches without the search text, items added to the basket and the start of checkout. If staff confirm availability, the test records one purchase with product IDs, quantities and the confirmed total. Withdrawing removes these records.</p>';
    $html.='<details lang="bn"><summary>বাংলায় পড়ুন</summary><p>এটি ঐচ্ছিক। অনুমতি দিলে এই ব্রাউজারে সাত দিন পর্যন্ত প্রথম ও শেষ স্বীকৃত প্রচারণার নাম মনে রাখা হবে। ক্যাশ অন ডেলিভারি অর্ডার করলে পরীক্ষামূলক ব্যবস্থায় অর্ডার নম্বর, পণ্যের সংখ্যা, মোট মূল্য ও প্রচারণার নাম রাখা হবে। স্থানীয় পরীক্ষায় দোকান ও পণ্যের পাতা দেখা, অনুসন্ধান (শব্দ ছাড়া), কার্টে পণ্য যোগ এবং চেকআউট শুরু করার ঘটনাও রাখা হতে পারে। কর্মীরা পণ্য সরবরাহ নিশ্চিত করলে পণ্যের আইডি, সংখ্যা ও মোট মূল্যসহ একবার ক্রয় নথিভুক্ত হবে। অনুমতি ফিরিয়ে নিলে এই তথ্য মুছে যাবে।</p></details>';
    $html.='<p>Current choice: <strong>'.($on?'On':'Off').'</strong></p>';
    if (privacy_signal()) $html.='<p>Your browser has requested that measurement stay off.</p>';
    $html.='<form method="post" action="'.esc_url(get_permalink(cookie_page())).'">'.wp_nonce_field('sbd_campaign_choice','sbd_campaign_nonce',false,false);
    if (ready() && !privacy_signal() && !$on) $html.='<button class="button" name="sbd_campaign_choice" value="allow">Allow campaign measurement</button> ';
    return $content.$html.'<button class="button" name="sbd_campaign_choice" value="off">'.($on?'Turn off and delete records':'Keep measurement off').'</button></form></section>';
}
add_filter('the_content',__NAMESPACE__.'\policy_form',25);

function visitor(): void {
    global $wpdb;
    if (!privacy_storage()) return;
    if (cookie_page() && is_page(cookie_page())) {
        nocache_headers();
        if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !isset($_POST['sbd_campaign_choice'])) return;
        $choice = $_POST['sbd_campaign_choice'];
        if (!\StockifyBD\Commerce\Search\same_origin((string)($_SERVER['HTTP_ORIGIN'] ?? '')) ||
            !isset($_POST['sbd_campaign_nonce']) || !is_string($_POST['sbd_campaign_nonce']) ||
            !wp_verify_nonce(wp_unslash($_POST['sbd_campaign_nonce']),'sbd_campaign_choice')) {
            wp_die('Reload the cookie policy and try again.','',['response'=>403]);
        }
        if ($choice === 'off') {
            if (!revoke()) wp_die('Please retry your privacy choice.','',['response'=>503]);
        } elseif ($choice === 'allow' && ready() && !privacy_signal()) {
            if (!active_grant()) {
                if (grant_key() && !revoke()) wp_die('Please retry your privacy choice.','',['response'=>503]);
                $token=bin2hex(random_bytes(32));
                $now=time();
                [$grants]=tables();
                if (!$wpdb->insert($grants,['grant_id'=>hash('sha256',$token),'created_at'=>$now,'expires'=>$now+RETENTION,'notice'=>NOTICE])) {
                    wp_die('Unable to save this choice. Measurement is off.','',['response'=>503]);
                }
                preference_cookie($token,$now+RETENTION);
            }
        } else {
            wp_die('Measurement is unavailable.','',['response'=>400]);
        }
        wp_safe_redirect(get_permalink(cookie_page()).'#campaign-choice',303);
        exit;
    }
    $key=grant_key();
    if (!$key || !ready() || privacy_signal() || ($_SERVER['REQUEST_METHOD'] ?? '')!=='GET' ||
        !isset($_GET['utm_campaign']) || is_preview() || is_feed() || is_embed() || is_search() ||
        is_404() || is_cart() || is_checkout() || is_account_page() || is_wc_endpoint_url() ||
        !(is_front_page() || is_shop() || is_product() || is_product_category() || is_tax('product_brand') || campaign_landing())) return;
    $object=\StockifyBD\Commerce\Search\current_object();
    if ($object && !\StockifyBD\Commerce\Search\listed($object)) return;
    $params=['utm_source','utm_medium','utm_campaign'];
    $selectors=array_diff_key($_GET,array_flip($params));
    if (!\StockifyBD\Commerce\Search\clean_query($selectors)) return;
    $labels=[];
    foreach ($params as $param) {
        $value=$_GET[$param] ?? '';
        if (!is_string($value) || !preg_match('/\A[a-z][a-z0-9_-]{0,39}\z/D',$value)) return;
        $labels[]=$value;
    }
    $touch=implode('/',$labels);
    if (!defined('SBD_CAMPAIGNS') || !is_array(SBD_CAMPAIGNS) || !in_array($touch,SBD_CAMPAIGNS,true)) return;
    [$grants]=tables();
    $wpdb->query($wpdb->prepare("UPDATE $grants SET first_touch=IF(first_touch='',%s,first_touch),last_touch=%s
        WHERE grant_id=%s AND expires>%d AND notice=%d AND last_touch<>%s",$touch,$touch,$key,time(),NOTICE,$touch));
}
// Woo AJAX can complete checkout before template_redirect runs.
add_action('wp_loaded',static function () {
    if (privacy_signal() && grant_key() && privacy_storage()) {
        nocache_headers();
        revoke();
    }
},1);
add_action('template_redirect',__NAMESPACE__.'\visitor',1);
// Woo also uses this payment filter for order-pay. Bind to the order processed in this checkout request only.
add_action('woocommerce_checkout_order_processed',static function ($checkout_id) {
    if (!grant_key() || !ready() || privacy_signal()) return;
    add_filter('woocommerce_payment_successful_result',static function ($result,$id) use ($checkout_id) {
        return (int)$id===(int)$checkout_id ? record_placed($result,(int)$id) : $result;
    },10,2);
});
add_action('woocommerce_privacy_remove_order_personal_data',__NAMESPACE__.'\remove_order');
add_action('woocommerce_before_delete_order',__NAMESPACE__.'\remove_order');
add_filter('woocommerce_privacy_export_order_personal_data',static function (array $data,\WC_Order $order) {
    global $wpdb;
    if (!privacy_storage()) return $data;
    [, $events]=tables();
    $payload=$wpdb->get_var($wpdb->prepare("SELECT payload FROM $events WHERE order_id=%d AND event_name='OrderPlaced' AND expires>%d",$order->get_id(),time()));
    if ($payload) $data[]=['name'=>'Optional campaign measurement for this order','value'=>$payload];
    $purchase=$wpdb->get_var($wpdb->prepare("SELECT payload FROM $events WHERE order_id=%d AND event_name='Purchase' AND expires>%d",$order->get_id(),time()));
    if ($purchase) $data[]=['name'=>'Optional confirmed purchase measurement','value'=>$purchase];
    return $data;
},10,2);

function schedule_cleanup(): void {
    if (privacy_storage() && !wp_next_scheduled('sbd_campaign_cleanup')) {
        wp_schedule_event(time()+HOUR_IN_SECONDS,'hourly','sbd_campaign_cleanup');
    }
}
add_action('sbd_campaign_cleanup',__NAMESPACE__.'\clear_expired');
register_activation_hook(__FILE__,__NAMESPACE__.'\schedule_cleanup');
register_deactivation_hook(__FILE__,static function () { wp_clear_scheduled_hook('sbd_campaign_cleanup'); });
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd marketing install',static function () { install(); schedule_cleanup(); \WP_CLI::success('Mock campaign schema ready.'); });
    \WP_CLI::add_command('stockifybd marketing status',static function () {
        global $wpdb;
        if ((int)get_option('sbd_marketing_schema')!==VERSION) \WP_CLI::error('Install the mock schema first.');
        [, $events]=tables();
        $counts=$wpdb->get_results("SELECT state,COUNT(*) AS total FROM $events GROUP BY state",ARRAY_A);
        \WP_CLI::line(wp_json_encode(['enabled'=>ready(),'events'=>$counts,'last_write_error_utc_day'=>get_option('sbd_marketing_last_write_error',null)]));
    });
    \WP_CLI::add_command('stockifybd marketing mock-step',static function ($args) {
        $outcome=$args[0] ?? 'success';
        if (!ready() || !in_array($outcome,['success','temporary','permanent'],true)) \WP_CLI::error('Installed mock and supported outcome required.');
        $job=claim();
        if ($job && !mock_delivery($job,$outcome)) \WP_CLI::error('Claim expired or was withdrawn.');
        \WP_CLI::success($job?'One mock outcome recorded.':'No eligible event.');
    });
}
