# Campaign orders in WordPress

With StockifyBD Marketing active, open **Dashboard → Campaign orders**. First campaign and Last campaign use the checkout's saved source, medium and campaign labels. Last campaign is the default. A shopper who consented and placed an order without a recognized campaign appears in a separate group. A shopper who declined measurement contributes no campaign order.

The table covers retained COD placements from the last seven days. It displays the checkout value and the value captured on first staff confirmation, both in BDT including delivery charges. Later fulfillment, retries and cash settlement do not create another placement or confirmation. Reopening the screen recomputes totals from unexpired events and valid grants. Withdrawal, erasure or expiry removes the affected attribution. The dashboard stores no additional data and sends no requests to Meta or a courier.

Commerce 0.12.1 updates the local staff role version from 4 to 5 on normal administrator access or plugin activation. Administrators, shop managers, marketing/content and read-only reporting roles receive `sbd_view_campaign_report`. Other role permissions are preserved. Marketing 0.5.0 checks this capability on its menu and page. A disabled or unconfigured measurement store displays a setup message. The dashboard does not enable collection or install the marketing schema.

Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -CampaignReport` in the project root with the pinned tools. The fixture has two isolated first-party marketing tables, local COD orders, zero customer data from the preview, and mock transports. The shortcode checkout, staff confirmation and role logins use the normal WooCommerce paths. A private staging run remains a separate gate. See TEST_LOG for completed runs.

Rollback uses the previous compatible marketing and commerce package. These changes add one read permission and no database tables. If permanently withdrawing the feature, remove only the reporting capability from the assigned roles after accounting for any other store-specific use. No order or campaign-data restore is needed for the code rollback.
