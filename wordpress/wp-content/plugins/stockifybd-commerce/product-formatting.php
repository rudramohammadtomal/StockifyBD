<?php
namespace StockifyBD\Commerce\ProductFormatting;

defined('ABSPATH') || exit;

// Decode tag tokens in product copy only. Text entities, author code examples,
// block comments and attributes of existing elements remain in their original context.
function render_pasted(string $html): string {
    if (stripos($html,'&lt;')===false && stripos($html,'&amp;')===false && strpos($html,'&#')===false) return $html;
    $left='&(?:amp;)?(?:lt;|\\#0*60;|\\#x0*3c;)';
    $right='&(?:amp;)?(?:gt;|\\#0*62;|\\#x0*3e;)';
    $pattern='~'.$left.'(/?)([a-z][a-z0-9:-]*)(?=[\\s/]|'.$right.')((?:(?!'.$left.'|'.$right.').)*?)'.$right.'~is';
    $chunks=wp_html_split($html);
    $protected=[];
    foreach ($chunks as &$chunk) {
        if (str_starts_with($chunk,'<')) {
            if (preg_match('~^<(/?)(pre|code|kbd|samp|textarea|script|style)\\b~i',$chunk,$m)) {
                $name=strtolower($m[2]);
                if ($m[1]==='') $protected[]=$name;
                elseif (end($protected)===$name) array_pop($protected);
            }
            continue;
        }
        if ($protected || !str_contains($chunk,'&')) continue;
        // A full pasted document can contain a head or stylesheet. Keep only its display content.
        $hidden='~'.$left.'(head|style|script|iframe)\\b(?:(?!'.$right.').)*'.$right.'.*?'.$left.'/\\1\\s*'.$right.'~is';
        $metadata='~'.$left.'(?:!doctype\\s+html\\b(?:(?!'.$right.').)*|!--.*?--)'.$right.'~is';
        $chunk=preg_replace([$metadata,$hidden],'',$chunk) ?? $chunk;
        $chunk=preg_replace_callback($pattern,static function ($m) {
            static $allowed=null;
            if ($allowed===null) {
                $allowed=array_fill_keys(explode(' ','p br hr strong b em i u s del ins small mark sub sup ul li h2 h3 h4 h5 h6 div span section article blockquote pre code dl dt dd details summary figure figcaption table caption thead tbody tfoot tr'),[]);
                $allowed['ol']=['start'=>true,'reversed'=>true,'type'=>true];
                $allowed['li']=['value'=>true];
                $allowed['td']=['colspan'=>true,'rowspan'=>true];
                $allowed['th']=$allowed['td']+['scope'=>true];
                $allowed['a']=['href'=>true,'title'=>true];
                $allowed['img']=['src'=>true,'alt'=>true,'width'=>true,'height'=>true,'loading'=>true,'decoding'=>true];
            }
            $name=strtolower($m[2]);
            if ($name==='h1') $name='h2';
            if (!isset($allowed[$name])) return '';
            if ($m[1]==='/') return '</'.$name.'>';
            $attrs=html_entity_decode($m[3],ENT_QUOTES|ENT_HTML5,'UTF-8');
            if (stripos($m[0],'&amp;')===0) $attrs=html_entity_decode($attrs,ENT_QUOTES|ENT_HTML5,'UTF-8');
            // Decoding an attribute may reveal another delimiter. Keep this transformation to one tag.
            if (strpbrk($attrs,'<>')!==false) return '';
            $tag=wp_kses('<'.$name.$attrs.'>',$allowed,['http','https','mailto','tel']);
            if ($name==='img') {
                $processor=new \WP_HTML_Tag_Processor($tag);
                if (!$processor->next_tag('IMG')) return '';
                $src=$processor->get_attribute('src');
                if (!is_string($src) || $src==='' || str_contains($src,'\\')) return '';
                // Existing inline product media uses the store's own origin, including loopback previews.
                $local=str_starts_with($src,'/') && !str_starts_with($src,'//');
                if (!$local && !str_starts_with($src,trailingslashit(home_url()))) return '';
                $processor->set_attribute('loading','lazy');
                $processor->set_attribute('decoding','async');
                $tag=$processor->get_updated_html();
            }
            return str_replace(['[',']'],['&#91;','&#93;'],$tag);
        },$chunk) ?? $chunk;
    }
    unset($chunk);
    return implode('',$chunks);
}

function product_context(): bool {
    return !is_admin() && !is_feed() && !(defined('REST_REQUEST') && REST_REQUEST) && get_post_type()==='product';
}
function description($html) {
    return is_string($html) && product_context() ? render_pasted($html) : $html;
}
add_filter('the_content',__NAMESPACE__.'\\description',7);
add_filter('woocommerce_short_description',__NAMESPACE__.'\\description',7);

// This callback also runs for variations loaded on demand through Woo's AJAX endpoint.
add_filter('woocommerce_available_variation',static function ($data) {
    if (isset($data['variation_description']) && is_string($data['variation_description'])) {
        $data['variation_description']=render_pasted($data['variation_description']);
    }
    return $data;
});
