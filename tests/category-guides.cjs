const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

module.exports = async function ({send, value, pause, dest}) {
    const origin = 'http://127.0.0.1:8895';
    const routes = [
        ['mobile-charging/power-banks', 'For a laptop', 'ল্যাপটপের'],
        ['router', 'How does internet', 'ব্রডব্যান্ডের'],
        ['earbuds', 'For a noisy commute', 'যাতায়াতের'],
        ['electronics/smart-watch', 'Want to answer calls', 'ঘড়ি'],
        ['keyboard', 'If you want Bangla', 'কিবোর্ডের'],
    ];
    const brandRoutes = [
        ['xiaomi','Xiaomi’s collection','ভ্যাকুয়াম'],
        ['1more','For ComfoBuds Mini','কানের টিপ'],
        ['enchen-2','This ENCHEN collection','চিরুনি'],
        ['nikon','The Nikon storage','কার্ড রিডার'],
        ['a4tech','A4TECH desk accessories','3000N কম্বোর'],
    ];
    const archives = [
        ...routes.map(([slug,...text])=>['/product-category/'+slug+'/',...text]),
        ...brandRoutes.map(([slug,...text])=>['/brand/'+slug+'/',...text]),
    ];
    async function visit(url) {
        await send('Page.navigate', {url});
        for (let tries = 0; tries < 150; tries++) {
            if (await value('location.href === '+JSON.stringify(url)+' && document.readyState === "complete"')) return;
            await pause(120);
        }
        throw Error('Timed out loading '+url);
    }
    for (const [device,width,height] of [['desktop',1440,950], ['mobile',390,844]]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
        for (const [route,lead,bangla] of archives) {
            const url = origin+route;
            await visit(url);
            const guides = await value('Array.from(document.querySelectorAll(".term-description"), el=>el.innerText)');
            assert.equal(guides.length,1,url);
            assert.ok(guides[0].startsWith(lead) && guides[0].includes(bangla),url);
            assert.ok(await value('document.querySelector(".term-description [lang=bn]")?.textContent.includes('+JSON.stringify(bangla)+')'),url);
            assert.ok(await value('Array.from(document.querySelectorAll(".woocommerce-breadcrumb a"), a=>getComputedStyle(a).textDecorationLine).includes("underline")'),url);
            assert.ok(await value('document.querySelector("meta[name=description]").content.startsWith('+JSON.stringify(lead)+')'),url);
            assert.equal(await value('document.querySelector("link[rel=canonical]").href'),url);
            assert.ok(await value('document.querySelectorAll("h1").length===1 && !!document.querySelector(".products li.product a[href]") && document.documentElement.scrollWidth<=innerWidth'),url);
            assert.ok(await value('document.querySelector("meta[name=robots]").content.includes("noindex")'),url);
            if (route==='/product-category/earbuds/' || route==='/brand/xiaomi/') {
                await value('document.querySelector(".term-description").scrollIntoView({block:"center"}); true');
                const shot = await send('Page.captureScreenshot',{format:'png'});
                fs.writeFileSync(path.join(dest,(route.startsWith('/brand/')?'wc016-brand-guide-':'wc016-category-guide-')+device+'.png'),Buffer.from(shot.data,'base64'));
            }
        }
        const next = origin+'/product-category/earbuds/page/2/';
        await visit(next);
        assert.equal(await value('document.querySelectorAll(".term-description").length'),0);
        assert.equal(await value('document.querySelector("link[rel=canonical]").href'),next);
        assert.ok(await value('!!document.querySelector(".products li.product a[href]")'));
        const preferred = origin+'/product-category/mobile-charging/power-banks/';
        for (const alias of ['accessories/power-bank','powerbank']) {
            await visit(origin+'/product-category/'+alias+'/');
            assert.equal(await value('document.querySelector("link[rel=canonical]").href'),preferred);
            assert.equal(await value('[...document.querySelectorAll("main a")].find(a=>a.textContent.trim()==="Browse the full Power Banks collection")?.href'),preferred);
            assert.ok(await value('!!document.querySelector(".term-description [lang=bn]")'));
        }
        console.log('PASS',device,'five category and five brand guides, product links, metadata, pagination and viewport width');
    }
};
