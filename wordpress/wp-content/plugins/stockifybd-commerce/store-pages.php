<?php
namespace StockifyBD\Commerce\Pages;

defined('ABSPATH') || exit;

const PAGE_MAP = 'stockifybd_store_pages';
const PHONE = '01410702527';

function definitions(): array {
    return [
        'about-us'=>['About StockifyBD','আমাদের সম্পর্কে',[
            ['Shopping with StockifyBD','StockifyBD is a single online store serving customers across Bangladesh. Browse electronics, accessories and other products by name, brand, model or SKU.','StockifyBD বাংলাদেশের ক্রেতাদের জন্য একটি অনলাইন স্টোর। নাম, ব্র্যান্ড, মডেল বা SKU দিয়ে ইলেকট্রনিকস, অ্যাকসেসরিজ ও অন্যান্য পণ্য খুঁজুন।'],
            ['Availability before dispatch','Some items are sourced after you order. We check availability before packing. If we cannot source your item, we will call you within two days of your order.','কিছু পণ্য অর্ডারের পরে সংগ্রহ করা হয়। প্যাক করার আগে মজুত যাচাই করি। আপনার পণ্যটি সংগ্রহ করা না গেলে অর্ডারের দুই দিনের মধ্যে আপনাকে ফোন করব।'],
        ]],
        'terms-and-conditions'=>['Terms and conditions','কেনাকাটার শর্তাবলি',[
            ['Placing an order','Check the model, variant, quantity, price and delivery district before placing your order. Your confirmation records the request. We check supplier availability before dispatch. If your item is unavailable, we will call within two days of your order. You can cancel your unpaid COD order or choose an available product with similar specifications in the same price range. We will confirm the model and exact price with you before sending a substitute.','অর্ডারের আগে মডেল, ভ্যারিয়েন্ট, পরিমাণ, মূল্য ও জেলা মিলিয়ে নিন। নিশ্চিতকরণে আপনার অনুরোধটি নথিভুক্ত হয়। পাঠানোর আগে আমরা সরবরাহ নিশ্চিত করি। পণ্যটি পাওয়া না গেলে অর্ডারের দুই দিনের মধ্যে আপনাকে ফোন করব। আপনি টাকা দেওয়ার আগে ক্যাশ অন ডেলিভারি অর্ডার বাতিল করতে পারেন। চাইলে একই দামের সীমার মধ্যে কাছাকাছি বৈশিষ্ট্যের অন্য পণ্য বেছে নিতে পারেন। বিকল্প পণ্য পাঠানোর আগে মডেল ও সঠিক দাম জানিয়ে আপনার সম্মতি নেব।'],
            ['Price and payment','Prices and delivery charges are shown in Bangladeshi taka. Pay the confirmed total in cash on delivery. If availability or the quoted price changes, we will ask before sending a different item or charging a different amount.','মূল্য ও ডেলিভারি খরচ বাংলাদেশি টাকায় দেখানো হয়। পণ্য হাতে পেয়ে নিশ্চিত করা মোট টাকা নগদ দিন। পণ্য বা দাম বদলাতে হলে পাঠানোর আগে আপনার সম্মতি চাওয়া হবে।'],
            ['Changes and problems','For a correction, cancellation request or delivery problem, contact us with the order reference. If the parcel has already been dispatched, we will explain the available options. See Returns and refunds for the seven-day return and replacement terms. Your rights under applicable Bangladesh law continue to apply.','সংশোধন, বাতিলের অনুরোধ বা ডেলিভারি সমস্যায় অর্ডার নম্বরসহ যোগাযোগ করুন। পার্সেল পাঠানো হয়ে গেলে কী করা যায় তা জানাব। সাত দিনের ফেরত ও বদলের শর্ত ফেরত ও রিফান্ড পাতায় দেখুন। বাংলাদেশের প্রযোজ্য আইনে আপনার অধিকার বহাল থাকে।'],
        ]],
        'returns-and-refunds'=>['Returns and refunds','ফেরত, বদল ও রিফান্ড',[
            ['Unopened returns within seven days','If you change your mind, contact us within seven calendar days of delivery. Keep the item unopened in its original packaging and include its accessories. You pay the return postage for a change-of-mind return.','মত বদলালে পণ্য হাতে পাওয়ার সাত ক্যালেন্ডার দিনের মধ্যে জানান। পণ্য না খুলে মূল প্যাকেট ও আনুষঙ্গিক সামগ্রীসহ রাখুন। এ ধরনের ফেরতের কুরিয়ার খরচ ক্রেতা বহন করবেন।'],
            ['Manufacturing defects','Report a manufacturing defect within seven calendar days of delivery. We will arrange inspection. If inspection confirms the fault, StockifyBD pays the return postage. We send a replacement if one is available. If we cannot replace the item, we will call you within two days of inspection. You can choose a refund or, if one is available, another product with similar specifications in the same price range. We will confirm the model and exact price with you before sending it.','উৎপাদনগত ত্রুটি থাকলে পণ্য পাওয়ার সাত ক্যালেন্ডার দিনের মধ্যে জানান। আমরা পণ্যটি পরীক্ষা করব। ত্রুটি নিশ্চিত হলে ফেরত পাঠানোর খরচ StockifyBD বহন করবে। বদলি পণ্য থাকলে তা পাঠাব। বদলি পাওয়া না গেলে পরীক্ষার দুই দিনের মধ্যে আপনাকে ফোন করব। আপনি টাকা ফেরত নিতে পারেন অথবা একই দামের সীমার মধ্যে কাছাকাছি বৈশিষ্ট্যের অন্য পণ্য থাকলে সেটি বেছে নিতে পারেন। বিকল্প পণ্য পাঠানোর আগে মডেল ও সঠিক দাম জানিয়ে আপনার সম্মতি নেব।'],
            ['Wrong or damaged delivery','Contact us as soon as you notice a wrong or damaged item. Keep the parcel, labels and accessories. A photo of the item or packaging can help us identify the problem. Please get return instructions before sending anything back. StockifyBD covers return postage for a verified wrong or damaged delivery.','ভুল বা ক্ষতিগ্রস্ত পণ্য পেলে যত দ্রুত সম্ভব জানান। প্যাকেট, লেবেল ও আনুষঙ্গিক সামগ্রী রাখুন। পণ্য বা প্যাকেটের ছবি সমস্যা শনাক্ত করতে সহায়ক। ফেরত পাঠানোর আগে আমাদের নির্দেশনা নিন। ভুল বা ক্ষতি যাচাই হলে ফেরত পাঠানোর খরচ StockifyBD বহন করবে।'],
            ['How to request a refund','Call our support number with your order reference and the item name. If a return is accepted or a replacement is unavailable, we will confirm the refundable amount, how you can receive it and when to expect it. For COD orders, agree the payout method with us directly. Never share a PIN, password or one-time code.','অর্ডার নম্বর ও পণ্যের নামসহ আমাদের সাপোর্টে ফোন করুন। ফেরত গৃহীত হলে বা বদলি পণ্য পাওয়া না গেলে কত টাকা, কীভাবে ও কখন ফেরত পাবেন তা জানাব। ক্যাশ অন ডেলিভারি অর্ডারের রিফান্ড পদ্ধতি আমাদের সঙ্গে সরাসরি ঠিক করুন। পিন, পাসওয়ার্ড বা ওটিপি কাউকে দেবেন না।'],
        ]],
        'cookie-policy'=>['Cookie policy','কুকি নীতি',[
            ['Basket and checkout','Cookies are small records saved by your browser. WooCommerce uses cart indicators and a session identifier to remember the basket as you move between pages. Blocking these can interrupt checkout.','কুকি হলো ব্রাউজারে রাখা ছোট রেকর্ড। এক পাতা থেকে অন্য পাতায় গেলে কার্ট মনে রাখতে WooCommerce কার্ট সূচক ও সেশন আইডি ব্যবহার করে। এগুলো বন্ধ করলে চেকআউটে সমস্যা হতে পারে।'],
            ['Sign-in and private delivery tracking','WordPress uses authentication cookies when you sign in. Opening a private guest tracking link starts a separate 30-minute tracking session. Its cookie is limited to the tracking page. Clearing it ends access from that browser. You can request a fresh link from your order confirmation.','সাইন ইন করলে WordPress পরিচয় যাচাইয়ের কুকি ব্যবহার করে। গেস্ট ট্র্যাকিং লিঙ্ক খুললে ৩০ মিনিটের আলাদা সেশন শুরু হয়। এর কুকি কেবল ট্র্যাকিং পাতার জন্য। কুকি মুছলে সেই ব্রাউজারের প্রবেশাধিকার শেষ হয়। অর্ডার নিশ্চিতকরণ থেকে নতুন লিঙ্ক নিতে পারেন।'],
            ['Your choices','You can view, block or clear site cookies in your browser settings. Optional order-source tracking and advertising integrations are currently switched off. If that changes, we will update this notice.','ব্রাউজারের সেটিংস থেকে কুকি দেখা, বন্ধ বা মুছে ফেলা যায়। অর্ডারের উৎস শনাক্তকরণ ও বিজ্ঞাপনের ঐচ্ছিক ব্যবস্থা বর্তমানে বন্ধ। পরিবর্তন হলে এই নীতি হালনাগাদ করা হবে।'],
        ]],
        'delivery-and-payment'=>['Delivery and payment','ডেলিভারি ও পেমেন্ট',[
            ['Delivery charges','Select your district at checkout to see the delivery charge and order total. The current charge is ৳70 for Dhaka district and ৳130 for the other 63 districts.','চেকআউটে জেলা বেছে নিলে ডেলিভারি চার্জ ও মোট টাকা দেখাবে। বর্তমানে ঢাকা জেলার জন্য ৭০ টাকা এবং অন্য ৬৩ জেলার জন্য ১৩০ টাকা।'],
            ['Cash on delivery','Pay the confirmed amount when you receive the parcel. For an item sourced after ordering, contact us if you need to check availability before ordering.','পার্সেল হাতে পেয়ে নিশ্চিত করা টাকা পরিশোধ করুন। অর্ডারের পরে সংগ্রহ করা হয় এমন পণ্য কেনার আগে মজুত জানতে আমাদের সঙ্গে যোগাযোগ করতে পারেন।'],
        ]],
        'contact'=>['Contact StockifyBD','যোগাযোগ',[
            ['Order support','Call StockifyBD for help choosing a model, correcting an order or arranging a return. For an existing order, have the order reference ready.','মডেল বাছাই, অর্ডার সংশোধন বা পণ্য ফেরত দিতে StockifyBD-তে ফোন করুন। আগের অর্ডারের জন্য অর্ডার নম্বর কাছে রাখুন।'],
        ]],
        'shopping-faq'=>['Shopping FAQ','সাধারণ প্রশ্ন',[
            ['Can I order as a guest?','Yes. You can check out with cash on delivery without creating an account. Keep the order confirmation so you can find your private tracking link.','হ্যাঁ। অ্যাকাউন্ট না খুলেই ক্যাশ অন ডেলিভারিতে অর্ডার করতে পারেন। ব্যক্তিগত ট্র্যাকিং লিঙ্ক পেতে অর্ডার নিশ্চিতকরণটি সংরক্ষণ করুন।'],
            ['Is every item ready to ship?','Some items are available to order and sourced on request. We check supply before packing. If we cannot source your item, we will call within two days of your order so you can cancel or consider a similar product in the same price range.','কিছু পণ্য অর্ডারের পরে সংগ্রহ করা হয়। প্যাক করার আগে সরবরাহ যাচাই করি। পণ্য সংগ্রহ করা না গেলে অর্ডারের দুই দিনের মধ্যে ফোন করব। তখন আপনি অর্ডার বাতিল করতে পারেন অথবা একই দামের সীমার মধ্যে কাছাকাছি বৈশিষ্ট্যের অন্য পণ্য দেখতে পারেন।'],
            ['How do I get help after delivery?','Call with the order number and a description of the issue. For manufacturing defects, contact us within seven days of delivery.','ডেলিভারির পরে সমস্যা হলে অর্ডার নম্বর ও সমস্যার বিবরণসহ ফোন করুন। উৎপাদনগত ত্রুটি থাকলে পণ্য পাওয়ার সাত দিনের মধ্যে জানান।'],
        ]],
    ];
}

