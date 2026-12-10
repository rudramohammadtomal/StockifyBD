<?php
use StockifyBD\Commerce\Pages;

$marker = dirname(ABSPATH).'/fixture-marker';
if (!defined('WP_CLI') || !WP_CLI || DB_NAME !== 'stockifybd_hpos_fixture' || wp_get_environment_type() !== 'local' ||
    realpath(ABSPATH) !== realpath((string)getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL || !DISABLE_WP_CRON ||
    !is_file($marker) || trim(file_get_contents($marker)) !== 'stockifybd-wc002-offline-v1') WP_CLI::error('Offline fixture required.');

// Return these short-lived fixture cookies through the local browser runner's pipe only.
function gallery_login(int $user): array {
    $expiry = time() + HOUR_IN_SECONDS;
    $token = WP_Session_Tokens::get_instance($user)->create($expiry);
    return [
        ['name'=>LOGGED_IN_COOKIE, 'value'=>wp_generate_auth_cookie($user, $expiry, 'logged_in', $token)],
        ['name'=>AUTH_COOKIE, 'value'=>wp_generate_auth_cookie($user, $expiry, 'auth', $token)],
    ];
}
$admin = (int)get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0];
$customer = wp_insert_user(['user_login'=>'sample_shopper','user_pass'=>wp_generate_password(40),
    'display_name'=>'Sample shopper','role'=>'customer']);
if (is_wp_error($customer)) WP_CLI::error('Could not create sample customer.');
update_user_meta($customer,'show_admin_bar_front','false');
$product = new WC_Product_Simple();
$product->set_name('Studio headphones');
$product->set_regular_price('850');
$product->save();
$order = wc_create_order(['customer_id'=>$customer]);
$line = $order->add_product($product);
$order->set_payment_method('cod');
$order->set_payment_method_title('Cash on delivery');
$order->set_currency('BDT');
$order->set_status('on-hold');
$order->calculate_totals();
$order->save();
wp_set_current_user($customer);
$case = \StockifyBD\Commerce\Claims\open_case($order, ['request_id'=>wp_generate_uuid4(), 'item'=>(string)$line,
    'quantity'=>'1','reason'=>'warranty','description'=>'Please check the left earpiece.'], []);
wp_set_current_user(0);
$pages = [];
function gallery_page(string $name, string $url, string $selector, string $label, string $role='guest'): array {
    return compact('name','url','selector','label','role');
}
foreach (Pages\provision(true) as $slug=>$id) {
    $pages[] = gallery_page($slug, get_permalink($id), 'h1', get_the_title($id));
}
foreach (['sample-page'=>'page','hello-world'=>'post'] as $slug=>$type) {
    $item = get_page_by_path($slug, OBJECT, $type);
    if ($item && $item->post_status === 'publish') $pages[] = gallery_page($slug, get_permalink($item), 'h1', get_the_title($item));
}
$campaign = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Headphone collection',
    'post_content'=>'[products ids="'.$product->get_id().'"]'],true);
if (is_wp_error($campaign)) WP_CLI::error('Could not create sample campaign.');
update_post_meta($campaign,'_wp_page_template','campaign.php');
$pages[] = gallery_page('campaign', get_permalink($campaign), '.campaign-page h1','Headphone collection');
$pages[] = gallery_page('tracking-entry', \StockifyBD\Courier\Tracking\route_url(),'#tracking h1','');
$pages[] = gallery_page('tracking-bangla', add_query_arg('lang','bn',\StockifyBD\Courier\Tracking\route_url()),'#tracking h1','');
$pages[] = gallery_page('empty-search',add_query_arg(['post_type'=>'product','s'=>'unlisted-headphone'],home_url('/')),'.woocommerce-no-products-found','');
$account = wc_get_page_permalink('myaccount');
$pages[] = gallery_page('account-login',$account,'.woocommerce-form-login','');
$pages[] = gallery_page('password-recovery',wc_lostpassword_url(),'.woocommerce-ResetPassword','');
foreach (['orders'=>'.woocommerce-orders-table','downloads'=>'.woocommerce-MyAccount-content','edit-address'=>'.woocommerce-Addresses','edit-account'=>'form.edit-account'] as $endpoint=>$selector) {
    $pages[] = gallery_page('account-'.$endpoint,wc_get_account_endpoint_url($endpoint),$selector,'','customer');
}
$pages[] = gallery_page('account-view-order',$order->get_view_order_url(),'.woocommerce-order-details','','customer');
foreach (['billing','shipping'] as $kind) {
    $pages[] = gallery_page('address-'.$kind,wc_get_endpoint_url('edit-address',$kind,$account),'.woocommerce-MyAccount-content form','','customer');
}
foreach (['sbd-orders'=>'Order desk','sbd-courier'=>'Mock courier bookings','sbd-cod-review'=>'Mock COD reconciliation',
          'sbd-cases'=>'Returns and warranty','sbd-order-finance'=>'Order finance'] as $slug=>$label) {
    $pages[] = gallery_page($slug,add_query_arg('page',$slug,admin_url('admin.php')),'.wrap h1',$label,'staff');
}
$pages[] = gallery_page('service-case', \StockifyBD\Commerce\Claims\case_url($case), '.wrap h2', 'Case #','staff');
$pages[] = gallery_page('product-editor',add_query_arg(['post'=>$product->get_id(),'action'=>'edit'],admin_url('post.php')),'#titlediv','','staff');
foreach (['privacy-policy'=>'draft-privacy','refund_returns'=>'draft-returns'] as $slug=>$name) {
    $draft = get_page_by_path($slug);
    if ($draft && $draft->post_status === 'draft') {
        $pages[] = gallery_page($name, get_preview_post_link($draft), 'h1', $draft->post_title, 'staff');
    }
}
foreach ([403,429,500,503] as $code) {
    $pages[] = gallery_page('error-'.$code,get_theme_file_uri('/errors/'.$code.'.html'),'main h1','');
}
echo wp_json_encode(['pages'=>$pages,'customer'=>gallery_login($customer),'staff'=>gallery_login($admin)]);
