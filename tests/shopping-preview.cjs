const fs=require('node:fs'), path=require('node:path');
module.exports=async({send,value,pause,dest})=>{
 const base='http://127.0.0.1:8895';
 const wait=async(expr)=>{for(let i=0;i<150;i++){if(await value(expr).catch(()=>false))return;await pause(100)} throw Error(expr)};
 const go=async(url)=>{await send('Page.navigate',{url}); await wait('document.readyState==="complete" && !!document.querySelector(".mast")');};
 const shot=async(name)=>fs.writeFileSync(path.join(dest,'wc032-'+name+'.png'),Buffer.from((await send('Page.captureScreenshot',{format:'png'})).data,'base64'));
 await send('Network.enable'); await send('Network.clearBrowserCookies');
 for(const [device,width,height] of [['desktop',1440,900],['mobile',390,844]]){
   await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
   await go(base+'/'); await value('document.querySelector(".shop-nav summary").click()');
   await wait('document.querySelector(".shop-nav details[open] .browse-links a")?.textContent==="Shop"');
   await value('document.querySelector(".shop-nav summary").click(); const i=document.querySelector(".quick-search [name=s]"); i.focus(); i.value="anker"; i.dispatchEvent(new Event("input"))'.replace('const i=','var i='));
   await wait('document.querySelectorAll(".suggestions:not([hidden]) a").length===7'); await shot('search-'+device);
   await value('i.dispatchEvent(new KeyboardEvent("keydown",{key:"ArrowDown",bubbles:true}))');
   await wait('i.getAttribute("aria-activedescendant")==="sbd-option-0"');
   await value('i.value="অ্যাপল";i.dispatchEvent(new Event("input"))'); await wait('document.querySelector(".all-results")?.textContent.includes("অ্যাপল") && !document.querySelector(".suggestions").hidden');
   await go(base+'/my-account/'); await wait('!!document.querySelector("form.login")'); await shot('account-'+device);
   if(await value('document.documentElement.scrollWidth>innerWidth'))throw Error('Overflow');
 }
 await go(base+'/shop/'); await value('scrollTo(0,700)'); await pause(160);
 const before=await value('scrollY'); await send('Page.reload'); await wait('document.readyState==="complete" && Math.abs(scrollY-'+before+')<3');
 await value('document.querySelector(".products a").click()'); await wait('document.body?.classList.contains("single-product")'); await value('history.back()');
 await wait('document.querySelector(".products") && Math.abs(scrollY-'+before+')<3');
 const result=await value('(async()=>{const a=document.querySelector(".products .ajax_add_to_cart"); if(!a)return false; a.click();return true})()'); if(!result)throw Error('Missing AJAX product');
 await wait('Number(document.querySelector(".cart-quantity").textContent)>0');
 await value('document.querySelector(".cart-link").click()'); await wait('!!document.querySelector(".woocommerce-cart-form")'); await shot('cart-mobile');
 const cookies=(await send('Network.getCookies',{urls:[base+'/']})).cookies;
 if(!cookies.some(c=>c.name.startsWith('wp_woocommerce_session_')&&c.session))throw Error('Expected session-only Woo cookie');
 await value('document.querySelector("[name=sbd_cart_preference]").click()'); await wait('document.querySelector("[name=sbd_cart_preference]")?.value==="session"');
 await value('document.querySelector("[name=sbd_cart_preference]").click()'); await wait('document.querySelector("[name=sbd_cart_preference]")?.value==="remember"');
 await value('document.querySelector(".remove").click()'); await wait('Number(document.querySelector(".cart-quantity").textContent)===0');
 console.log('PASS six live results, all-results link, Bangla refresh, keyboard selection, Browse, mobile account, session cart, remember/revoke, removal and scroll restoration');
};
