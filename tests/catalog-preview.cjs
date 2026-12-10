// Runs inside the existing offline Chrome smoke harness against the imported local catalog.
const fs = require('node:fs');
const path = require('node:path');
const wait = ms => new Promise(resolve=>setTimeout(resolve,ms));

module.exports = async function catalogPreview({send,value,dest}) {
    const base = 'http://127.0.0.1:8895/';
    async function until(expression, description) {
        for (let i=0;i<180;i++) {
            if (await value(expression)) return;
            await wait(120);
        }
        throw Error(description);
    }
    async function navigate(url,selector) {
        if (new URL(url).origin !== new URL(base).origin) throw Error('Nonlocal test URL');
        await send('Page.navigate',{url:'about:blank'});
        await send('Page.navigate',{url});
        await until('document.readyState==="complete" && !!document.querySelector('+JSON.stringify(selector)+')','Missing '+selector);
    }
    async function capture(name) {
        await value('Promise.all([...document.images].filter(im=>im.getBoundingClientRect().top<innerHeight).map(im=>im.decode().catch(()=>{}))).then(()=>true)');
        if(name.startsWith('product-')) await until('Number(getComputedStyle(document.querySelector(".woocommerce-product-gallery")).opacity)>=0.99','Product gallery still loading');
        const {data} = await send('Page.captureScreenshot',{format:'png'});
        fs.writeFileSync(path.join(dest,'wc029-'+name+'.png'),Buffer.from(data,'base64'));
    }
    await navigate(base,'.shop-nav a');
    const shop = await value('document.querySelector(".shop-nav a").href');
    for (const width of [1440,320,390,768]) {
        const mobile=width<=760;
        await send('Emulation.setDeviceMetricsOverride',{width,height:mobile?844:950,deviceScaleFactor:1,mobile});
        await navigate(shop,'.archive-view ul.products li.product');
        const state=await value('({header:Math.round(document.querySelector(".mast").getBoundingClientRect().height),first:Math.round(document.querySelector(".archive-view li.product").getBoundingClientRect().top),categories:document.querySelector("[name=department]").options.length-1,brands:document.querySelector("[name=maker]").options.length-1,overflow:document.documentElement.scrollWidth>innerWidth,open:document.querySelector(".filter-panel").open,h1:document.querySelectorAll("h1").length,sort:!!document.querySelector(".catalog-toolbar .orderby"),cards:document.querySelectorAll(".archive-view li.product").length})');
        console.log('Shop',width,state);
        if(state.overflow || state.h1!==1 || !state.sort || state.open===mobile || state.categories<=100 || state.brands<=100 || state.first>innerHeightFor(mobile)/2) throw Error('Catalog layout failed at '+width);
        if(width===1440) await capture('shop-desktop');
        if(width===390) {
            await capture('shop-mobile');
            await value('document.querySelector(".filter-panel summary").click()');
            await until('!!document.querySelector("dialog[open] [data-close-filters]:focus")','Filter focus missing');
            await capture('filters-mobile');
            await value('document.querySelector("dialog select[name=maker]").selectedIndex=115');
            for (const [modifiers,control] of [[8,'.apply-filters'],[0,'[data-close-filters]']]) {
                const tab = {key:'Tab',code:'Tab',windowsVirtualKeyCode:9,modifiers};
                await send('Input.dispatchKeyEvent',{...tab,type:'keyDown'});
                await send('Input.dispatchKeyEvent',{...tab,type:'keyUp'});
                if (!await value('document.activeElement.matches('+JSON.stringify(control)+')')) throw Error('Tab left the filter dialog');
            }
            await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
            await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
            await until('!document.querySelector("dialog[open]") && document.activeElement.matches(".filter-panel summary") && document.querySelector(".full-search [name=maker]").value===""','Dismiss/focus/reset failed');
            await value('document.querySelector(".filter-panel summary").click()');
            const maker=await value('document.querySelector(".full-search [name=maker]").options[115].value');
            await value('document.querySelector(".full-search [name=maker]").selectedIndex=115;document.querySelector(".full-search").requestSubmit();true');
            await until('document.readyState==="complete" && !!document.querySelector(".active-filters") && new URL(location.href).searchParams.get("maker")==='+JSON.stringify(maker),'Brand selection failed');
            await until('!!document.querySelector(".archive-view li.product")','Populated brand gave no products');
            await value('document.querySelector(".catalog-toolbar .orderby").value="price";document.querySelector(".catalog-toolbar .woocommerce-ordering").submit();true');
            await until('document.readyState==="complete" && new URL(location.href).searchParams.get("orderby")==="price" && document.querySelector(".full-search [name=orderby]")?.value==="price" && document.querySelector(".full-search [name=maker]")?.value==='+JSON.stringify(maker),'Sort lost filters');
            const clear=await value('document.querySelector(".clear-filters").href');
            await navigate(clear,'.filter-panel');
            await value('document.querySelector(".filter-panel summary").click();document.querySelector(".full-search [name=department]").value="audio";document.querySelector(".full-search [name=availability]").value="instock";document.querySelector(".full-search [name=price_to]").value="৫০০০০";document.querySelector(".full-search").requestSubmit();true');
            await until('document.readyState==="complete" && document.querySelectorAll(".active-filters a").length===4 && !!document.querySelector(".archive-view li.product")','Combined Bangla budget/category/stock failed');
            const remove=await value('document.querySelector(".active-filters a").href');
            await navigate(remove,'.active-filters');
            if(!await value('!new URL(location.href).searchParams.has("department") && new URL(location.href).searchParams.get("price_to")==="50000"'))throw Error('Removing a single filter lost state');
        }
    }
    await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    await navigate(base,'.feature .browse-menu a');await capture('home-mobile');
    await value('document.querySelector(".quick-search [name=s]").value="STOCKIFY-DEMO-101";document.querySelector(".quick-search").requestSubmit();true');
    await until('document.readyState==="complete" && document.querySelector(".archive-view li.product") && document.querySelector(".active-filters")','Exact SKU search');
    const detail=await value('document.querySelector(".archive-view li.product a.woocommerce-loop-product__link").href');
    await navigate(detail,'form.cart');
    await capture('product-mobile');
    if(!await value('document.documentElement.scrollWidth===innerWidth'))throw Error('Product overflow');
    for (const [taxonomy,filter] of [['/product-category/','department'],['/brand/','maker']]) {
        await navigate(detail,'.product_meta');
        const selector='.product_meta a[href*="'+taxonomy+'"]';
        const archive=await value('document.querySelector('+JSON.stringify(selector)+')?.href');
        if(!archive) throw Error('Missing native '+taxonomy+' link');
        await navigate(archive,'.archive-view li.product');
        if(!await value('!!document.querySelector(".full-search [name='+filter+']").value && !document.documentElement.classList.contains("filters-open")')) throw Error('Archive filter context lost');
    }
    await navigate(base+'?post_type=product&s='+encodeURIComponent('অ্যাপল'),'.archive-view li.product');
    if(!await value('document.querySelector(".quick-search [name=s]").value==="অ্যাপল"')) throw Error('Bangla search was lost');
    await navigate(base+'?post_type=product&s=stockify-no-such-model-82930','.archive-view');
    if(!await value('!!document.querySelector(".clear-filters") && !document.querySelector(".archive-view li.product")'))throw Error('No-results recovery');
    await send('Emulation.setDeviceMetricsOverride',{width:1440,height:950,deviceScaleFactor:1,mobile:false});
    for(const [name,url,selector] of [['home',base,'.home-blocks li.product'],['product',detail,'form.cart']]) {
        await navigate(url,selector);
        if(!await value('document.documentElement.scrollWidth===innerWidth && document.querySelectorAll("main h1").length===1')) throw Error('Desktop '+name+' layout');
        await capture(name+'-desktop');
    }
    await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    await send('Emulation.setScriptExecutionDisabled',{value:true});
    try {
        await navigate(shop,'.filter-panel');
        await value('document.querySelector(".filter-panel summary").click()');
        if(!await value('document.querySelector(".filter-panel").open && document.querySelector(".apply-filters").getBoundingClientRect().height>0'))throw Error('No-script filter fallback');
    } finally { await send('Emulation.setScriptExecutionDisabled',{value:false}); }
    console.log('PASS responsive shop, complete taxonomy lists, filtering/sorting, dialog keyboard recovery, SKU lookup and no-script fallback');
};
function innerHeightFor(mobile) {return mobile?844:950;}