function page_body(array $page): string {
    [, $bangla,$sections]=$page;
    $blocks=[];
    foreach ($sections as [$title,$en,$bn]) {
        $blocks[]='<!-- wp:heading --><h2 class="wp-block-heading">'.esc_html($title).'</h2><!-- /wp:heading -->';
        $blocks[]='<!-- wp:paragraph --><p>'.esc_html($en).'</p><!-- /wp:paragraph -->';
    }
    $translation='';
    foreach ($sections as [,,$bn]) $translation.='<p>'.esc_html($bn).'</p>';
    $blocks[]='<!-- wp:html --><details lang="bn" class="translation"><summary>বাংলা · '.esc_html($bangla).'</summary>'.$translation.'</details><!-- /wp:html -->';
    $blocks[]='<!-- wp:paragraph --><p>StockifyBD support · <a href="tel:+88'.PHONE.'">'.PHONE.'</a></p><!-- /wp:paragraph -->';
    return implode("\n\n",$blocks);
}

function provision(bool $preview): array {
    if ($preview && (wp_get_environment_type()!=='local' || !in_array(wp_parse_url(home_url(),PHP_URL_HOST),['127.0.0.1','localhost'],true))) {
        throw new \RuntimeException('Local preview requires a loopback development store.');
    }
    $map=(array)get_option(PAGE_MAP,[]);
    foreach (definitions() as $slug=>$page) {
        $existing=isset($map[$slug]) ? get_post((int)$map[$slug]) : null;
        if ($existing && $existing->post_type==='page' && $existing->post_status!=='trash' && get_post_meta($existing->ID,'_sbd_store_page',true)===$slug) continue;
        $existing=get_page_by_path($slug,OBJECT,'page');
        if ($existing) {
            if (get_post_meta($existing->ID,'_sbd_store_page',true)===$slug) $map[$slug]=$existing->ID;
            else throw new \RuntimeException('Existing page needs owner review: '.$slug);
        } else {
            $id=wp_insert_post(['post_type'=>'page','post_status'=>$preview?'publish':'draft','post_name'=>$slug,'post_title'=>$page[0],
                'post_content'=>page_body($page),'meta_input'=>['_sbd_store_page'=>$slug,'_sbd_local_policy_preview'=>$preview?'yes':'no']],true);
            if (is_wp_error($id)) throw new \RuntimeException('Could not create page: '.$slug);
            $map[$slug]=$id;
        }
        update_option(PAGE_MAP,$map,false);
    }
    return $map;
}

