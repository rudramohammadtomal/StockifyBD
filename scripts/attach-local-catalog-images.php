<?php
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895' ||
    !defined('DB_ENGINE') || DB_ENGINE !== 'sqlite') WP_CLI::error('Local StockifyBD demo required.');
$dir = dirname(untrailingslashit(ABSPATH)) . '/.local/catalog-import';
$lock = fopen($dir . '/catalog.lock','c');
if (!flock($lock,LOCK_EX | LOCK_NB)) WP_CLI::error('Product import is still running.');
$src = new PDO('sqlite:' . $dir . '/source.sqlite3');
$media = new PDO('sqlite:' . $dir . '/images.sqlite3');
$images = $media->query("SELECT url,file,width,height FROM images WHERE status='ok'")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
global $wpdb;
$ids = $wpdb->get_results($wpdb->prepare("SELECT meta_value AS source, post_id AS id FROM {$wpdb->postmeta} WHERE meta_key=%s",'_stockifybd_catalog_id'),OBJECT_K);
if (count($ids)!==(int)$src->query('SELECT COUNT(*) FROM manifest')->fetchColumn()) WP_CLI::error('Product map incomplete.');
require_once __DIR__ . '/catalog-taxonomies.php';
$source_terms = stockifybd_catalog_taxonomies($dir . '/products.csv');
$reviewed_terms = get_option('sbd_wc035_catalog_changes', []);
$upload = wp_get_upload_dir();
$mapped=[];
foreach ($wpdb->get_results($wpdb->prepare("SELECT post_id,meta_value FROM {$wpdb->postmeta} WHERE meta_key=%s AND meta_value LIKE %s",'_wp_attached_file','catalog/%')) as $a) {
    $mapped[$a->meta_value]=(int)$a->post_id;
}
$last=(int)get_option('sbd_media_cursor',0);
$query=$src->prepare('SELECT id,images FROM manifest WHERE id>? ORDER BY id');
$query->execute([$last]);
$rows=0;$with=0;$slots=0;
while ($row=$query->fetch(PDO::FETCH_ASSOC)) {
    if ($rows%50===0) {
        $wpdb->query('START TRANSACTION');
        wp_defer_term_counting(true);
    }
    $product=wc_get_product($ids[$row['id']]->id);
    if (!$product) WP_CLI::error('Missing mapped product.');
    [$categories,$brands] = $source_terms[$row['id']];
    if (!$product->is_type('variation')) {
        if ($categories !== '' && empty($reviewed_terms[$row['id'].'-product_cat'])) {
            $product->set_category_ids(stockifybd_catalog_term_ids($categories,'product_cat'));
        }
        if ($brands !== '' && empty($reviewed_terms[$row['id'].'-product_brand'])) {
            $product->set_brand_ids(stockifybd_catalog_term_ids($brands,'product_brand'));
        }
    }
    $gallery=[];
    foreach (json_decode($row['images'],true,512,JSON_THROW_ON_ERROR) as $url) {
        if (!isset($images[$url])) continue;
        $info=$images[$url];
        $file='catalog/'.$info['file'];
        if (!isset($mapped[$file])) {
            $abs=$upload['basedir'].'/'.$file;
            if (!is_file($abs)) WP_CLI::error('Downloaded image missing from local uploads.');
            $id=wp_insert_attachment(['post_title'=>$product->get_name(),'post_name'=>'catalog-'.basename($file,'.webp'),'post_mime_type'=>'image/webp','post_status'=>'inherit','guid'=>$upload['baseurl'].'/'.$file],$abs,0,true);
            if (is_wp_error($id)) WP_CLI::error($id->get_error_message());
            wp_update_attachment_metadata($id,['width'=>(int)$info['width'],'height'=>(int)$info['height'],'file'=>$file,'sizes'=>[],'filesize'=>filesize($abs)]);
            $mapped[$file]=$id;
        }
        $gallery[]=$mapped[$file];
    }
    $gallery=array_values(array_unique($gallery));
    if ($gallery) {
        $with++;$slots+=count($gallery);
        $product->set_image_id(array_shift($gallery));
        $product->set_gallery_image_ids($gallery);

    }
    if ($product->get_changes()) $product->save();
    ++$rows;
    $last=(int)$row['id'];
    if ($rows%50===0) {
        wp_defer_term_counting(false);
        update_option('sbd_media_cursor',$last,false);
        $wpdb->query('COMMIT');
        wp_cache_flush();
        if ($rows%500===0) WP_CLI::log("Processed $rows product media records.");
    }
}
if ($rows%50) {
    wp_defer_term_counting(false);
    update_option('sbd_media_cursor',$last,false);
    $wpdb->query('COMMIT');
}
WP_CLI::success("Processed $rows products; assigned $slots images across $with products; ".count($mapped)." distinct attachments.");
