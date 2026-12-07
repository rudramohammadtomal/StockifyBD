<?php
namespace StockifyBD\Marketing;
defined('ABSPATH') || exit;

// The checkout grant belongs to the buyer. Do not infer permission from the staff browser.
function confirmed_purchase(\WC_Order $order): void {
    global $wpdb;
    if (!ready() || $order->get_payment_method()!=='cod' || $order->get_currency()!=='BDT' ||
        $order->get_meta('_anonymized')==='yes' || $order->get_date_paid()) return;
    try {
        $contents=[];
        foreach ($order->get_items() as $item) {
            $id=$item->get_variation_id() ?: $item->get_product_id();
            if (!$id || $item->get_quantity()<1) return;
            $contents[]=catalog_item($item->get_product_id(),$item->get_variation_id(),$item->get_quantity());
        }
        if (!$contents) return;
        $payload=wp_json_encode(['currency'=>'BDT','value'=>(float)$order->get_total(),'content_type'=>'product','contents'=>$contents],JSON_THROW_ON_ERROR);
        [$grants,$events]=tables();
        $now=time();
        $written=$wpdb->query($wpdb->prepare("INSERT INTO $events
            (event_id,order_id,event_name,grant_id,payload,occurred,expires,available)
            SELECT %s,placed.order_id,'Purchase',g.grant_id,%s,%d,LEAST(placed.expires,g.expires),%d
            FROM $events placed JOIN $grants g ON placed.grant_id=g.grant_id
            WHERE placed.order_id=%d AND placed.event_name='OrderPlaced' AND placed.expires>%d AND g.expires>%d AND g.notice=%d
            ON DUPLICATE KEY UPDATE event_id=$events.event_id",
            wp_generate_uuid4(),$payload,$now,$now,$order->get_id(),$now,$now,NOTICE));
        if ($written===false) update_option('sbd_marketing_last_write_error',gmdate('Y-m-d'),false);
    } catch (\Throwable $error) {
        // A measurement failure must never prevent fulfillment.
        update_option('sbd_marketing_last_write_error',gmdate('Y-m-d'),false);
    }
}
add_action('stockifybd_first_cod_confirmation',__NAMESPACE__.'\confirmed_purchase');
