const fs = require('node:fs');
const path = require('node:path');
const origin = 'http://127.0.0.1:8895';

module.exports = async function ({send,value,pause,dest}) {
  async function waitFor(condition) {
    for (let i=0;i<200;i++) {
      if (await value(condition)) return;
      await pause(100);
    }
    throw Error('Missing state: '+condition);
  }
  async function open(url,selector) {
    if (new URL(url).origin!==origin) throw Error('Expected a local store URL');
    await send('Page.navigate',{url:'about:blank'});
    await send('Page.navigate',{url});
    await waitFor('document.readyState==="complete" && !!document.querySelector('+JSON.stringify(selector)+')');
  }
  async function check(expression, label) {
    if (!await value(expression)) throw Error(label);
  }
  async function shot(name) {
    if (await value('!!document.querySelector(".woocommerce-product-gallery")')) await waitFor('getComputedStyle(document.querySelector(".woocommerce-product-gallery")).opacity==="1"');
    const {data}=await send('Page.captureScreenshot',{format:'png'});
    fs.writeFileSync(path.join(dest,'wc030-'+name+'.png'),Buffer.from(data,'base64'));
  }
  const baseline=process.argv.includes('--baseline');
  await send('Network.enable');
  await send('Network.clearBrowserCookies');
  await send('Network.setCacheDisabled',{cacheDisabled:true});
  await open(origin+'/','li.product a.woocommerce-loop-product__link');
  const product=await value('document.querySelector("li.product a.woocommerce-loop-product__link").href');
  for (const width of baseline?[390]:[320,390,768,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:width>760?950:844,deviceScaleFactor:1,mobile:width<=760});
    await send('Emulation.setTouchEmulationEnabled',{enabled:width<=760});
    await open(product,'form.cart .single_add_to_cart_button');
    await waitFor('document.querySelector(".woocommerce-product-gallery img.wp-post-image")?.naturalWidth>0');
    const state=await value(`(()=>{
      const y=s=>Math.round(document.querySelector(s).getBoundingClientRect().top);
      const nav=performance.getEntriesByType('navigation')[0],res=performance.getEntriesByType('resource');
      return {title:y('.product_title'),image:y('.woocommerce-product-gallery'),price:y('p.price'),action:y('.single_add_to_cart_button'),
        width:document.documentElement.scrollWidth,requests:res.length,bytes:res.reduce((n,r)=>n+r.transferSize,nav.transferSize),load:Math.round(nav.loadEventEnd)};
    })()`);
    console.log(width,JSON.stringify(state));
    if (baseline) {await shot('before-mobile'); return;}
    if (state.width>width || (width<=390 && (state.title>=state.image || state.price>=state.image || state.action+48>844))) throw Error('Product reading order, action or viewport');
    await check('document.querySelectorAll("h1").length===1 && document.querySelector(".single_add_to_cart_button").offsetHeight>=44 && !!document.querySelector(".product_meta .sku")','Missing product identity or action');
    await check('document.querySelector(".product-path a")?.textContent==="Shop"','Missing shop breadcrumb');
    if(width===390 || width===1440) await shot(width===390?'product-mobile':'product-desktop');
    if(width===390) {
      await check('!window.wc_single_product_params.zoom_enabled','Touch gallery loaded the hover lens');
      await value('document.querySelector(".woocommerce-product-gallery__image a").click()');
      await waitFor('!!document.querySelector(".pswp--open")');
      await value('document.querySelector(".pswp__button--close").click()');
      await waitFor('!document.querySelector(".pswp--open")');
      await value('document.querySelector(".purchase-help summary").click()');
      await check('document.querySelector(".purchase-help").open && document.querySelectorAll(".purchase-help a").length===2','Delivery and return links');
      await value('document.querySelector(".purchase-help summary").click()');
    }
  }
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await send('Emulation.setTouchEmulationEnabled',{enabled:true});
  await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
  if(process.env.SBD_VARIABLE_URL) {
    await open(process.env.SBD_VARIABLE_URL,'.variations_form');
    await check('!!document.querySelector(".variations select") && document.documentElement.scrollWidth===innerWidth','Native variation controls or width');
    await value(`(async()=>{
      for(const select of document.querySelectorAll('.variations select')){
        const next=[...select.options].find(o=>o.value && !o.disabled);
        if(!next) throw Error('No available option');
        select.value=next.value;select.dispatchEvent(new Event('change',{bubbles:true}));
      }
    })()`);
    await waitFor('Number(document.querySelector("input.variation_id")?.value)>0 && !document.querySelector(".single_add_to_cart_button").classList.contains("disabled")');
    console.log('PASS available variation selection');
  }
  await open(product,'.product-heading');
  const quantity=await value('document.querySelector(".quantity .qty").value');
  await value('document.querySelector("form.cart .single_add_to_cart_button").click();true');
  await waitFor('!!document.querySelector(".woocommerce-message .notice-checkout")');
  const checkout=await value('document.querySelector(".woocommerce-message .notice-checkout").href');
  const cart=await value('document.querySelector(".woocommerce-message .wc-forward").href');
  await open(cart,'.woocommerce-cart-form');
  await check('document.querySelector(".cart_item .qty")?.value==='+JSON.stringify(quantity),'Unexpected cart quantity');
  await open(checkout,'form.checkout #place_order');
  await waitFor('!!document.querySelector("#billing_state option[value=\'BD-13\']") && !document.querySelector("#order_review .blockOverlay")');
  await check('!!document.querySelector(".return-to-cart") && !document.querySelector(".quick-search") && document.querySelector("#payment_method_cod") && document.documentElement.scrollWidth===innerWidth','Guest COD header, payment or width');
  await shot('checkout-mobile');
  await value('document.querySelector(".return-to-cart").click()');
  await waitFor('!!document.querySelector(".woocommerce-cart-form .cart_item .qty")');
  await check('document.querySelector(".cart_item .qty").value==='+JSON.stringify(quantity),'Back navigation lost cart');
  console.log('PASS confirmed add, cart quantity, guest COD checkout and back-to-cart link. Order submission omitted.');
};
