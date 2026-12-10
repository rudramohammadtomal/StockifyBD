<?php
use StockifyBD\Marketing as M;
if (!defined('SBD_MARKETING_MOCK') || !M\ready() || DB_NAME!=='stockifybd_hpos_fixture' ||
    wp_get_environment_type()!=='local' || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    realpath(ABSPATH)!==realpath((string)getenv('SBD_LAB_SITE')) ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1') WP_CLI::error('Offline fixture required.');
function check_marketing($ok,string $message): void { if (!$ok) WP_CLI::error($message); }
global $wpdb;
[$grants,$events]=M\tables();
$phase=$args[0] ?? '';
switch ($phase) {
    case 'seed':
        $pages=\StockifyBD\Commerce\Pages\provision(true);
        $p=new WC_Product_Simple();
        $p->set_name('Synthetic campaign headphones');
        $p->set_regular_price('1000');
        $p->save();
        $rates=WC_Shipping_Zones::get_zone_matching_package(['destination'=>['country'=>'BD','state'=>'BD-13','postcode'=>'']])->get_shipping_methods(true);
        echo wp_json_encode(['policy'=>get_permalink($pages['cookie-policy']),'product'=>get_permalink($p->get_id()),'id'=>$p->get_id(),
            'checkout'=>wc_get_checkout_url(),'account'=>wc_get_page_permalink('myaccount'),'rate'=>array_values($rates)[0]->get_rate_id()]);
        break;
    case 'counts':
        echo wp_json_encode([(int)$wpdb->get_var("SELECT COUNT(*) FROM $grants"),(int)$wpdb->get_var("SELECT COUNT(*) FROM $events")]);
        break;
    case 'touch':
        echo wp_json_encode($wpdb->get_row("SELECT first_touch,last_touch FROM $grants",ARRAY_A));
        break;
    case 'variant':
        $parent=new WC_Product_Variable();
        $parent->set_name('Mock campaign headset');
        $attr=new WC_Product_Attribute();
        $attr->set_name('Finish');
        $attr->set_options(['Plum']);
        $attr->set_variation(true);
        $parent->set_attributes([$attr]);
        $parent->save();
        $variant=new WC_Product_Variation();
        $variant->set_parent_id($parent->get_id());
        $variant->set_attributes(['finish'=>'Plum']);
        $variant->set_regular_price('1000');
        $variant->save();
        echo wp_json_encode([$parent->get_id(),$variant->get_id()]);
        break;
    case 'no-grant':
        wp_set_current_user(1);
        $id=absint($args[1] ?? 0);
        \StockifyBD\Commerce\Staff\transition($id,'confirm',true);
        check_marketing(\StockifyBD\Commerce\Staff\stage(wc_get_order($id))==='confirmed' &&
            !(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $events WHERE order_id=%d",$id)),'Denied checkout generated a conversion');
        echo 'PASS confirmation without buyer consent creates no Purchase';
        break;
    case 'upgrade':
        $original=$wpdb->get_row("SELECT * FROM $events");
        check_marketing($original && $wpdb->query("ALTER TABLE $events MODIFY order_id bigint unsigned NOT NULL")!==false,'V1 fixture failed');
        update_option('sbd_marketing_schema',1,false);
        M\install();
        M\install();
        check_marketing($original==$wpdb->get_row("SELECT * FROM $events") && $wpdb->get_row("SHOW COLUMNS FROM $events LIKE 'order_id'")->Null==='YES','V1 row changed or migration incomplete');
        echo 'PASS populated v1 upgrade twice';
        break;
    case 'snapshot':
        $row=$wpdb->get_row("SELECT * FROM $events");
        check_marketing($row && wp_is_uuid($row->event_id,4) && $row->event_name==='OrderPlaced','Placed event missing');
        $payload=json_decode($row->payload,true,16,JSON_THROW_ON_ERROR);
        check_marketing($payload===['currency'=>'BDT','total'=>'1070.00','quantity'=>1,'first_touch'=>'fixture/social/first','last_touch'=>'fixture/social/latest'] ||
            (count($payload)===5 && $payload['currency']==='BDT' && (float)$payload['total']===1070.0 && $payload['quantity']==1 && $payload['first_touch']==='fixture/social/first' && $payload['last_touch']==='fixture/social/latest'),'Unexpected checkout payload');
        $order=wc_get_order($row->order_id);
        check_marketing($order && !$order->get_date_paid() && $order->get_status()==='on-hold','COD must remain unpaid');
        $data=apply_filters('woocommerce_privacy_export_order_personal_data',[],$order);
        check_marketing(count($data)===1 && $data[0]['value']===$row->payload,'Privacy export omitted snapshot');
        update_option('sbd_mkt_fixture_id',$row->event_id,false);
        echo 'PASS allowlisted order snapshot and native privacy export';
        break;
    case 'claim':
        $job=M\claim();
        if ($job) update_option('sbd_mkt_fixture_job',(array)$job,false);
        echo $job?'1':'0';
        break;
    case 'purchase':
        $order_id=(int)$wpdb->get_var("SELECT order_id FROM $events WHERE event_name='OrderPlaced' ORDER BY occurred DESC LIMIT 1");
        $order=wc_get_order($order_id);
        wp_set_current_user(1);
        try {
            \StockifyBD\Commerce\Staff\transition($order_id,'confirm',false);
            WP_CLI::error('Unverified supply passed');
        } catch (DomainException $e) { check_marketing(str_contains($e->getMessage(),'supplier'),'Wrong confirmation failure'); }
        $rows=static fn()=>$wpdb->get_results("SELECT event_id,payload FROM $events WHERE event_name='Purchase'");
        check_marketing(!$rows(),'Purchase before availability');
        \StockifyBD\Commerce\Staff\transition($order_id,'confirm',true);
        $first=$rows();
        check_marketing(count($first)===1,'Expected one confirmed purchase');
        $payload=json_decode($first[0]->payload,true);
        $lines=array_values($order->get_items());
        check_marketing($payload['value']==1070 && $payload['currency']==='BDT' &&
            $payload['contents']===[['id'=>(string)($lines[0]->get_variation_id() ?: $lines[0]->get_product_id()),'quantity'=>1]],'Wrong order contents or value');
        \StockifyBD\Commerce\Staff\transition($order_id,'confirm',true);
        \StockifyBD\Commerce\Staff\transition($order_id,'pack',false);
        $order=wc_get_order($order_id);
        check_marketing(!$order->get_date_paid(),'Confirmation marked COD paid');
        do_action('stockifybd_first_cod_confirmation',$order);
        if (function_exists('StockifyBD\Courier\queue_mock')) {
            $order->update_meta_data('_sbd_courier_fixture','yes');
            $order->save();
            $parcel=\StockifyBD\Courier\queue_mock($order_id,'history');
            \StockifyBD\Courier\process_mock($parcel);
            [$table]=\StockifyBD\Courier\tables();
            \StockifyBD\Courier\write_query($wpdb->update($table,['poll_due'=>time()-1,'poll_sample'=>'delivered'],['id'=>$parcel]));
            \StockifyBD\Courier\poll_one($parcel,time());
            check_marketing(\StockifyBD\Courier\read_shipment($parcel)->raw_status==='delivered','Mock delivery failed');
        }
        check_marketing($rows()==$first,'Repeated fulfillment duplicated the event');
        echo 'PASS sourced product confirmation, BDT value and catalog ID, repeat and packing';
        break;
    case 'retry':
        $first=(object)get_option('sbd_mkt_fixture_job');
        check_marketing($first->event_id===get_option('sbd_mkt_fixture_id') && M\finish_mock($first,'temporary') && !M\claim(),'Backoff failed');
        $wpdb->query("UPDATE $events SET available=0");
        $second=M\claim();
        check_marketing($second && $second->event_id===$first->event_id && (int)$second->attempts===2 && !M\finish_mock($first,'success'),'Stale lease recorded');
        $wpdb->query("UPDATE $events SET available=0");
        $third=M\claim();
        check_marketing($third && (int)$third->attempts===3 && !M\finish_mock($second,'success') && M\finish_mock($third,'permanent') && !M\claim(),'Abandoned/permanent state incorrect');
        check_marketing($wpdb->get_var("SELECT state FROM $events")==='failed','Terminal state missing');
        echo 'PASS exclusive claim, stable event ID, backoff, crash recovery and permanent stop';
        break;
    case 'lease':
        $job=M\claim();
        check_marketing($job,'Expected eligible job');
        update_option('sbd_mkt_fixture_job',(array)$job,false);
        break;
    case 'meta-deliver':
        check_marketing(M\classify_mock_response(200,[])==='temporary' && M\classify_mock_response(503,[])==='temporary' &&
            M\classify_mock_response(403,[])==='permanent' && M\classify_mock_response(200,['events_received'=>1])==='success','Unexpected mock response handling');
        $requests=[];
        add_action('stockifybd_meta_mock_request',static function ($body) use (&$requests) { $requests[]=$body['data'][0]; });
        $retried=false;
        while ($job=M\claim()) {
            if (!$retried && $job->event_name!=='OrderPlaced') {
                $before=M\server_envelope($job);
                check_marketing(M\mock_delivery($job,'temporary'),'Temporary adapter failure not recorded');
                $wpdb->update($events,['available'=>0],['event_id'=>$job->event_id]);
                $job=M\claim();
                check_marketing($job && $before==M\server_envelope($job),'Retry changed envelope');
                array_pop($requests);
                $retried=true;
            }
            check_marketing(M\mock_delivery($job,'success'),'Mock adapter completion failed');
        }
        check_marketing($retried,'Retry coverage missing');
        echo wp_json_encode($requests);
        break;
    case 'meta-withdrawn':
        $job=(object)get_option('sbd_mkt_fixture_job');
        check_marketing(M\server_envelope($job)===null && !M\mock_delivery($job,'success'),'Withdrawn grant reached mock adapter');
        break;
    case 'withdrawn':
        check_marketing(!M\finish_mock((object)get_option('sbd_mkt_fixture_job'),'success') && !M\claim(),'Withdrawal allowed completion');
        break;
    case 'erasure':
        $row=$wpdb->get_row("SELECT * FROM $events");
        check_marketing($row && $row->state==='mock_done','Expected simulated outcome');
        WC_Privacy_Erasers::remove_order_personal_data(wc_get_order($row->order_id));
        check_marketing((int)$wpdb->get_var("SELECT COUNT(*) FROM $events")===0,'Erasure left event');
        $wpdb->query("UPDATE $grants SET expires=0");
        do_action('sbd_campaign_cleanup');
        check_marketing((int)$wpdb->get_var("SELECT COUNT(*) FROM $grants")===0,'Expired grant survived cleanup');
        echo 'PASS simulated outcome, Woo anonymization and retention cleanup';
        break;
    default: WP_CLI::error('Unknown test phase.');
}
