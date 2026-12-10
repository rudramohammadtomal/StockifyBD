<?php
namespace StockifyBD\Marketing\CampaignReport;

use StockifyBD\Marketing as Marketing;

defined('ABSPATH') || exit;

const CAP = 'sbd_view_campaign_report';
const PAGE = 'sbd-campaign-orders';

add_action('admin_menu', static function () {
    $page = add_dashboard_page('Campaign orders', 'Campaign orders', CAP, PAGE, __NAMESPACE__.'\\screen');
    if ($page) add_action('load-'.$page, 'nocache_headers');
});

/** Read checkout snapshots. Each order can have at most one placement and one confirmation. */
function totals(string $touch): array {
    global $wpdb;
    [$grants, $events] = Marketing\tables();
    $now = time();
    $path = $touch === 'first' ? '$.first_touch' : '$.last_touch';
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT COALESCE(JSON_UNQUOTE(JSON_EXTRACT(p.payload,%s)),'') AS campaign,
                COUNT(*) AS placed, SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.total')) AS DECIMAL(26,2))) AS placed_value,
                COUNT(c.order_id) AS confirmed, COALESCE(SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(c.payload,'$.value')) AS DECIMAL(26,2))),0) AS confirmed_value
         FROM $events p JOIN $grants g ON g.grant_id=p.grant_id
         LEFT JOIN $events c ON c.order_id=p.order_id AND c.event_name='Purchase' AND c.grant_id=p.grant_id AND c.expires>%d
         WHERE p.event_name='OrderPlaced' AND p.order_id IS NOT NULL AND p.expires>%d
           AND p.occurred BETWEEN %d AND %d AND g.expires>%d AND g.notice=%d
         GROUP BY campaign ORDER BY placed DESC, campaign",
        $path, $now, $now, $now - Marketing\RETENTION, $now, $now, Marketing\NOTICE
    ), ARRAY_A);
    if ($wpdb->last_error) throw new \RuntimeException('Could not read campaign order totals.');
    return $rows;
}

function screen(): void {
    if (!current_user_can(CAP)) wp_die('You do not have access to campaign orders.', '', ['response'=>403]);
    echo '<div class="wrap"><h1>Campaign orders</h1>';
    if (!Marketing\ready()) {
        echo '<p>Campaign measurement is off or has not been set up on this store.</p></div>';
        return;
    }
    $touch = ($_GET['touch'] ?? '') === 'first' ? 'first' : 'last';
    echo '<p>COD orders placed in the last seven days by shoppers who allowed campaign measurement. Values include delivery charges. Confirmations count when staff verify availability. Cash collection is recorded separately.</p>';
    echo '<nav aria-label="Campaign attribution"><p>';
    $links = [];
    foreach (['first'=>'First campaign', 'last'=>'Last campaign'] as $mode=>$label) {
        $url = add_query_arg(['page'=>PAGE, 'touch'=>$mode], admin_url('index.php'));
        $links[] = $mode === $touch ? '<strong aria-current="page">'.$label.'</strong>' : '<a href="'.esc_url($url).'">'.$label.'</a>';
    }
    echo implode(' · ', $links).'</p></nav>';
    try {
        $rows = totals($touch);
    } catch (\RuntimeException $error) {
        echo '<div class="notice notice-error"><p>Campaign totals could not be loaded. Try again after checking the marketing database.</p></div></div>';
        return;
    }
    if (!$rows) {
        echo '<p>No consented COD orders to report for this period.</p></div>';
        return;
    }
    echo '<style>@media(max-width:600px){#sbd-campaign-totals thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}#sbd-campaign-totals tbody tr{display:block;padding:6px 10px}#sbd-campaign-totals tbody th{display:block;font-weight:600;overflow-wrap:anywhere}#sbd-campaign-totals td{display:flex;justify-content:space-between;gap:12px}#sbd-campaign-totals td::before{content:attr(data-label)}}</style>';
    echo '<div role="region" aria-label="Campaign order totals" tabindex="0" style="overflow-x:auto"><table id="sbd-campaign-totals" class="widefat striped"><caption class="screen-reader-text">COD orders by '.($touch==='first'?'first':'last').' campaign</caption>';
    echo '<thead><tr><th scope="col">Campaign <small>(source / medium / campaign)</small></th><th scope="col">Orders placed</th><th scope="col">Placed value</th><th scope="col">Staff confirmed</th><th scope="col">Confirmed value</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $campaign = $row['campaign'] !== '' ? str_replace('/', ' / ', $row['campaign']) : 'No recognized campaign';
        printf('<tr><th scope="row">%s</th><td data-label="Orders placed">%s</td><td data-label="Placed value">%s</td><td data-label="Staff confirmed">%s</td><td data-label="Confirmed value">%s</td></tr>',
            esc_html($campaign), esc_html(number_format_i18n((int)$row['placed'])),
            wp_kses_post(wc_price($row['placed_value'], ['currency'=>'BDT'])),
            esc_html(number_format_i18n((int)$row['confirmed'])),
            wp_kses_post(wc_price($row['confirmed_value'], ['currency'=>'BDT'])));
    }
    echo '</tbody></table></div></div>';
}
