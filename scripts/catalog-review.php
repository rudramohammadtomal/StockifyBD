<?php
namespace StockifyBD\CatalogReview;

use StockifyBD\Marketing\Feed;

defined('WP_CLI') && WP_CLI || exit;

const ISSUES = [
    'missing_brand_or_identifier' => ['Brand or identifier', 'Assign the verified brand, or enter the exact GTIN or manufacturer part number for this item.'],
    'missing_or_invalid_price' => ['Price', 'Enter a positive selling price in BDT.'],
    'missing_local_image' => ['Product photo', 'Choose a product image whose file is available on the store.'],
    'missing_copy' => ['Title or description', 'Add the missing product name or description.'],
    'variation_link_selects_other_or_group' => ['Variation selection', 'Check the parent options and variation attributes so the product link selects this exact variation.'],
    'unknown_condition' => ['Condition', 'Check the stated condition and use a supported value: new, used or refurbished.'],
    'unknown_stock_status' => ['Availability', 'Check the WooCommerce stock setting. A sourced item can keep an undefined quantity.'],
    'invalid_product_link' => ['Product link', 'Check that the permalink points to this store.'],
    'visibility' => ['Visibility', 'Review only if this item should appear in the catalog. Hidden or protected listings can stay excluded.'],
    'discontinued' => ['Discontinued', 'Leave excluded if discontinued. Review the tag or status only if the item is offered again.'],
    'unsupported_type' => ['Product type', 'Check whether this listing is intended to be a simple product or sellable variation.'],
    'unreadable_product' => ['Product record', 'Check whether this product is still accessible in WooCommerce.'],
];

/** Compare exact leading words only. Repeated term names are deliberately ambiguous. */
function brand_index(): array {
    $terms = get_terms(['taxonomy'=>'product_brand', 'hide_empty'=>false, 'fields'=>'id=>name']);
    if (is_wp_error($terms)) throw new \RuntimeException('Could not load the store brand list.');
    $names = [];
    $max_words = 0;
    foreach ($terms as $name) {
        $display = Feed\plain($name, 200);
        $key = mb_strtolower($display);
        if (mb_strlen($key)<3) continue;
        $names[$key] = array_key_exists($key,$names) ? '' : $display;
        $max_words = max($max_words, substr_count($key,' ') + 1);
    }
    return [$names, $max_words];
}

function suggested_brand(string $title, array $index): string {
    [$names, $max_words] = $index;
    $tokens = explode(' ', mb_strtolower(Feed\plain($title, 200)));
    $phrase = '';
    $found = '';
    foreach (array_slice($tokens,0,$max_words) as $token) {
        $phrase = ltrim($phrase.' '.$token);
        if (!array_key_exists($phrase,$names)) continue;
        if ($names[$phrase]==='' || $found!=='') return '';
        $found = $names[$phrase];
    }
    return $found;
}

