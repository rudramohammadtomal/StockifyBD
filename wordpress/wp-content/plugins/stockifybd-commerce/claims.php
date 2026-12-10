<?php
namespace StockifyBD\Commerce\Claims;

defined('ABSPATH') || exit;

const TYPE='sbd_service_case';
const CAP='sbd_orders_claims';
const REASONS=['unopened'=>'Unopened return','defect'=>'Manufacturing defect','wrong'=>'Wrong item','damage'=>'Damaged delivery','warranty'=>'Product warranty','complaint'=>'Order complaint'];
const STATES=['requested'=>'Request received','inspection'=>'Awaiting inspection','approved'=>'Approved after review','declined'=>'Declined after review','replacement'=>'Replacement provided','refund'=>'WooCommerce refund recorded','resolved'=>'Resolved'];
const NEXT=['requested'=>['inspection','declined'],'inspection'=>['approved','declined'],'approved'=>['replacement','refund','resolved']];
add_action('init',static function () {
    register_post_type(TYPE,['public'=>false,'publicly_queryable'=>false,'show_ui'=>false,'show_in_rest'=>false,'rewrite'=>false,
        'can_export'=>false,'query_var'=>false,'exclude_from_search'=>true,'supports'=>[],'delete_with_user'=>false,'map_meta_cap'=>false,'capability_type'=>['sbd_private_case','sbd_private_cases'],
        'capabilities'=>array_fill_keys(['create_posts','edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts'],'do_not_allow')]);
});

function order(int $id): ?\WC_Order {
    $o=$id ? wc_get_order($id) : false;
    return $o instanceof \WC_Order && $o->get_type()==='shop_order' ? $o : null;
}
function owned(?\WC_Order $o,string $key): bool {
    if (!$o || $o->get_meta('_anonymized')==='yes') return false;
    if ($o->get_customer_id()) return get_current_user_id()!==0 && get_current_user_id()===$o->get_customer_id();
    return $key!=='' && $o->get_order_key()!=='' && hash_equals($o->get_order_key(),$key);
}
function field(array $data,string $key): string { return is_string($data[$key] ?? null) ? trim($data[$key]) : ''; }
function cases(int $order_id): array {
    return get_posts(['post_type'=>TYPE,'post_status'=>'private','post_parent'=>$order_id,'posts_per_page'=>50,'orderby'=>'ID','order'=>'DESC']);
}
function details(\WP_Post $case): array {
    return json_decode($case->post_content,true,16,JSON_THROW_ON_ERROR);
}
function lock_order(int $id): void {
    if (!\StockifyBD\Commerce\COD\lock_attempt(hash('sha256','case:'.get_current_blog_id().':'.$id))) {
        throw new \DomainException('This order is being updated. Reload and try again.',409);
    }
}
function image_evidence(array $file): string {
    if (!$file || ($file['error'] ?? null)===UPLOAD_ERR_NO_FILE) return '';
    $path=$file['tmp_name'] ?? '';
    if (($file['error'] ?? null)!==UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path) || filesize($path)>2*MB_IN_BYTES) {
        throw new \DomainException('Choose a JPEG or PNG photo smaller than 2 MB.');
    }
    $size=@getimagesize($path);
    if (!$size || !in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true) || $size[0]*$size[1]>6000000 || !function_exists('imagecreatefromstring')) {
        throw new \DomainException('Choose a JPEG or PNG of up to six megapixels.');
    }
    $src=@imagecreatefromstring(file_get_contents($path));
    if (!$src) throw new \DomainException('The photo could not be decoded.');
    $ratio=min(1,800/max($size[0],$size[1]));
    $w=max(1,(int)round($size[0]*$ratio)); $h=max(1,(int)round($size[1]*$ratio));
    $out=imagecreatetruecolor($w,$h);
    imagefill($out,0,0,imagecolorallocate($out,255,255,255));
    imagecopyresampled($out,$src,0,0,0,0,$w,$h,$size[0],$size[1]);
    ob_start(); $ok=imagejpeg($out,null,75); $bytes=ob_get_clean();
    if (!$ok || !$bytes || strlen($bytes)>180*KB_IN_BYTES) throw new \DomainException('Choose a smaller photo.');
    return base64_encode($bytes);
}
function open_case(\WC_Order $o,array $data,array $file): int {
    if (!owned($o,field($data,'key'))) throw new \DomainException('Order access could not be verified.',403);
    $token=field($data,'request_id');
    $line=absint(field($data,'item')); $quantity=field($data,'quantity'); $reason=field($data,'reason');
    $description=sanitize_textarea_field(field($data,'description'));
    $item=$o->get_items()[$line] ?? null;
    if (!wp_is_uuid($token,4) || !$item || !ctype_digit($quantity) || (int)$quantity<1 || (int)$quantity>$item->get_quantity() ||
        !isset(REASONS[$reason]) || $description==='' || mb_strlen($description)>700) throw new \DomainException('Check the item, quantity, reason and description.');
    $existing=cases($o->get_id());
    foreach ($existing as $case) {
        $prev=details($case);
        if ($case->post_name===$token) {
            if ($prev['item']!==$line || $prev['quantity']!==(int)$quantity || $prev['reason']!==$reason || $prev['description']!==$description) throw new \DomainException('Request already used.',409);
            return $case->ID;
        }
        if ($prev['item']===$line && isset(NEXT[$case->post_excerpt])) throw new \DomainException('There is already an open case for this item.',409);
    }
    if (count($existing)>=50 || !$o->has_status(['on-hold','processing','completed','refunded'])) throw new \DomainException('Contact support about this order.');
    $payload=['item'=>$line,'name'=>$item->get_name(),'quantity'=>(int)$quantity,'reason'=>$reason,'description'=>$description,'photo'=>image_evidence($file),
        'events'=>[['state'=>'requested','utc'=>gmdate('c'),'actor'=>get_current_user_id(),'note'=>'']]];
    $id=wp_insert_post(wp_slash(['post_type'=>TYPE,'post_status'=>'private','post_parent'=>$o->get_id(),'post_name'=>$token,
        'post_title'=>'Service case','post_excerpt'=>'requested','post_content'=>wp_json_encode($payload,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)]),true);
    if (is_wp_error($id) || !$id) throw new \RuntimeException('The case could not be saved.');
    return $id;
}

