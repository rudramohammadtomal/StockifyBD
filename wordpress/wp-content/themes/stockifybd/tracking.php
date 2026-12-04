<?php
namespace StockifyBD\Courier\Tracking;
defined('ABSPATH') || exit;
$t = static fn(string $en, string $bn): string => esc_html(label($en,$bn));
$time = static function (int $stamp): string {
    $zone = new \DateTimeZone('Asia/Dhaka');
    return '<time datetime="'.esc_attr(gmdate('c',$stamp)).'">'.esc_html(wp_date('d M Y · H:i',$stamp,$zone)).'</time>';
};
$account = wc_get_account_endpoint_url('orders');
$view_url = $order ? (is_user_logged_in() ? track_link($order) : route_url()) : route_url();
$switch = $id !== '' && ctype_digit($id) ? add_query_arg('order',$id,route_url()) : $view_url;
$contact = get_page_by_path('contact');
?>
<!doctype html>
<html lang="<?php echo esc_attr(language()); ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title><?php echo $t('Track order','অর্ডার ট্র্যাক করুন'); ?> · StockifyBD</title>
<link rel="stylesheet" href="<?php echo esc_url(get_theme_file_uri('/assets/tracking.css')); ?>"><script defer src="<?php echo esc_url(get_theme_file_uri('/assets/tracking.js')); ?>"></script></head>
<body data-guest="<?php echo is_user_logged_in()?'0':'1'; ?>" data-exchange="<?php echo esc_url($target); ?>"><a class="skip" href="#tracking"><?php echo $t('Skip to tracking','ট্র্যাকিংয়ে যান'); ?></a>
<header><div class="wrap mast"><a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('/assets/stockify-logo-transparent.png')); ?>" alt="StockifyBD"></a>
<nav><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php echo $t('Shop','শপ'); ?></a><a href="<?php echo esc_url($account); ?>"><?php echo $t('My orders','আমার অর্ডার'); ?></a></nav>
<a class="language" lang="<?php echo language()==='en'?'bn':'en'; ?>" href="<?php echo esc_url(language()==='en' ? add_query_arg('lang','bn',$switch) : $switch); ?>"><?php echo language()==='en'?'বাংলা':'English'; ?></a></div></header>
<main class="wrap" id="tracking"><h1><?php echo $t('Track order','অর্ডার ট্র্যাক করুন'); ?></h1>
<?php if ($message): ?><p class="notice" role="alert"><?php echo esc_html($message); ?></p><?php endif; ?>
<?php if ($data): ?>
<section class="overview"><div class="overview-top"><span><?php echo $t('Delivery status','ডেলিভারির অবস্থা'); ?></span><span class="reference"><?php echo $t('Order','অর্ডার').' '.esc_html($data['ref']); ?></span></div>
<h2><?php echo esc_html($data['title']); ?></h2>
<?php if ($data['observed']): ?><p><?php echo $t('Last checked','সর্বশেষ যাচাই').' '.$time($data['observed']).' · '.$t('Dhaka','ঢাকা'); ?></p><?php else: ?><p><?php echo $t('A verified courier update is pending.','কুরিয়ারের যাচাইকৃত তথ্যের অপেক্ষায়।'); ?></p><?php endif; ?></section>
<?php if ($data['stale']): ?><p class="notice"><?php echo $t('The cached update is over 24 hours old. The parcel status may have changed.','সংরক্ষিত তথ্য ২৪ ঘণ্টার বেশি পুরোনো। পার্সেলের অবস্থা বদলে থাকতে পারে।'); ?></p><?php endif; ?>
<?php if ($data['sync_problem']): ?><p class="notice"><?php echo $t('The latest check could not confirm a new status. Showing the last verified update.','সর্বশেষ যাচাইয়ে নতুন অবস্থা নিশ্চিত হয়নি। সর্বশেষ নিশ্চিত তথ্য দেখানো হচ্ছে।'); ?></p><?php endif; ?>
<div class="grid"><section class="card events"><div class="section-head"><h2><?php echo $data['status_only'] ? $t('Status observations','স্টোরের দেখা অবস্থা') : $t('Courier updates','কুরিয়ারের তথ্য'); ?></h2><span class="tag"><?php echo $t('Mock courier','পরীক্ষামূলক কুরিয়ার'); ?></span></div>
<?php if ($data['status_only']): ?><p><?php echo $t('Status only. Times show when StockifyBD observed a change.','শুধু অবস্থা পাওয়া যায়। পরিবর্তনটি StockifyBD কখন দেখেছে সেই সময় দেওয়া আছে।'); ?></p><?php endif; ?>
<?php if ($data['partial']): ?><p><?php echo $t('Showing the latest 50 updates.','সর্বশেষ ৫০টি আপডেট দেখানো হচ্ছে।'); ?></p><?php endif; ?>
<?php if ($data['history']): ?><ol class="timeline"><?php foreach ($data['history'] as [$title,$stamp,$hub,$next]): ?><li><strong><?php echo esc_html($title); ?></strong><?php echo $time($stamp); ?><?php if ($hub): ?><span><?php echo esc_html($hub); ?></span><?php endif; ?><?php if ($next): ?><span><?php echo $t('Next hub','পরবর্তী হাব').' · '.esc_html($next); ?></span><?php endif; ?></li><?php endforeach; ?></ol>
<?php else: ?><p><?php echo $data['booked'] ? $t('Status only. The courier has supplied no event history.','শুধু বর্তমান অবস্থা পাওয়া গেছে। কুরিয়ারের ঘটনার ইতিহাস আসেনি।') : $t('Courier events will appear here when available.','কুরিয়ারের তথ্য পাওয়া গেলে এখানে দেখাবে।'); ?></p><?php endif; ?>
<p class="muted"><?php echo $t('Times shown in Dhaka time (UTC+6).','সময় ঢাকার স্থানীয় সময়ে (UTC+6)।'); ?></p>
<a class="refresh" data-refresh href="<?php echo esc_url(language()==='bn'?add_query_arg('lang','bn',$view_url):$view_url); ?>" data-loading="<?php echo $t('Refreshing…','হালনাগাদ হচ্ছে…'); ?>"><?php echo $t('Refresh tracking','ট্র্যাকিং হালনাগাদ করুন'); ?></a></section>
<aside class="card parcel"><h2><?php echo $t('Parcel details','পার্সেলের বিবরণ'); ?></h2><p class="field"><?php echo $t('Tracking code','ট্র্যাকিং কোড'); ?></p>
<?php if ($data['code']): ?><div class="code"><strong id="parcel-code"><?php echo esc_html($data['code']); ?></strong><button hidden type="button" id="copy" data-copied="<?php echo $t('Copied','কপি হয়েছে'); ?>"><?php echo $t('Copy','কপি'); ?></button></div>
<?php else: ?><p><?php echo $t('Code unavailable','কোড পাওয়া যায়নি'); ?></p><?php endif; ?>
<p class="field"><?php echo $t('Last reported location','সর্বশেষ জানানো অবস্থান'); ?></p><p><?php echo $data['location'] ? esc_html($data['location']) : $t('Not provided by courier','কুরিয়ার জানায়নি'); ?></p>
<a href="https://www.steadfast.com.bd/tracking" rel="external noreferrer"><?php echo $t('Track on Steadfast','Steadfast-এ ট্র্যাক করুন'); ?> ↗</a></aside>
<section class="card store"><div class="section-head"><h2><?php echo $t('Store updates','স্টোরের তথ্য'); ?></h2><span class="tag neutral">StockifyBD</span></div><ol class="timeline"><?php foreach ($data['store'] as [$title,$stamp]): ?><li><strong><?php echo esc_html($title); ?></strong><?php echo $time($stamp); ?></li><?php endforeach; ?></ol></section></div>
<?php elseif ($link): ?><section class="card entry"><h2><?php echo $t('Your private tracking link','আপনার ব্যক্তিগত ট্র্যাকিং লিঙ্ক'); ?></h2><p><?php echo $t('Open this single-use link on the device where you want to track your parcel. It expires in seven days.','যে ডিভাইসে পার্সেল ট্র্যাক করবেন সেখানে এই একবার ব্যবহারযোগ্য লিঙ্ক খুলুন। মেয়াদ সাত দিন।'); ?></p><a class="button" id="open-private" href="<?php echo esc_url($link); ?>"><?php echo $t('Open tracking','ট্র্যাকিং খুলুন'); ?></a>
<noscript><form method="post" action="<?php echo esc_url($target); ?>"><input type="hidden" name="intent" value="exchange"><input type="hidden" name="access" value="<?php echo esc_attr($link); ?>"><button type="submit"><?php echo $t('View delivery status','ডেলিভারির অবস্থা দেখুন'); ?></button></form></noscript></section>
<?php elseif (is_user_logged_in()): ?><section class="card entry"><h2><?php echo $t('Track an account order','অ্যাকাউন্টের অর্ডার ট্র্যাক করুন'); ?></h2><p><?php echo $t('Choose an order from your purchase history.','অর্ডার তালিকা থেকে একটি অর্ডার বেছে নিন।'); ?></p><a class="button" href="<?php echo esc_url($account); ?>"><?php echo $t('Open my orders','আমার অর্ডার খুলুন'); ?></a></section>
<?php else: ?><section class="card entry"><h2><?php echo $t('Track a guest order','গেস্ট অর্ডার ট্র্যাক করুন'); ?></h2><p><?php echo $t('Get a private tracking link from your order confirmation and paste it below.','অর্ডার নিশ্চিতকরণ থেকে আপনার ব্যক্তিগত ট্র্যাকিং লিঙ্ক নিয়ে নিচে দিন।'); ?></p><form id="access-form" action="<?php echo esc_url($target); ?>" method="post"><input type="hidden" name="intent" value="exchange"><label for="access"><?php echo $t('Private tracking link','ব্যক্তিগত ট্র্যাকিং লিঙ্ক'); ?></label><input type="password" autocomplete="off" id="access" name="access" required maxlength="2048"><button class="button" type="submit"><?php echo $t('View delivery status','ডেলিভারির অবস্থা দেখুন'); ?></button></form><p><a href="<?php echo esc_url($account); ?>"><?php echo $t('Sign in to see your orders','নিজের অর্ডার দেখতে সাইন ইন করুন'); ?></a></p></section><?php endif; ?>
<footer><strong><?php echo $t('Need help with your order?','অর্ডারে সাহায্য লাগবে?'); ?></strong> <?php if ($contact && $contact->post_status==='publish'): ?><a href="<?php echo esc_url(get_permalink($contact)); ?>"><?php echo $t('Contact StockifyBD','StockifyBD-র সাথে যোগাযোগ করুন'); ?></a><?php else: echo $t('Contact StockifyBD through the channel where you placed your order.','যে মাধ্যমে অর্ডার করেছেন সেখানে StockifyBD-র সাথে যোগাযোগ করুন।'); endif; ?></footer></main></body></html>
