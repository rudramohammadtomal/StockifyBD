<?php
namespace StockifyBD\Marketing\Feed;
use StockifyBD\Marketing as Marketing;

defined('ABSPATH') || exit;
require_once __DIR__.'/catalog-id.php';

function local_directory(): string {
    if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' ||
        !in_array(wp_parse_url(home_url(),PHP_URL_HOST),['localhost','127.0.0.1','[::1]'],true)) {
        throw new \RuntimeException('Run this feed only with WP-CLI on a loopback development store.');
    }
    return dirname(untrailingslashit(ABSPATH)).'/.local/feeds';
}

function plain(string $value,int $limit): string {
    $value=html_entity_decode(html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8'),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $value=preg_replace('~</(?:p|li|td|th|tr|h[1-6]|div)>|<br\s*/?>~i',' ',$value);
    $value=wp_strip_all_tags(strip_shortcodes($value),true);
    $value=preg_replace('/[^\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]+/u',' ',$value);
    return mb_substr(trim(preg_replace('/\s+/u',' ',$value)),0,$limit);
}

function availability(\WC_Product $p): string {
    $status=$p->get_stock_status();
    if ($status==='outofstock') return 'out of stock';
    if ($status==='onbackorder') return 'available for order';
    if ($status!=='instock') return '';
    if (!$p->managing_stock()) return 'available for order';
    if ($p->get_stock_quantity()===null) return '';
    if ($p->get_stock_quantity()<=0) return $p->backorders_allowed()?'available for order':'out of stock';
    return 'in stock';
}

function attribute(\WC_Product $p,\WC_Product $parent,string $name): string {
    foreach ([$p,$parent] as $source) {
        foreach (['pa_'.$name,$name] as $key) {
            $value=trim($source->get_attribute($key));
            if ($value!=='') return $value;
        }
        if ($p->get_id()===$parent->get_id()) break;
    }
    return '';
}

function valid_gtin(string $value): bool {
    if (!preg_match('/\A(?:\d{8}|\d{12,14})\z/',$value) || trim($value,'0')==='') return false;
    $sum=0;
    for ($i=strlen($value)-2,$weight=3;$i>=0;--$i,$weight=4-$weight) $sum+=(int)$value[$i]*$weight;
    return (10-$sum%10)%10===(int)substr($value,-1);
}

function condition(\WC_Product $p,\WC_Product $parent,string $title,string $description): string {
    $marked=attribute($p,$parent,'condition');
    $known='refurbished|used|new|রিফার্বিশড|ব্যবহৃত|নতুন';
    if ($marked==='' && preg_match('/[\[(]\s*('.$known.')\s*[\])]/iu',$title,$match)) $marked=$match[1];
    if ($marked==='' && preg_match('/(?:\bcondition|পণ্যের অবস্থা)\s*:\s*('.$known.')(?![\p{L}\p{M}])/iu',$description,$match)) $marked=$match[1];
    return match (mb_strtolower(trim($marked))) {
        '', 'new','নতুন'=>'new',
        'used','ব্যবহৃত'=>'used',
        'refurbished','রিফার্বিশড'=>'refurbished',
        default=>''
    };
}

function row(\WC_Product $p): array|string {
    $id=$p->get_id();
    $variant=$p->is_type('variation');
    if (!$variant && !$p->is_type('simple')) return 'unsupported_type';
    $parent=$variant?wc_get_product($p->get_parent_id()):$p;
    if (!$parent || ($variant && !$parent->is_type('variable')) || $parent->get_status()!=='publish' ||
        get_post_field('post_password',$parent->get_id(),'raw')!=='' || get_post_field('post_password',$id,'raw')!=='' ||
        !in_array($parent->get_catalog_visibility(),['visible','catalog'],true)) return 'visibility';
    if (has_term('discontinued','product_tag',$parent->get_id()) || $p->get_stock_status()==='discontinued') return 'discontinued';
    $price=$p->get_price();
    if (!is_numeric($price) || (float)$price<=0) return 'missing_or_invalid_price';
    $stock=availability($p);
    if ($stock==='') return 'unknown_stock_status';
    $title=plain($p->get_name(),200);
    $description=plain($p->get_description() ?: $parent->get_short_description() ?: $parent->get_description(),5000);
    if ($title==='' || $description==='') return 'missing_copy';
    $url=$p->get_permalink();
    if ($variant) {
        parse_str((string)wp_parse_url($url,PHP_URL_QUERY),$selectors);
        if (Marketing\selected_variation($parent,$selectors)!==$id) return 'variation_link_selects_other_or_group';
    }
    $image_id=(int)$p->get_image_id();
    $image=$image_id?wp_get_attachment_url($image_id):false;
    if (!\StockifyBD\Commerce\Search\same_origin($url)) return 'invalid_product_link';
    if (!$image || !wp_attachment_is_image($image_id) || !\StockifyBD\Commerce\Search\same_origin($image) ||
        !is_file((string)get_attached_file($image_id))) return 'missing_local_image';

    $condition=condition($p,$parent,$title,$description);
    if ($condition==='') return 'unknown_condition';

    $names=get_the_terms($parent->get_id(),'product_brand');
    $brand=is_array($names) && $names ? plain(reset($names)->name,100) : plain(attribute($p,$parent,'brand'),100);
    $gtin=(string)$p->get_global_unique_id();
    if (!valid_gtin($gtin)) $gtin='';
    // An MPN belongs to the sellable item. A variable parent's option list can describe other models.
    $mpn=plain($p->get_attribute('pa_mpn') ?: $p->get_attribute('mpn'),100);
    if ($brand==='' && $gtin==='' && $mpn==='') return 'missing_brand_or_identifier';

    $money=static fn($amount)=>wc_format_decimal(wc_get_price_to_display($p,['price'=>$amount]),2).' BDT';
    $out=['id'=>Marketing\catalog_id($parent->get_id(),$variant?$id:0),'title'=>$title,'description'=>$description,
        'availability'=>$stock,'condition'=>$condition,'price'=>$money($price),'link'=>$url,'image_link'=>$image];
    if ($p->is_on_sale() && (float)$p->get_regular_price()>(float)$price) {
        $out['sale_price']=$out['price'];
        $out['price']=$money($p->get_regular_price());
    }
    if ($brand!=='') $out['brand']=$brand;
    if ($gtin!=='') $out['gtin']=$gtin;
    if ($mpn!=='') $out['mpn']=$mpn;
    if ($variant) {
        $out['item_group_id']=Marketing\catalog_id($parent->get_id());
        foreach (['color','size'] as $name) {
            // A variation must never inherit the entire list of parent options.
            $value=$p->get_attribute('pa_'.$name) ?: $p->get_attribute($name);
            if ($value!=='') $out[$name]=plain($value,100);
        }
    }
    if (\StockifyBD\Commerce\Staff\sourced_product($p)) {
        $out['custom_label_0']='source_after_order';
    }
    return $out;
}

function write_chunk($stream,string $data): void {
    if (fwrite($stream,$data)!==strlen($data)) throw new \RuntimeException('Incomplete catalog file write.');
}

/** Visit each published offer once. Both the XML feed and the merchant report use these decisions. */
function scan_catalog(?callable $on_offer, ?callable $on_exclusion): array {
    global $wpdb;
    $stats=['items'=>0,'variations'=>0,'group_parents'=>0,'source_after_order'=>0,'skipped'=>[],'examples'=>[]];
    $last=0;
    do {
        $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID>%d AND post_type IN ('product','product_variation') AND post_status='publish' ORDER BY ID LIMIT 128",$last));
        if ($wpdb->last_error) throw new \RuntimeException('Catalog ID page could not be read.');
        if (!$ids) break;
        _prime_post_caches($ids,true,true);
        foreach ($ids as $id) {
            $last=(int)$id;
            $product=wc_get_product($last);
            if ($product && $product->is_type('variable')) {
                ++$stats['group_parents'];
                continue;
            }
            $result=$product ? row($product) : 'unreadable_product';
            if (is_string($result)) {
                $stats['skipped'][$result]=1+($stats['skipped'][$result] ?? 0);
                if (count($stats['examples'][$result] ?? [])<5) $stats['examples'][$result][]=$last;
                if ($on_exclusion) $on_exclusion($last,$product,$result);
                continue;
            }
            ++$stats['items'];
            if (isset($result['item_group_id'])) ++$stats['variations'];
            if (isset($result['custom_label_0'])) ++$stats['source_after_order'];
            if ($on_offer) $on_offer($result);
        }
        wp_cache_flush_runtime();
    } while (count($ids)===128);
    return $stats;
}

function write_catalog_file(string $filename, callable $writer): array {
    if (!in_array($filename,['stockifybd-catalog.xml','stockifybd-catalog-review.html'],true)) {
        throw new \InvalidArgumentException('Unknown catalog output.');
    }
    $dir=local_directory();
    if (get_woocommerce_currency()!=='BDT') throw new \RuntimeException('A BDT store is required.');
    if (!wp_mkdir_p($dir)) throw new \RuntimeException('Could not prepare the private feed directory.');
    $lock=fopen($dir.'/catalog.lock','c');
    if (!$lock) throw new \RuntimeException('Could not open the catalog lock.');
    if (!flock($lock,LOCK_EX|LOCK_NB)) { fclose($lock); throw new \RuntimeException('Another catalog export is running.'); }
    $target=$dir.'/'.$filename;
    $temp=$target.'.part';
    $file=null;
    try {
        $file=fopen($temp,'wb');
        if (!$file) throw new \RuntimeException('Could not open the staging file.');
        $stats=$writer($file);
        if (!fflush($file)) throw new \RuntimeException('Could not flush the feed.');
        fclose($file); $file=null;
        if (!rename($temp,$target)) throw new \RuntimeException('Could not replace the feed.');
        return $stats;
    } finally {
        if (is_resource($file)) fclose($file);
        if (is_file($temp)) unlink($temp);
        flock($lock,LOCK_UN); fclose($lock);
    }
}

function generate(): array {
    return write_catalog_file('stockifybd-catalog.xml',static function ($file): array {
        $xml=new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0','UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version','2.0');
        $xml->writeAttribute('xmlns:g','http://base.google.com/ns/1.0');
        $xml->startElement('channel');
        $xml->writeElement('title','StockifyBD product catalog');
        $xml->writeElement('link',home_url('/'));
        $xml->writeElement('description','Local WooCommerce catalog preview');
        write_chunk($file,$xml->outputMemory());
        $stats=scan_catalog(static function (array $fields) use ($file,$xml): void {
            $xml->startElement('item');
            foreach ($fields as $name=>$value) $xml->writeElement('g:'.$name,$value);
            $xml->endElement();
            write_chunk($file,$xml->outputMemory()."\n");
        },null);
        if (!$stats['items']) throw new \RuntimeException('No eligible items. The previous feed was preserved.');
        $xml->endElement(); $xml->endElement(); $xml->endDocument();
        write_chunk($file,$xml->outputMemory());
        return $stats;
    });
}