function update_case(\WC_Order $o,\WP_Post $case,array $data): void {
    if (!current_user_can(CAP) || $case->post_type!==TYPE || (int)$case->post_parent!==$o->get_id()) throw new \DomainException('Access denied.',403);
    $record=details($case); $to=field($data,'state'); $note=sanitize_textarea_field(field($data,'note'));
    if ((string)count($record['events'])!==field($data,'version') || !in_array($to,NEXT[$case->post_excerpt] ?? [],true)) throw new \DomainException('Case changed. Reload before continuing.',409);
    if ($note==='' || mb_strlen($note)>500) throw new \DomainException('Add an internal review note of up to 500 characters.');
    $event=['state'=>$to,'note'=>$note,'utc'=>gmdate('c'),'actor'=>get_current_user_id()];
    if ($to==='approved') {
        if (field($data,'verified')!=='yes') throw new \DomainException('Confirm inspection and the applicable policy first.');
        if (in_array($record['reason'],['defect','unopened'],true)) {
            $zone=new \DateTimeZone('Asia/Dhaka');
            $raw=field($data,'delivery');
            $delivery=\DateTimeImmutable::createFromFormat('!Y-m-d',$raw,$zone);
            $request=(new \DateTimeImmutable($record['events'][0]['utc']))->setTimezone($zone)->setTime(0,0);
            if (!$delivery || $delivery->format('Y-m-d')!==$raw || $delivery>$request || $delivery->modify('+7 days')<$request) {
                throw new \DomainException('Check the delivery date against the seven-day request window.');
            }
            $event['delivery']=$raw;
        }
    }
    if ($to==='refund') {
        $refund=wc_get_order(absint(field($data,'refund_id')));
        if (!$refund instanceof \WC_Order_Refund || $refund->get_parent_id()!==$o->get_id()) throw new \DomainException('Enter an existing Woo refund for this order.');
        $event['refund_id']=$refund->get_id();
    }
    $record['events'][]=$event;
    $result=wp_update_post(wp_slash(['ID'=>$case->ID,'post_content'=>wp_json_encode($record,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),'post_excerpt'=>$to]),true);
    if (is_wp_error($result) || !$result) throw new \RuntimeException('Unable to update case.');
}

function reply_error(\Throwable $e): void {
    $code=in_array($e->getCode(),[403,409],true)?$e->getCode():400;
    wp_die(esc_html($e instanceof \DomainException?$e->getMessage():'Unable to save. Reload the order to check.'),'',['response'=>$code]);
}
function submit(): void {
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST') wp_die('POST required.','',['response'=>405]);
    $data=wp_unslash($_POST); $id=absint(field($data,'order')); $key=field($data,'key');
    check_admin_referer('sbd_request_'.$id.'_'.hash('sha256',$key),'claim_nonce');
    try { lock_order($id); $o=order($id); if (!owned($o,$key)) throw new \DomainException('Access denied.',403); open_case($o,$data,$_FILES['evidence'] ?? []); }
    catch (\Throwable $e) { reply_error($e); }
    wp_safe_redirect(($o->get_customer_id()?$o->get_view_order_url():$o->get_checkout_order_received_url()).'#service-cases',303); exit;
}
add_action('admin_post_sbd_request_case',__NAMESPACE__.'\submit');
add_action('admin_post_nopriv_sbd_request_case',__NAMESPACE__.'\submit');
// Honor the same explicit erasure or permanent deletion operation as the parent Woo order.
function erase_order_cases($order): void {
    $id=$order instanceof \WC_Order ? $order->get_id() : absint($order);
    if (!$id) return;
    lock_order($id);
    foreach (cases($id) as $case) {
        if (!wp_delete_post($case->ID,true)) throw new \RuntimeException('Case erasure failed. Retry this order.');
    }
}
add_action('woocommerce_privacy_before_remove_order_personal_data',__NAMESPACE__.'\erase_order_cases');
add_action('woocommerce_before_delete_order',__NAMESPACE__.'\erase_order_cases');

require_once __DIR__.'/claims-screen.php';
