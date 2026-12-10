const assert = require('node:assert/strict');
const path = require('node:path');
const { createHash } = require('node:crypto');
const { chromium } = require('playwright-core');
const collection = process.env.STOCKIFY_PHOTO_COLLECTION || 'watch';
assert.ok(['watch', 'power-bank', 'router'].includes(collection));
const { products, photos } = require('../scripts/local-reviewed-' + collection + '-photos.json');
const origin = 'http://127.0.0.1:8895';

async function main() {
    const browser = await chromium.launch({
        executablePath: path.join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe'),
    });
    const entries = Object.entries(products);
    const start = process.argv[2] ? entries.findIndex(([slug]) => slug === process.argv[2]) : 0;
    assert.ok(start >= 0, 'Unknown starting product');
    const digests = new Map();
    try {
        for (const width of [390, 1440]) {
            const context = await browser.newContext({ viewport: { width, height: 860 }, serviceWorkers: 'block' });
            await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
            const page = await context.newPage();
            let pages = 0, images = 0;
            for (const [slug, expected] of entries.slice(start)) {
                const url = origin + '/product/' + slug + '/';
                const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
                assert.equal(response.status(), 200, slug);
                const gallery = page.locator('.woocommerce-product-gallery__image:not(.clone) > a > img');
                assert.equal(await gallery.count(), expected.length, slug);
                const actual = await gallery.evaluateAll(nodes => Promise.all(nodes.map(async img => {
                    img.loading = 'eager';
                    await img.decode();
                    return { alt: img.alt, url: img.closest('a').href, width: img.naturalWidth };
                })));
                for (const [index, img] of actual.entries()) {
                    assert.ok(img.width > 0, slug);
                    assert.equal(img.alt, photos[expected[index]], slug);
                    assert.equal(new URL(img.url).origin, origin);
                    if (!digests.has(img.url)) {
                        const file = await context.request.get(img.url, { maxRedirects: 0 });
                        assert.equal(file.status(), 200, img.url);
                        digests.set(img.url, createHash('sha256').update(await file.body()).digest('hex'));
                        await file.dispose();
                    }
                    assert.equal(digests.get(img.url), expected[index], slug);
                }
                images += actual.length;
                if (++pages % 100 === 0) console.log(width, pages, 'pages checked');
            }
            console.log('PASS', width, pages, 'pages', images, 'photo placements');
            await context.close();
        }
        console.log('Verified originals:', digests.size);
    } finally {
        await browser.close();
    }
}
main().catch(err => { console.error(err); process.exitCode = 1; });
