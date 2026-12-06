<?php
// Read-only: render synthetic text in the context of an existing local product.
use StockifyBD\Commerce\ProductFormatting as P;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' ||
    wp_parse_url(home_url(),PHP_URL_HOST)!=='127.0.0.1' || !class_exists('WooCommerce')) throw new RuntimeException('Local preview required.');
$q=new WP_Query(['post_type'=>'product','post_status'=>'publish','posts_per_page'=>1,'no_found_rows'=>true]);
if (!$q->have_posts()) throw new RuntimeException('Expected a published local product.');
$q->the_post();
function check_format($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
$sample='&lt;strong&gt;বাংলা &amp; English&lt;/strong&gt;';
$callback='StockifyBD\\Commerce\\ProductFormatting\\description';
remove_filter('the_content',$callback,7);
check_format(str_contains(apply_filters('the_content',$sample),'&lt;strong&gt;'),'baseline reproduced visible tags');
add_filter('the_content',$callback,7);
foreach (['the_content','woocommerce_short_description'] as $hook) {
    $html=apply_filters($hook,$sample.' &lt;ul&gt;&lt;li&gt;Audio&lt;/li&gt;&lt;/ul&gt;');
    check_format(str_contains($html,'<strong>বাংলা &amp; English</strong>') && str_contains($html,'<li>Audio</li>'),$hook.' renders emphasis and list');
}
$variation=apply_filters('woocommerce_available_variation',['variation_description'=>'&amp;lt;em&amp;gt;Blue&amp;lt;/em&amp;gt;'],new WC_Product_Variable(),new WC_Product_Variation());
check_format(str_contains($variation['variation_description'],'<em>Blue</em>'),'double-encoded variation description');
$code='<pre><code>&lt;strong&gt;example&lt;/strong&gt;</code></pre>';
check_format(P\render_pasted($code)===$code,'intentional code example preserved');
$plain='Voltage &lt; 5 V. A &amp; B.';
check_format(P\render_pasted($plain)===$plain,'ordinary text and comparisons preserved');
$table='&#60;table&#62;&#60;tr&#62;&#60;td&#62;USB&#60;/td&#62;&#60;/tr&#62;&#60;/table&#62;';
check_format(P\render_pasted($table)==='<table><tr><td>USB</td></tr></table>','numeric-entity specification table');
$link=P\render_pasted('&lt;a href=&quot;/shop/&quot; data-editor-note=&quot;private&quot;&gt;Shop&lt;/a&gt;');
check_format(str_contains($link,'href="/shop/"') && !str_contains($link,'data-editor-note'),'allowed link and attribute filtering');
$img=P\render_pasted('&lt;img src=&quot;https://example.invalid/photo.png&quot; alt=&quot;Fixture&quot;&gt;');
check_format(!str_contains($img,'<img'),'external pasted image did not introduce a request');
$document='&lt;!DOCTYPE html&gt;&lt;!-- copied document --&gt;&lt;html&gt;&lt;head&gt;&lt;title&gt;Editor metadata&lt;/title&gt;&lt;/head&gt;&lt;body&gt;&lt;h1&gt;Specifications&lt;/h1&gt;&lt;/body&gt;&lt;/html&gt;';
check_format(P\render_pasted($document)==='<h2>Specifications</h2>','pasted document renders its body without a duplicate page title');
wp_reset_postdata();
