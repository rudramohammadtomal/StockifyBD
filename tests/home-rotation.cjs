const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

module.exports = async ({send,value,pause,dest}) => {
    const home = 'http://127.0.0.1:8895/';
    const cards = '.sbd-home-collection li.product';
    const wait = async expression => {
        for (let i=0;i<180;i++) {
            if (await value(expression)) return;
            await pause(150);
        }
        throw Error('Homepage browser check timed out: '+expression);
    };
    const ids = () => value('Array.from(document.querySelectorAll("'+cards+'"), e=>e.className.match(/\\bpost-(\\d+)\\b/)[1])');
    const shot = async name => {
        const {data}=await send('Page.captureScreenshot',{format:'png'});
        fs.writeFileSync(path.join(dest,name+'.png'),Buffer.from(data,'base64'));
    };
    await send('Network.enable');
    await send('Network.clearBrowserCookies');
    let previous=[];
    for (const [device,width,height] of [['desktop',1440,950],['mobile',390,844]]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
        await send('Page.navigate',{url:'about:blank'});
        await send('Page.navigate',{url:home});
        await wait('document.readyState==="complete" && document.querySelectorAll("'+cards+'").length===100');
        let current=await ids();
        assert.equal(new Set(current).size,100);
        assert.ok(current.slice(0,12).includes('2987'));
        if (previous.length) assert.notDeepEqual(current,previous);
        await send('Page.reload',{ignoreCache:true});
        await wait('document.readyState==="complete" && document.querySelectorAll("'+cards+'").length===100 && Array.from(document.querySelectorAll("'+cards+'")).map(e=>e.className.match(/\\bpost-(\\d+)\\b/)[1]).join(",")!==\''+current.join(',')+'\'');
        previous=current; current=await ids();
        assert.equal(new Set(current).size,100);
        assert.ok(current.slice(0,12).includes('2987'));
        assert.ok(current.filter(id=>!previous.includes(id)).length>50);
        assert.ok(await value('document.querySelectorAll(".sbd-home-collection > .woocommerce:first-of-type .product_cat-smart-watch, .sbd-home-collection > .woocommerce:first-of-type .product_cat-smartwatches").length>=3'));
        await wait('Array.from(document.querySelectorAll(".sbd-home-collection img")).slice(0,3).every(i=>i.complete && i.naturalWidth>0)');
        await shot('wc033-home-'+device);
        await value('document.querySelector(".home-blocks h2").scrollIntoView(); true');
        await pause(250);
        await shot('wc033-collection-'+device);
        const n=await value('document.querySelectorAll(".sbd-home-batch").length');
        for (let i=0;i<n;i++) {
            await value('document.querySelectorAll(".sbd-home-batch")['+i+'].scrollIntoView();true');
            await wait('!document.querySelectorAll(".sbd-home-batch")['+i+'].hasAttribute("data-batch")');
        }
        assert.deepEqual(await ids(),current);
        assert.equal(await value('document.querySelectorAll(".sbd-home-collection .product .price").length'),100);
        assert.ok(await value('document.documentElement.scrollWidth<=innerWidth && document.querySelectorAll(".sbd-home-collection .product a.button").length===100'));
        if (device==='mobile') {
            await value('document.querySelector(".sbd-home-batch .ajax_add_to_cart").click();true');
            await wait('Number(document.querySelector(".cart-quantity").textContent)===1');
            console.log('PASS deferred native add-to-cart updated the badge');
        }
        previous=current;
        console.log('PASS',device,'100 distinct products, fresh reload, exact local model and three category picks, all batches, prices and native actions, no overflow');
    }
    await send('Network.clearBrowserCookies');
};