function generate(): array {
    return Feed\write_catalog_file('stockifybd-catalog-review.html', static function ($file): array {
        Feed\write_chunk($file, <<<'HTML'
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer"><title>Catalog corrections · StockifyBD</title>
<style>
*{box-sizing:border-box}body{margin:0 auto;max-width:76rem;padding:clamp(1rem,4vw,3rem);font:1rem/1.5 system-ui,sans-serif;color:#2e2721;background:#fff}
h1{margin:0}p{max-width:68ch}select{font:inherit;max-width:100%;padding:.4em}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{padding:.65rem;text-align:left;vertical-align:top;border-bottom:1px solid #dfd8d2;overflow-wrap:anywhere}thead{background:#fff1e6}a{color:#913500}small{display:block}a:focus-visible,select:focus-visible{outline:3px solid #a64000;outline-offset:2px}
@media(max-width:42rem){thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}tr{display:block;border-bottom:1px solid #dfd8d2;padding:.65rem 0}td{display:block;padding:.12rem 0;border:none}tr[hidden]{display:none}}
@media print{select,label[for=issue]{display:none}}
</style></head><body><main><h1>Catalog corrections</h1>
<p>These published listings were skipped by the local product feed. Each row shows the first reason. Edit the product in WooCommerce, then run the review again.</p>
<div id="filter" hidden><label for="issue">Show issue </label><select id="issue"><option value="">All issues</option>
HTML
        );
        $brands = brand_index();
        Feed\write_chunk($file, '<option value="brand_hint">Identifier with a brand suggestion</option>');
        foreach (ISSUES as $code => [$label]) {
            Feed\write_chunk($file, '<option value="'.esc_attr($code).'">'.esc_html($label).'</option>');
        }
        Feed\write_chunk($file, '</select></div><p id="count" role="status"></p><table><thead><tr><th scope="col">WooCommerce listing</th><th scope="col">Issue</th><th scope="col">What to check</th></tr></thead><tbody>');
        $stats = Feed\scan_catalog(null, static function (int $id, $product, string $reason) use ($file,$brands): void {
            [$label, $action] = ISSUES[$reason] ?? throw new \LogicException('Unrecognized catalog exclusion.');
            $is_variation = $product && $product->is_type('variation');
            $editor_id = $is_variation ? $product->get_parent_id() : $id;
            $name = $product && $reason !== 'visibility' ? $product->get_name('edit') : '';
            $sku = $product && $reason !== 'visibility' ? $product->get_sku('edit') : '';
            $edit = add_query_arg(['post' => $editor_id, 'action' => 'edit'], admin_url('post.php'));
            $identity = $is_variation ? "Variation #$id · Parent #$editor_id" : "Product #$id";
            $text = esc_html($name ?: $identity);
            if ($editor_id && \StockifyBD\Commerce\Search\same_origin($edit)) {
                $text = '<a href="'.esc_url($edit).'">'.$text.'</a>';
            }
            $detail = ($name !== '' ? $identity : '').($sku !== '' ? ' · SKU '.$sku : '');
            $brand = $reason === 'missing_brand_or_identifier' ? suggested_brand($name, $brands) : '';
            $hint = $brand !== '' ? '<small>Title matches the store brand <strong>'.esc_html($brand).'</strong>. Verify it on the item or packaging.</small>' : '';
            Feed\write_chunk($file, '<tr'.($hint ? ' data-brand-hint' : '').' data-issue="'.esc_attr($reason).'" data-product="'.$id.'"><td>'.$text.
                '<small>'.esc_html($detail).'</small></td><td>'.esc_html($label).'</td><td>'.esc_html($action).$hint."</td></tr>\n");
        });
        $count = array_sum($stats['skipped']);
        Feed\write_chunk($file, "</tbody></table><p>$count excluded listings · {$stats['items']} eligible offers · {$stats['group_parents']} variable product groups.</p>");
        Feed\write_chunk($file, <<<'HTML'
</main><script>
const filter = document.getElementById('issue');
const rows = Array.from(document.querySelectorAll('tbody tr'));
const counts = new Map();
for (const row of rows) counts.set(row.dataset.issue, (counts.get(row.dataset.issue) || 0) + 1);
counts.set('brand_hint', rows.filter(row => row.hasAttribute('data-brand-hint')).length);
for (const option of Array.from(filter.options)) {
    const count = option.value ? counts.get(option.value) : rows.length;
    if (count || !option.value) option.textContent += ' (' + count + ')';
    else option.remove();
}
function showIssue() {
    let visible = 0;
    for (const row of rows) {
        row.hidden = filter.value === 'brand_hint'
            ? !row.hasAttribute('data-brand-hint')
            : !!filter.value && row.dataset.issue !== filter.value;
        if (!row.hidden) visible++;
    }
    document.getElementById('count').textContent = visible + (visible === 1 ? ' listing shown' : ' listings shown');
}
filter.addEventListener('change', showIssue);
document.getElementById('filter').hidden = false;
showIssue();
</script></body></html>
HTML
        );
        return $stats;
    });
}
