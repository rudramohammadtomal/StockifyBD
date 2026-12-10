// Optional local audit. Resolve the existing QA installation through NODE_PATH.
const assert = require('node:assert/strict');
const path = require('node:path');
const {chromium} = require('playwright-core');
const origin = 'http://127.0.0.1:8895';
const samples = [
    ['/',390], ['/shop/',390], ['/brand/xiaomi/',1440], ['/product-category/earbuds/',390],
    ['/product/xiaomi-sound-pocket-portable-bluetooth-speaker/',390],
    ['/product/xiaomi-sound-pocket-portable-bluetooth-speaker/',1440],
    ['/product/1more-comfobuds-mini-hybrid-active-noise-cancelling-earbuds/',1440],
    ['/delivery-and-payment/',390], ['/shopping-faq/',1440], ['/shop/page/2/',390],
    ['/?s=xiaomi&post_type=product',390],
];

async function scan(page, label) {
    const issues = await page.evaluate(async () => {
        const result = await axe.run(document, {
            runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']},
            resultTypes:['violations'],
        });
        return result.violations.map(rule => ({id:rule.id, elements:rule.nodes.map(node=>node.target)}));
    });
    assert.deepEqual(issues,[],label+' '+JSON.stringify(issues));
    console.log('PASS',label);
}

(async () => {
    const browser = await chromium.launch({
        executablePath:path.join(process.env.ProgramFiles,'Google/Chrome/Application/chrome.exe'),headless:true,
    });
    try {
        const context = await browser.newContext({serviceWorkers:'block'});
        await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        const page = await context.newPage();
        for (const [route,width] of samples) {
            await page.setViewportSize({width,height:860});
            const response = await page.goto(origin+route,{waitUntil:'domcontentloaded',timeout:60000});
            assert.equal(response.status(),200,route);
            await page.locator('main').waitFor();
            await page.addScriptTag({path:require.resolve('axe-core/axe.min.js')});
            await scan(page,route+' at '+width);
            if (route === '/shop/') {
                const trigger = page.locator('.filter-panel summary');
                const dialog = page.getByRole('dialog',{name:'Shop filters'});
                await trigger.focus();
                await page.keyboard.press('Enter');
                await dialog.waitFor();
                assert.ok(await dialog.evaluate(el=>el.open));
                await scan(page,'open shop filters at '+width);
                await page.keyboard.press('Shift+Tab');
                assert.ok(await dialog.locator('.apply-filters').evaluate(el=>el===document.activeElement));
                await page.keyboard.press('Tab');
                assert.ok(await dialog.getByRole('button',{name:'Close filters'}).evaluate(el=>el===document.activeElement));
                await page.keyboard.press('Escape');
                await dialog.waitFor({state:'hidden'});
                assert.ok(await trigger.evaluate(el=>el===document.activeElement));
            }
        }
    } finally {
        await browser.close();
    }
})().catch(error=>{console.error(error);process.exitCode=1;});
