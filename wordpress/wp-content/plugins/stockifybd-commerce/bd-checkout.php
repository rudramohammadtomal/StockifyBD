<?php
namespace StockifyBD\Commerce\Checkout;

defined('ABSPATH') || exit;

// Keep the native Woo district codes for validation, order storage and zone matching.
add_filter('woocommerce_states', static function (array $countries): array {
    $names = [
        'BD-01' => 'বান্দরবান',
        'BD-02' => 'বরগুনা',
        'BD-03' => 'বগুড়া',
        'BD-04' => 'ব্রাহ্মণবাড়িয়া',
        'BD-05' => 'বাগেরহাট',
        'BD-06' => 'বরিশাল',
        'BD-07' => 'ভোলা',
        'BD-08' => 'কুমিল্লা',
        'BD-09' => 'চাঁদপুর',
        'BD-10' => 'চট্টগ্রাম',
        'BD-11' => 'কক্সবাজার',
        'BD-12' => 'চুয়াডাঙ্গা',
        'BD-13' => 'ঢাকা',
        'BD-14' => 'দিনাজপুর',
        'BD-15' => 'ফরিদপুর',
        'BD-16' => 'ফেনী',
        'BD-17' => 'গোপালগঞ্জ',
        'BD-18' => 'গাজীপুর',
        'BD-19' => 'গাইবান্ধা',
        'BD-20' => 'হবিগঞ্জ',
        'BD-21' => 'জামালপুর',
        'BD-22' => 'যশোর',
        'BD-23' => 'ঝিনাইদহ',
        'BD-24' => 'জয়পুরহাট',
        'BD-25' => 'ঝালকাঠি',
        'BD-26' => 'কিশোরগঞ্জ',
        'BD-27' => 'খুলনা',
        'BD-28' => 'কুড়িগ্রাম',
        'BD-29' => 'খাগড়াছড়ি',
        'BD-30' => 'কুষ্টিয়া',
        'BD-31' => 'লক্ষ্মীপুর',
        'BD-32' => 'লালমনিরহাট',
        'BD-33' => 'মানিকগঞ্জ',
        'BD-34' => 'ময়মনসিংহ',
        'BD-35' => 'মুন্সীগঞ্জ',
        'BD-36' => 'মাদারীপুর',
        'BD-37' => 'মাগুরা',
        'BD-38' => 'মৌলভীবাজার',
        'BD-39' => 'মেহেরপুর',
        'BD-40' => 'নারায়ণগঞ্জ',
        'BD-41' => 'নেত্রকোনা',
        'BD-42' => 'নরসিংদী',
        'BD-43' => 'নড়াইল',
        'BD-44' => 'নাটোর',
        'BD-45' => 'চাঁপাইনবাবগঞ্জ',
        'BD-46' => 'নীলফামারী',
        'BD-47' => 'নোয়াখালী',
        'BD-48' => 'নওগাঁ',
        'BD-49' => 'পাবনা',
        'BD-50' => 'পিরোজপুর',
        'BD-51' => 'পটুয়াখালী',
        'BD-52' => 'পঞ্চগড়',
        'BD-53' => 'রাজবাড়ী',
        'BD-54' => 'রাজশাহী',
        'BD-55' => 'রংপুর',
        'BD-56' => 'রাঙ্গামাটি',
        'BD-57' => 'শেরপুর',
        'BD-58' => 'সাতক্ষীরা',
        'BD-59' => 'সিরাজগঞ্জ',
        'BD-60' => 'সিলেট',
        'BD-61' => 'সুনামগঞ্জ',
        'BD-62' => 'শরীয়তপুর',
        'BD-63' => 'টাঙ্গাইল',
        'BD-64' => 'ঠাকুরগাঁও',
    ];
    foreach ($countries['BD'] ?? [] as $code => $english) {
        if (isset($names[$code])) $countries['BD'][$code] = trim($english) . ' / ' . $names[$code];
    }
    return $countries;
});

add_filter('woocommerce_get_country_locale', static function ($locale) {
    $bd = [
        'phone'=>['label'=>'Mobile number / মোবাইল নম্বর','required'=>true,'hidden'=>false,'priority'=>25],
        'first_name'=>['label'=>'Recipient name / প্রাপকের নাম', 'required'=>true, 'class'=>['form-row-wide']],
        'last_name'=>['required'=>false, 'hidden'=>true],
        'company'=>['required'=>false, 'hidden'=>true],
        'state'=>['label'=>'District / জেলা', 'required'=>true, 'priority'=>45],
        'city'=>['label'=>'Area, thana or upazila / এলাকা', 'required'=>true, 'priority'=>50],
        'address_1'=>['label'=>'Full address / পূর্ণ ঠিকানা', 'placeholder'=>'House, road or village / বাড়ি, রাস্তা বা গ্রাম', 'required'=>true, 'priority'=>55],
        'address_2'=>['label'=>'Landmark / পরিচিত স্থান', 'placeholder'=>'Nearby landmark', 'required'=>false],
        'postcode'=>['required'=>false,'hidden'=>true],
    ];
    foreach ($bd as $field=>$settings) $locale['BD'][$field] = array_merge($locale['BD'][$field] ?? [], $settings);
    return $locale;
});

add_filter('woocommerce_checkout_fields', static function ($fields) {
    if (array_keys(WC()->countries->get_allowed_countries()) === ['BD']) {
        unset($fields['billing']['billing_last_name'], $fields['shipping']['shipping_last_name']);
    }
    $fields['billing']['billing_email']['required'] = false;
    $fields['billing']['billing_phone']['label'] = 'Mobile number / মোবাইল নম্বর';
    $fields['billing']['billing_phone']['priority'] = 25;
    $fields['billing']['billing_phone']['required'] = true;
    return $fields;
});

function mobile(string $input): string {
    $value = strtr($input, array_combine(preg_split('//u', '০১২৩৪৫৬৭৮৯', -1, PREG_SPLIT_NO_EMPTY), str_split('0123456789')));
    $value = preg_replace('/[\s()\-]+/u', '', $value);
    return preg_match('/^(?:0|\+880|00880|880)(1[0-9]{9})$/D', $value, $m) ? '+880' . $m[1] : '';
}
add_filter('woocommerce_checkout_posted_data', static function ($data) {
    if (($data['billing_country'] ?? '') === 'BD') {
        $number = mobile($data['billing_phone'] ?? '');
        if ($number !== '') $data['billing_phone'] = $number;
    }
    return $data;
});
add_action('woocommerce_after_checkout_validation', static function ($data, $errors) {
    if (($data['billing_country'] ?? '') === 'BD' && !empty($data['billing_phone']) && mobile($data['billing_phone']) === '') {
        $errors->add('billing_phone_format', 'Enter a Bangladesh mobile number starting with 01 or +8801.', ['id'=>'billing_phone']);
    }
}, 10, 2);
