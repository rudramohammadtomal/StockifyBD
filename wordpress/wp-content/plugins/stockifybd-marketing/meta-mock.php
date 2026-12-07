<?php
namespace StockifyBD\Marketing;
use StockifyBD\Commerce\Search;
defined('ABSPATH') || exit;
require_once __DIR__.'/catalog-id.php';

const META_EVENTS=['PageView','ViewContent','Search','AddToCart','InitiateCheckout','Purchase'];

function meta_mock(): bool {
    return defined('SBD_META_MOCK') && SBD_META_MOCK===true && ready();
}

// A variable landing page identifies the group until the URL selects one complete variation.
function product_view(\WC_Product $product): array {
    $id=$product->get_id();
    if (!$product instanceof \WC_Product_Variable) return ['content_type'=>'product','content_ids'=>[catalog_id($id)]];
    $group=['content_type'=>'product_group','content_ids'=>[catalog_id($id)]];
    $attributes=[];
    foreach ($product->get_variation_attributes() as $name=>$options) {
        $key=wc_variation_attribute_name($name);
        $value=isset($_GET[$key]) && is_string($_GET[$key]) ? wc_clean(wp_unslash($_GET[$key])) : '';
        if ($value==='' || !in_array($value,$options,true)) return $group;
        $attributes[$key]=$value;
    }
    $variation=$attributes ? \WC_Data_Store::load('product')->find_matching_product_variation($product,$attributes) : 0;
    if (!$variation || get_post_status($variation)!=='publish') return $group;
    return ['content_type'=>'product','content_ids'=>[catalog_id($id,$variation)]];
}

