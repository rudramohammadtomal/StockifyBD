const assert = require('node:assert/strict');

module.exports = async function verifyVariationSearch(base, fixture, {send, value, pause}) {
    const product = JSON.parse(fixture('variation-sku-fixture.php', 'seed'));
    async function check(query, matches) {
        const endpoint = new URL('/', base);
        endpoint.search = new URLSearchParams({rest_route: '/stockifybd/v1/suggestions', q: query});
        const suggestion = await fetch(endpoint);
        assert.equal(suggestion.status, 200);
        const items = await suggestion.json();
        assert.equal(items.length, matches, 'Suggestion count for '+query);
        const found = items.filter(item => item.url === product.url);
        assert.equal(found.length, matches, 'Suggestion for '+query);
        if (matches) assert.equal(found[0].name, product.name);

        const results = new URL('/', base);
        results.search = new URLSearchParams({post_type: 'product', s: query});
        const response = await fetch(results);
        assert.equal(response.status, 200);
        const cards = [...(await response.text()).matchAll(/<h2\b[^>]*class="woocommerce-loop-product__title"[^>]*>([^<]*)<\/h2>/g)];
        assert.equal(cards.length, matches, 'Card count for '+query);
        assert.equal(cards.filter(card => card[1] === product.name).length, matches, 'Full results for '+query);
    }
    async function waitFor(expression) {
        for (let i = 0; i < 150; i++) {
            if (await value(expression).catch(() => false)) return;
            await pause(100);
        }
        throw Error('Search interface did not reach '+expression);
    }
    async function typeAndOpenResults(width, height, query) {
        await send('Emulation.setDeviceMetricsOverride', {width,height,deviceScaleFactor:1,mobile:width===390});
        await send('Page.navigate', {url:base+'/?post_type=product'});
        await waitFor('document.readyState==="complete" && !!document.querySelector(".quick-search input[name=s]")');
        await value('document.querySelector(".quick-search input[name=s]").focus()');
        await send('Input.insertText', {text:query});
        const list = '.suggestions:not([hidden])';
        await waitFor('document.querySelector('+JSON.stringify(list+' a:not(.all-results)')+')?.href === '+JSON.stringify(product.url));
        await value('document.querySelector('+JSON.stringify(list+' .all-results')+').click()');
        await waitFor('new URL(location.href).searchParams.get("s") === '+JSON.stringify(query)+
            ' && [...document.querySelectorAll(".products .woocommerce-loop-product__title")].some(el => el.textContent === '+JSON.stringify(product.name)+')');
    }
    try {
        fixture('variation-sku-fixture.php', 'hide-sold-out');
        await check('VSKU-21-L', 1);
        await check('vsku-21', 1);
        await check('vsku-\u09e8\u09e7', 1);
        await check('VSKU-DIS', 0);
        await check('VSKU-DISABLED', 0);
        await check('VSKU-SOL', 0);
        await check('VSKU-SOLD', 0);
        await check('xvsku-21', 0);
        await check('VSKU_21', 0);
        await check('VSKU-21-H', 0);
        await send('Network.clearBrowserCookies');
        await typeAndOpenResults(1300, 850, 'vsku-21');
        await typeAndOpenResults(390, 844, 'vsku-\u09e8\u09e7');
        fixture('variation-sku-fixture.php', 'show-sold-out');
        await check('VSKU-SOL', 1);
        await check('VSKU-SOLD', 1);
    } finally {
        fixture('variation-sku-fixture.php', product.hide_sold_out ? 'hide-sold-out' : 'show-sold-out');
    }
    console.log('PASS exact and partial variation SKUs, Bangla digits, sibling deduplication, disabled variations and Woo stock visibility in suggestions and full results, including desktop and mobile See all results');
};