// With plain permalinks WordPress can resolve an unknown path to the homepage.
// Preserve registered query routes and recognize real pages before declaring a miss.
add_action('parse_request',static function (\WP $request) {
    if (get_option('permalink_structure') || array_diff_key($request->query_vars,['error'=>true]) || $request->matched_rule) return;
    $uri = (string)wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? '/'),PHP_URL_PATH);
    $base = trailingslashit((string)wp_parse_url(home_url('/'),PHP_URL_PATH));
    if (!str_starts_with($uri,$base)) return;
    $path = trim(substr($uri,strlen($base)),'/');
    if ($path==='' || $path==='index.php') return;
    $page = get_page_by_path($path,OBJECT,'page');
    $request->query_vars = $page && $page->post_status==='publish' ? ['page_id'=>(int)$page->ID] : ['error'=>'404'];
},99);

function page_links(array $slugs): void {
    $map=(array)get_option(PAGE_MAP,[]);
    foreach($slugs as $slug) {
        $page=isset($map[$slug])?get_post((int)$map[$slug]):null;
        if ($page && $page->post_status==='publish' && $page->post_type==='page') {
            echo '<a href="'.esc_url(get_permalink($page)).'">'.esc_html(get_the_title($page)).'</a> ';
        }
    }
}

add_action('stockifybd_help_navigation', static function () { page_links(array_keys((array)get_option(PAGE_MAP,[]))); });
add_action('woocommerce_review_order_before_submit',static function () {
    echo '<p class="checkout-help">';
    page_links(['terms-and-conditions','delivery-and-payment','returns-and-refunds','cookie-policy']);
    echo '</p>';
});
add_filter('wp_robots', static function ($robots) {
    if (is_page() && get_post_meta(get_queried_object_id(),'_sbd_local_policy_preview',true)==='yes') {
        unset($robots['index']); $robots['noindex']=true;
    }
    return $robots;
});
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('stockifybd pages setup',static function ($args,$options) {
        $map=provision(isset($options['local-preview']));
        \WP_CLI::success(count($map).' editable store pages registered.');
    });
}