function queue_shopping(string $name,array $data=[],string $id=''): ?array {
    global $wpdb;
    $grant=grant_key();
    if (!$grant || !meta_mock() || privacy_signal()) return null;
    [$grants,$events]=tables();
    $id=$id ?: wp_generate_uuid4();
    $now=time();
    $written=$wpdb->query($wpdb->prepare("INSERT INTO $events
        (event_id,order_id,event_name,grant_id,payload,occurred,expires,available)
        SELECT %s,NULL,%s,grant_id,%s,%d,LEAST(expires,%d),%d FROM $grants WHERE grant_id=%s AND expires>%d AND notice=%d
        ON DUPLICATE KEY UPDATE event_id=$events.event_id",$id,$name,wp_json_encode((object)$data),$now,$now+RETENTION,$now,$grant,$now,NOTICE));
    if ($written===false) update_option('sbd_marketing_last_write_error',gmdate('Y-m-d'),false);
    return $written===1 ? ['track',$name,(object)$data,['eventID'=>$id]] : null;
}

function eligible_page(): bool {
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='GET' || is_admin() || wp_doing_ajax() || is_feed() ||
        is_preview() || is_embed() || is_404() || is_cart() || is_account_page() || is_checkout() || is_wc_endpoint_url()) return false;
    $product_search=is_search() && get_query_var('post_type')==='product';
    $selectors=array_diff_key($_GET,array_flip(['utm_source','utm_medium','utm_campaign']));
    if ($product_search) unset($selectors['s']);
    if (is_product()) {
        $product=wc_get_product(get_queried_object_id());
        if ($product instanceof \WC_Product_Variable) {
            foreach (array_keys($product->get_variation_attributes()) as $name) {
                $key=wc_variation_attribute_name($name);
                if (isset($selectors[$key]) && is_string($selectors[$key])) unset($selectors[$key]);
            }
        }
    }
    if (!Search\clean_query($selectors)) return false;
    if ($product_search) return true;
    if (!(is_front_page() || is_shop() || is_product() || is_product_category() || is_tax('product_brand') || campaign_landing())) return false;
    $object=Search\current_object();
    return !$object || Search\listed($object);
}

add_action('template_redirect',static function () {
    if (!grant_key() || !meta_mock() || !eligible_page() || !active_grant()) return;
    nocache_headers();
    add_action('wp_footer',static function () {
        $calls=[queue_shopping('PageView')];
        if (is_product()) {
            $product=wc_get_product(get_queried_object_id());
            if ($product) $calls[]=queue_shopping('ViewContent',product_view($product));
        } elseif (is_search()) {
            // A search occurred. The query can contain private text.
            $calls[]=queue_shopping('Search');
        }
        $calls=array_values(array_filter($calls));
        if (!$calls) return;
        // In-memory Pixel call shape only. No vendor script, network request or browser storage.
        $json=wp_json_encode($calls,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        echo '<script id="sbd-mock-pixel">for(const call of '.$json.'){window.dispatchEvent(new CustomEvent("stockifybd:mock-pixel",{detail:call}));}</script>';
    });
},12);

add_action('woocommerce_add_to_cart',static function ($key,$product,$quantity,$variation) {
    if (is_admin() && !wp_doing_ajax()) return;
    queue_shopping('AddToCart',['content_type'=>'product','contents'=>[catalog_item((int)$product,(int)$variation,(int)$quantity)]]);
},20,4);

add_action('woocommerce_checkout_before_customer_details',static function () {
    if (!grant_key() || !meta_mock() || !is_checkout() || is_wc_endpoint_url() || !WC()->cart || WC()->cart->is_empty()) return;
    // Same Woo attempt and consent grant produce the same UUID-shaped key on reload or in another tab.
    $hash=hash_hmac('sha256',"InitiateCheckout\0".grant_key()."\0".\StockifyBD\Commerce\COD\attempt(),wp_salt('nonce'));
    $id=substr($hash,0,8).'-'.substr($hash,8,4).'-8'.substr($hash,13,3).'-a'.substr($hash,17,3).'-'.substr($hash,20,12);
    queue_shopping('InitiateCheckout',['num_items'=>(int)WC()->cart->get_cart_contents_count()],$id);
});

// Build only the mock contract's approved fields. Never copy a raw browser URL or Woo customer fields.
function server_envelope(object $job): ?array {
    global $wpdb;
    if (!meta_mock()) return null;
    [$grants,$events]=tables();
    $now=time();
    $row=$wpdb->get_row($wpdb->prepare("SELECT e.event_name,e.payload,e.occurred FROM $events e JOIN $grants g ON g.grant_id=e.grant_id
        WHERE e.event_id=%s AND e.state='leased' AND e.lease=%s AND e.available>%d AND e.expires>%d AND g.expires>%d AND g.notice=%d",
        $job->event_id,$job->lease,$now,$now,$now,NOTICE));
    if (!$row || !in_array($row->event_name,META_EVENTS,true)) return null;
    $custom=json_decode($row->payload,true,12,JSON_THROW_ON_ERROR);
    $allowed=array_intersect_key($custom,array_flip(['currency','value','content_type','content_ids','contents','num_items']));
    // Fixed synthetic source and UA are part of the local fixture only.
    return ['data'=>[['event_name'=>$row->event_name,'event_id'=>$job->event_id,'event_time'=>(int)$row->occurred,
        'action_source'=>'website','event_source_url'=>'https://store.example.invalid/',
        'user_data'=>['client_user_agent'=>'StockifyBD offline mock'],'custom_data'=>(object)$allowed]]];
}

function classify_mock_response(int $code,array $body): string {
    if ($code>=200 && $code<300) {
        return ($body['events_received'] ?? null)===1 && !isset($body['error']) ? 'success' : 'temporary';
    }
    if ($code===0 || $code===408 || $code===429 || $code>=500 || !empty($body['error']['is_transient'])) return 'temporary';
    return 'permanent';
}

function mock_delivery(object $job,string $outcome): bool {
    // Internal OrderPlaced never enters the Meta adapter.
    if (meta_mock() && $job->event_name!=='OrderPlaced') {
        $envelope=server_envelope($job);
        if (!$envelope) return finish_mock($job,'permanent');
        // A local consumer can inspect exactly what reached the simulated transport.
        do_action('stockifybd_meta_mock_request',$envelope);
        [$code,$body]=match ($outcome) {
            'success'=>[200,['events_received'=>1]],
            'temporary'=>[429,[]],
            'permanent'=>[400,['error'=>['is_transient'=>false]]],
            default=>[0,[]]
        };
        $outcome=classify_mock_response($code,$body);
    }
    return finish_mock($job,$outcome);
}
