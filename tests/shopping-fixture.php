<?php
if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' || realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE'))) WP_CLI::error('Disposable fixture required.');
wp_set_current_user(get_users(['role'=>'administrator','number'=>1])[0]->ID);
$_POST=['sbd_browse_nonce'=>wp_create_nonce('sbd_browse_category'),'sbd_browse'=>'1'];
$id=wp_insert_term('Fixture offers','product_cat')['term_id']; $_POST=[];
$p=new WC_Product_Simple();$p->set_name('Fixture offer');$p->set_status('publish');$p->set_regular_price('75');$p->set_category_ids([$id]);$p->save();
$user=wp_insert_user(['user_login'=>'fixture_shopper','display_name'=>'Samira','role'=>'customer','user_pass'=>wp_generate_password(40)]);
if (is_wp_error($user)) WP_CLI::error('Synthetic customer creation failed');
echo wp_json_encode(['name'=>LOGGED_IN_COOKIE,'cookie'=>wp_generate_auth_cookie($user,time()+600,'logged_in'),'url'=>wc_get_page_permalink('myaccount')]);
