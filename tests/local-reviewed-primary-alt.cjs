const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright-core');
const rows = require('../scripts/local-reviewed-primary-alt.json');
const origin = 'http://127.0.0.1:8895';

async function main() {
    const browser = await chromium.launch({
        executablePath: path.join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe'),
    });
    try {
        const context = await browser.newContext({ serviceWorkers: 'block' });
        await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        const page = await context.newPage();
        for (const width of [390, 1440]) {
            await page.setViewportSize({ width, height: 860 });
            for (const row of rows) {
                const response = await page.goto(origin + '/product/' + row.product + '/', { waitUntil: 'domcontentloaded' });
                assert.equal(response.status(), 200);
                const gallery = page.locator('.woocommerce-product-gallery');
                const hero = gallery.locator('img.wp-post-image').first();
                assert.equal(await hero.getAttribute('alt'), row.alt);
                await hero.scrollIntoViewIfNeeded();
                await hero.evaluate(img => img.decode());
                assert.equal(await gallery.getByRole('img', { name: row.alt, exact: true }).count() > 0, true);
                console.log('PASS', width, row.product);
            }
            await page.goto(origin + '/shop/', { waitUntil: 'domcontentloaded' });
            const cards = page.locator('a.woocommerce-LoopProduct-link').filter({ has: page.locator('.woocommerce-loop-product__title') });
            const images = cards.locator('img');
            assert.ok(await images.count() > 0);
            assert.ok(await images.evaluateAll(nodes => nodes.every(img => img.getAttribute('alt') === '')));
        }
    } finally {
        await browser.close();
    }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
