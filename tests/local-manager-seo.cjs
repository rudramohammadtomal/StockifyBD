// Exercise the local WordPress login and admin pages with disposable staff accounts.
const assert = require('node:assert/strict');
const { randomBytes } = require('node:crypto');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const { chromium } = require('playwright-core');
const origin = 'http://127.0.0.1:8895';
const wp = (...args) => execFileSync('.local/php/php.exe', ['.local/wp-cli.phar', '--path=wordpress', ...args], { encoding: 'utf8' }).trim();

async function run() {
    const guard = wp('eval', "echo wp_get_environment_type().'|'.home_url().'|'.DB_ENGINE.'|'.(int)DISABLE_WP_CRON.'|'.(int)is_file(WPMU_PLUGIN_DIR.'/stockifybd-local.php');");
    assert.equal(guard, 'local|' + origin + '|sqlite|1|1');
    const browser = await chromium.launch({ executablePath: path.join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe') });
    const fixtureSku = 'WC043-' + randomBytes(8).toString('hex');
    const fixture = JSON.parse(wp('eval', `
        $parent = new WC_Product_Variable();
        $parent->set_name('Stockify SEO fixture');
        $parent->set_status('publish');
        $parent->set_sku('${fixtureSku}');
        $parent->save();
        $child = new WC_Product_Variation();
        $child->set_parent_id($parent->get_id());
        $child->set_status('publish');
        $child->set_regular_price('1234');
        $child->set_sku('${fixtureSku}-V');
        $child->save();
        echo wp_json_encode([$parent->get_id(), $child->get_id()]);
    `));
    try {
        for (const role of ['shop_manager', 'sbd_support']) {
            const login = 'wc043_' + randomBytes(8).toString('hex');
            const password = randomBytes(24).toString('hex');
            const id = wp('user', 'create', login, login + '@example.invalid', '--role=' + role, '--user_pass=' + password, '--porcelain');
            assert.match(id, /^\d+$/);
            try {
                const context = await browser.newContext({ serviceWorkers: 'block' });
                await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
                const page = await context.newPage();
                await page.goto(origin + '/wp-login.php');
                await page.locator('#user_login').fill(login);
                await page.locator('#user_pass').fill(password);
                await page.locator('#wp-submit').click();
                const admin = origin + '/wp-admin/admin.php?page=';
                await page.goto(admin + 'sbd-orders');
                await page.getByRole('heading', { name: 'Order desk', exact: true }).waitFor();
                assert.equal(await page.locator('#toplevel_page_sbd-orders .wp-menu-name').innerText(), 'Stockify Manager');
                const visibility = admin + 'sbd-search-visibility';
                const response = await page.goto(visibility);
                if (role === 'sbd_support') {
                    assert.equal(response.status(), 403);
                } else {
                    assert.equal(response.status(), 200);
                    for (const width of [390, 1440]) {
                        await page.setViewportSize({ width, height: 850 });
                        await page.goto(visibility);
                        await page.getByText('BD / BDT', { exact: true }).waitFor();
                        assert.match(await page.locator('#wpbody-content').innerText(), /Indexing is disabled/);
                        await page.getByRole('button', { name: 'Review entries' }).click();
                        await page.getByText('Checked 25 entries starting at position 1.').waitFor();
                        await page.getByRole('link', { name: 'Next batch' }).click();
                        await page.getByText('Checked 25 entries starting at position 26.').waitFor();
                        await page.getByRole('link', { name: 'Previous batch' }).click();
                        for (const [value, heading] of [['product_cat','Categories'], ['product_brand','Brands'], ['page','Pages'], ['post','Posts']]) {
                            await page.getByLabel('Content to review').selectOption(value);
                            await page.getByRole('button', { name: 'Review entries' }).click();
                            await page.getByRole('heading', { name: heading + ' review' }).waitFor();
                        }
                        for (const sku of [fixtureSku, fixtureSku + '-V', fixtureSku + '-MISSING']) {
                            await page.getByLabel('Exact product or variation SKU').fill(sku);
                            await page.getByRole('button', { name: 'Check product' }).click();
                            if (sku.endsWith('-MISSING')) {
                                await page.getByText('No published product available to review for this SKU.').waitFor();
                            } else {
                                await page.locator('dd').filter({hasText: new RegExp('^' + sku + '$')}).waitFor();
                                await page.getByText('Unspecified. Staff confirm availability before dispatch.').waitFor();
                                await page.getByRole('link', {name: 'Edit product information'}).waitFor();
                            }
                        }
                        console.log('PASS manager navigation and five audit collections at', width);
                    }
                    assert.equal((await page.goto(visibility + '&review=1&_wpnonce=invalid')).status(), 403);
                }
                await context.close();
                console.log('PASS permissions', role);
            } finally {
                wp('user', 'delete', id, '--yes');
            }
        }
    } finally {
        try {
            assert.ok(fixture.every(id => Number.isSafeInteger(id) && id > 0));
            wp('post', 'delete', ...fixture.slice().reverse().map(String), '--force');
        } finally {
            await browser.close();
        }
    }
}
run().catch(error => { console.error(error.message); process.exitCode = 1; });
