<?php
use StockifyBD\Commerce\Media as M;

if (wp_get_environment_type()!=='local' || DB_NAME!=='stockifybd_hpos_fixture' || !getenv('SBD_LAB_SITE') ||
    realpath(ABSPATH)!==realpath(getenv('SBD_LAB_SITE')) || !WP_HTTP_BLOCK_EXTERNAL ||
    trim(file_get_contents(dirname(ABSPATH).'/fixture-marker'))!=='stockifybd-wc002-offline-v1') WP_CLI::error('Disposable offline store required.');
require_once ABSPATH.'wp-admin/includes/image.php';
function media_check($ok,$label) { if (!$ok) WP_CLI::error($label); WP_CLI::log('PASS '.$label); }
$product=new WC_Product_Simple(); $product->set_name('Photo fixture'); $product->set_regular_price('50'); $product->save();
$upload=wp_upload_dir();
$pixels=imagecreatetruecolor(3000,2200);
imagefilledrectangle($pixels,0,0,2999,2199,imagecolorallocate($pixels,176,76,24));
$file=$upload['path'].'/wc017-photo.jpg';
imagejpeg($pixels,$file,90);
$id=wp_insert_attachment(['post_title'=>'Fixture orange','post_mime_type'=>'image/jpeg','post_status'=>'inherit'],$file,$product->get_id());
wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$file));
$meta=wp_get_attachment_metadata($id);
$allowed=M\PRODUCT_SIZES; $actual=array_keys($meta['sizes']); sort($allowed);sort($actual);
media_check($actual===$allowed && !wp_get_missing_image_subsizes($id),'only three Woo sizes, including during missing-size repair');
media_check(is_file(wp_get_original_image_path($id)) && $meta['original_image']==='wc017-photo.jpg' && basename(get_attached_file($id))!==$meta['original_image'],'original and scaled main both retained');
$other=new WC_Product_Simple(); $other->set_name('Second fixture'); $other->set_regular_price('70'); $other->set_image_id($id);$other->save();
$product->set_image_id($id); $product->save();
media_check(wc_get_product($other->get_id())->get_image_id()===wc_get_product($product->get_id())->get_image_id(),'two products share one attachment');
$before=M\inventory($upload['path']);
$html=wc_get_gallery_image_html($id,true);
media_check(str_contains($html,'srcset=') && str_contains($html,'data-large_image=') && str_contains($html,'-scaled.jpg'),'Woo gallery, responsive source candidates and full zoom URL');
foreach (['woocommerce_thumbnail','woocommerce_gallery_thumbnail','woocommerce_single','full','large'] as $size) {
    $url=wp_get_attachment_image_url($id,$size);
    media_check($url && is_file($upload['path'].'/'.basename($url)),'real file for '.$size);
}
media_check(M\inventory($upload['path'])===$before,'storefront reads create zero files');
media_check(isset(M\product_sizes(['large'=>[]],[],0)['large']),'editorial image sizes preserved');
media_check(M\budget(69,100,1)['status']==='warning' && M\budget(84,100,1)['status']==='critical' &&
    M\budget(94,100,1)['status']==='stop' && M\budget(0,0,1)['status']==='unknown','projected quota boundaries and unknown quota');
$bytes='fixture bytes';$hash=hash('sha256',$bytes);$shard=substr($hash,0,2);
$folder=$upload['basedir'].'/catalog/'.$shard;wp_mkdir_p($folder);
$main=$folder.'/'.$hash.'.webp';$temp=$folder.'/'.$hash.'.123.tmp';$different=$folder.'/'.$hash.'.456.tmp';
file_put_contents($main,$bytes);file_put_contents($temp,$bytes);file_put_contents($different,strrev($bytes));
touch($temp,time()-8*DAY_IN_SECONDS);touch($different,time()-8*DAY_IN_SECONDS);
WP_CLI::runcommand('stockifybd media cleanup --shard='.$shard,['launch'=>false]);
media_check(is_file($temp),'default cleanup is a dry run');
WP_CLI::runcommand('stockifybd media cleanup --apply --yes --shard='.$shard,['launch'=>false]);
media_check(!is_file($temp) && is_file($different) && is_file($main),'fixture cleanup preserves original and different bytes');
