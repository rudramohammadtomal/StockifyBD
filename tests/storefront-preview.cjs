// Windows local demo visual smoke. No external network, login or order submission.
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const dest = process.env.SBD_SCREENSHOT_DIR || path.join(root, 'screenshots');
fs.mkdirSync(dest, { recursive: true });
const chrome = spawn(path.join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe'), [
  '--headless', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--remote-debugging-pipe',
  '--disable-background-networking', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
  '--user-data-dir=' + ((process.argv.includes('--readme-gallery') || process.argv.includes('--confirmation') || process.argv.includes('--campaign-choice') || process.argv.includes('--meta-proof')) && process.env.SBD_LAB_SITE ? path.join(path.dirname(process.env.SBD_LAB_SITE), 'receipt-preview') : path.join(root, process.argv.includes('--readme-search') ? '.local/wc-readme-public' : process.argv.includes('--home-rotation') ? '.local/wc033-preview' : '.local/wc004-preview'))
], {windowsHide:true, stdio:['ignore','ignore','ignore','pipe','pipe']});
let seq = 0, buffer = '';
const pending = new Map();
chrome.stdio[4].setEncoding('utf8');
chrome.stdio[4].on('data', part => {
  buffer += part;
  let end;
  while ((end = buffer.indexOf('\0')) >= 0) {
    const msg = JSON.parse(buffer.slice(0,end));
    buffer = buffer.slice(end + 1);
    if (pending.has(msg.id)) { pending.get(msg.id)(msg); pending.delete(msg.id); }
  }
});
function call(method, params={}, sessionId) {
  const id = ++seq;
  return new Promise((resolve,reject) => {
    pending.set(id, m => m.error ? reject(Error(m.error.message)) : resolve(m.result));
    chrome.stdio[3].write(JSON.stringify({id,method,params,sessionId})+'\0');
  });
}
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
async function verify() {
  const {targetId} = await call('Target.createTarget',{url:'about:blank'});
  const {sessionId} = await call('Target.attachToTarget',{targetId,flatten:true});
  const send = (method,params) => call(method,params,sessionId);
  async function value(expression) {
    const reply = await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});
    if(reply.exceptionDetails) throw Error(reply.exceptionDetails.exception.description);
    return reply.result.value;
  }
  if (process.argv.includes('--readme-search')) {
    await send('Network.enable');
    await send('Network.clearBrowserCookies');
    const url = new URL('http://127.0.0.1:8895/');
    url.search = new URLSearchParams({post_type:'product',s:'\u0985\u09cd\u09af\u09be\u09aa\u09b2'});
    await send('Emulation.setDeviceMetricsOverride',{width:1200,height:860,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:url.href});
    for (let i=0;i<200;i++) {
      if (await value('document.readyState==="complete" && document.querySelector(".products .woocommerce-loop-product__title") && [...document.querySelectorAll(".products img")].slice(0,2).every(img=>img.complete && img.naturalWidth>0)').catch(()=>false)) {
        const {data}=await send('Page.captureScreenshot',{format:'webp',quality:82});
        fs.writeFileSync(path.join(root,'docs/screens/search-results.webp'),Buffer.from(data,'base64'));
        console.log('Captured current Bangla search results');
        await value('document.querySelector(".products .ajax_add_to_cart").click()');
        for (let n=0;n<120;n++) {
          if (await value('Number(document.querySelector(".cart-quantity")?.textContent)>0')) break;
          await pause(200);
        }
        if (!await value('Number(document.querySelector(".cart-quantity")?.textContent)>0')) throw Error('Demo basket did not update');
        for (const slug of ['cart','checkout']) {
          const legacy = await value('(async()=>{const r=await fetch("/?rest_route=/wp/v2/pages&slug='+slug+'&_fields=link");return (await r.json())[0]?.link})()');
          if (!legacy || new URL(legacy).origin !== url.origin) throw Error('Missing legacy '+slug);
          await send('Page.navigate',{url:legacy});
          let ready=false;
          const selector=slug==='cart'?'.wc-block-cart-items__row .wc-block-components-product-name':'.wc-block-components-order-summary-item .wc-block-components-product-name';
          for (let n=0;n<120;n++) {
            if (await value('document.readyState==="complete" && !!document.querySelector('+JSON.stringify(selector)+')?.textContent.trim()').catch(()=>false)) { ready=true; break; }
            await pause(250);
          }
          if (!ready) throw Error('Legacy '+slug+' did not render its block');
          const shot=await send('Page.captureScreenshot',{format:'webp',quality:82});
          fs.writeFileSync(path.join(root,'docs/screens/legacy-'+slug+'.webp'),Buffer.from(shot.data,'base64'));
          console.log('Captured legacy '+slug);
        }
        return;
      }
      await pause(200);
    }
    throw Error('Local search results did not render');
  }
  if (process.argv.includes('--readme-gallery')) return require('./readme-gallery.cjs')({send,value,pause});
  if (process.argv.includes('--catalog-review')) {
    const {pathToFileURL} = require('node:url');
    const report = pathToFileURL(path.join(root,'.local','feeds','stockifybd-catalog-review.html')).href;
    const visible = () => value("document.querySelectorAll('tbody tr:not([hidden])').length");
    const select = id => value("(()=>{const el=document.getElementById('issue'); el.value="+JSON.stringify(id)+"; el.dispatchEvent(new Event('change'));})()");
    for (const [device,width,height] of [['desktop',1280,800],['mobile',390,844]]) {
      await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
      await send('Page.navigate',{url:report});
      for (let attempt=0; attempt<100; attempt++) {
        if (await value("!!document.getElementById('count')?.textContent")) break;
        await pause(100);
      }
      const all = await visible();
      const match = await value("document.querySelectorAll('[data-issue=missing_brand_or_identifier]').length");
      if (!match || match >= all) throw Error('The full catalog must contain multiple review reasons.');
      await value("document.getElementById('issue').focus()");
      await select('missing_brand_or_identifier');
      const fits = await value('document.documentElement.scrollWidth <= window.innerWidth');
      if (await visible()!==match || !fits) throw Error('Catalog filter or layout differs at '+width);
      const precise = await value("Array.from(document.querySelectorAll('tbody tr:not([hidden])')).every(r=>r.dataset.issue==='missing_brand_or_identifier')");
      if (!precise) throw Error('Incorrectly filtered rows.');
      const shot = await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
      fs.writeFileSync(path.join(dest,'wc021-corrections-'+device+'.png'),Buffer.from(shot.data,'base64'));
      await select('brand_hint');
      const hints = await value("document.querySelectorAll('[data-brand-hint]').length");
      if (!hints || await visible()!==hints || hints>match) throw Error('Brand hint filter differs from the report.');
      await select('');
      if (await visible()!==all) throw Error('Could not restore the full report.');
      console.log('PASS',device,all,'catalog corrections;',match,'identifier reviews;',hints,'brand hints');
    }
    return;
  }
  if (process.argv.includes('--meta-proof')) return require('./meta-browser.cjs')({send,value,pause});
  if (process.argv.includes('--campaign-choice')) return require('./marketing-preview.cjs')({send,value,pause,dest});
  if (process.argv.includes('--account-proof')) return require('./shopping-account.cjs')({send,value,pause,dest});
  if (process.argv.includes('--shopping')) return require('./shopping-preview.cjs')({send,value,pause,dest});
  if (process.argv.includes('--category-guides')) return require('./category-guides.cjs')({send,value,pause,dest});
  if (process.argv.includes('--home-rotation')) return require('./home-rotation.cjs')({send,value,pause,dest});
  if (process.argv.includes('--pages') || process.argv.includes('--performance')) {
    return require('./store-pages-preview.cjs')({send,value,pause,dest});
  }
  if (process.argv.includes('--product-review')) return require('./product-review.cjs')({send,value,pause,dest});
  if (process.argv.includes('--catalog')) return require('./catalog-preview.cjs')({send,value,dest});
  if (process.argv.includes('--confirmation')) {
    const fixture = JSON.parse(fs.readFileSync(0,'utf8'));
    if (new URL(fixture.url).origin !== 'http://127.0.0.1:8896') throw Error('Expected fixture origin');
    await send('Network.enable');
    await send('Network.setCookies',{cookies:fixture.cookies});
    await send('Emulation.setDeviceMetricsOverride',{width:1200,height:960,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:fixture.url});
    for(let i=0;i<160;i++) {
      if(await value('document.readyState==="complete" && document.body.innerText.includes("Please pay the order total in cash")')) break;
      await pause(125);
    }
    if(!await value('!!document.querySelector(".woocommerce-order-overview") && document.body.innerText.includes("Please pay the order total in cash")')) throw Error('COD confirmation missing');
    const box=await value('(()=>{const b=document.querySelector(".woocommerce-order-overview").getBoundingClientRect();return {x:0,y:0,width:innerWidth,height:b.bottom+30,scale:1}})()');
    const image=await send('Page.captureScreenshot',{format:'png',clip:box});
    fs.writeFileSync(path.join(dest,'wc007-confirmation.png'),Buffer.from(image.data,'base64'));
    return;
  }
  if (process.argv.includes('--brand')) {
    for (const [device,width,height] of [['desktop',1440,950],['mobile',390,844]]) {
      await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
      await send('Page.navigate',{url:'http://127.0.0.1:8895/'});
      let ready=false;
      for(let i=0;i<160;i++) {
        ready=await value('document.readyState==="complete" && document.querySelector(".mast .brand img")?.naturalWidth>0');
        if(ready) break;
        await pause(125);
      }
      if(!ready || !await value('document.documentElement.scrollWidth===innerWidth && getComputedStyle(document.documentElement).getPropertyValue("--brand-orange").trim()==="#fb5731" && getComputedStyle(document.querySelector(".shop-button")).backgroundColor==="rgb(163, 62, 20)" && !!document.querySelector(".foot .brand img")')) throw Error('Brand or layout check failed at '+width);
      const {data}=await send('Page.captureScreenshot',{format:'png'});
      fs.writeFileSync(path.join(dest,'wc008-brand-'+device+'.png'),Buffer.from(data,'base64'));
      console.log('PASS storefront branding and width at',width);
    }
    return;
  }
  const base='http://127.0.0.1:8895/';
  for (const [device,width,height] of [['desktop',1440,960],['mobile',390,844]]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
if (process.argv.includes('--checkout')) {
      await send('Network.enable');
      await send('Network.clearBrowserCookies');
      await send('Page.navigate',{url:base+'?add-to-cart=15'});
      for(let i=0;i<100 && !await value('document.readyState==="complete" && !!document.querySelector(".cart-link")');i++) await pause(150);
      await send('Page.navigate',{url:base+'?page_id=17'});
      for(let i=0;i<100 && !await value('!!document.querySelector("#billing_state") && !!window.jQuery');i++) await pause(150);
      const district=device==='desktop'?'BD-13':'BD-60';
      const count=await value('document.querySelector("#billing_state").querySelectorAll("option[value]:not([value=\\"\\"])").length');
      if(!await value('document.querySelector("#billing_phone_field").classList.contains("validate-required")'))throw Error('Mobile number shown as optional');
      if(count!==64) throw Error('District count '+count);
      await value(`document.querySelector('#billing_first_name').value=${JSON.stringify(device==='desktop'?'Demo recipient':'নমুনা গ্রাহক')}; document.querySelector('#billing_city').value=${JSON.stringify(device==='desktop'?'Demo area':'নমুনা এলাকা')}; document.querySelector('#billing_address_1').value=${JSON.stringify(device==='desktop'?'Demo road':'নমুনা সড়ক')};jQuery('#billing_state').val('${district}').trigger('change');true`);
      let ready=false;
      for(let i=0;i<100;i++){
        ready=await value(`!!document.querySelector('#order_review .shipping .amount') && document.querySelector('#order_review .shipping .amount').textContent.replace(/[^0-9.]/g,'')==='${device==='desktop'?'70.00':'130.00'}' && !document.querySelector('#order_review .blockOverlay')`);
        if(ready)break;await pause(200);
      }
      if(!ready) throw Error('AJAX rate missing: '+await value('document.querySelector("#order_review")?.innerText'));
      if(!await value('innerWidth===document.documentElement.scrollWidth'))throw Error('Checkout overflow');
      const {data}=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:await value('document.documentElement.scrollHeight'),scale:1}});
      fs.writeFileSync(path.join(dest,'wc006-checkout-'+device+'.png'),Buffer.from(data,'base64'));
      console.log('PASS',device,district,'64 districts and live shipping total');
      continue;
    }

    if (process.argv.includes('--search')) {
      for (const [language,term] of [['english','Apple'],['bangla','অ্যাপল']]) {
        await send('Page.navigate',{url:base});
        for (let i=0; i<100 && !await value('!!document.querySelector(".quick-search [name=s]")'); i++) await pause(100);
        await value(`document.querySelector(".quick-search [name=s]").value=${JSON.stringify(term)};document.querySelector(".quick-search").requestSubmit();true`);
        for(let i=0;i<100 && !await value('!!document.querySelector(".full-search select[name=department]")');i++) await pause(100);
        await value('document.querySelector(".full-search [name=department]").value="audio";document.querySelector(".full-search").requestSubmit();true');
        let ready=false;
        for(let i=0;i<100;i++){
          ready=await value('document.readyState==="complete" && new URL(location.href).searchParams.get("department")==="audio" && document.querySelectorAll("li.product").length===2');
          if(ready)break; await pause(120);
        }
        if(!ready)throw Error('Filtered result did not load '+language);
        await value('Promise.all([...document.querySelectorAll("main img")].map(im=>{im.loading="eager";return im.decode()})).then(()=>true)');
        const ok=await value(`document.querySelector('.full-search [name=s]').value===${JSON.stringify(term)} && document.documentElement.scrollWidth<=innerWidth && document.querySelector('.full-search [name=department]').value==='audio' && [...document.querySelectorAll('li.product h2')].map(el=>el.textContent).sort().join('|')==='Apple AirPods Max · Silver|HomePod mini · Cosmic Grey'`);
        if(!ok)throw Error('Search state or layout mismatch '+language);
        const {data}=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:await value('document.documentElement.scrollHeight'),scale:1}});
        fs.writeFileSync(path.join(dest,'wc005-'+language+'-'+device+'.png'),Buffer.from(data,'base64'));
        console.log('PASS',device,language,'search form + Audio filter');
      }
      continue;
    }

    const pages={home:base};
    for (const name of ['home','shop','product','category','brand']) {
      const url=pages[name];
      if(!url || new URL(url).origin!==new URL(base).origin) throw Error('Missing local '+name+' link');
      await send('Page.navigate',{url:'about:blank'}); await send('Page.navigate',{url});
      let ready=false;
      for(let i=0;i<100;i++){
        ready=await value('location.origin === '+JSON.stringify('http://127.0.0.1:8895')+' && document.readyState==="complete" && !!document.querySelector("main h1")');
        if(ready)break; await pause(150);
      }
      if(!ready) throw Error('Page failed '+url+' '+await value('JSON.stringify([location.href,document.title,document.readyState])'));
      await value('Promise.all([...document.querySelectorAll("main img")].map(im=>{im.loading="eager"; return im.decode().catch(()=>{});})).then(()=>true)');
      await pause(650); // Woo animates the gallery on initialization.
      const state=await value(`({
        h1:document.querySelectorAll("h1").length,
        overflow:document.documentElement.scrollWidth>innerWidth,
        missing:[...document.querySelectorAll("main img")].filter(im=>!im.naturalWidth).map(im=>im.currentSrc||im.src), failed:[...document.querySelectorAll("main img")].some(im=>!im.naturalWidth),
        count:document.querySelectorAll("li.product").length,
        price:!!document.querySelector("main .price .amount"),
        form:!!document.querySelector(".product-detail form.cart"),
        stock:!!document.querySelector("main .availability,main .stock"),
        shop:document.querySelector("a.shop-button")?.href,
        category:[...document.querySelectorAll(".product_meta a")].find(a=>a.textContent.trim()==="Audio")?.href,
        brand:[...document.querySelectorAll(".product_meta a")].find(a=>a.textContent.trim()==="Apple")?.href,
        product:[...document.querySelectorAll("li.product a.woocommerce-loop-product__link")].find(a=>a.textContent.includes("AirPods Max"))?.href
      })`);
      if(state.h1!==1 || state.overflow || state.failed || !state.price || !state.stock ||
         (name==='product' ? !state.form : state.count !== (name==='category'?2:3))) throw Error(name+' '+JSON.stringify(state));
      if(name==='home') Object.assign(pages,{shop:state.shop,product:state.product});
      if(name==='product') Object.assign(pages,{category:state.category,brand:state.brand});
      const {data}=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:await value('document.documentElement.scrollHeight'),scale:1}});
      fs.writeFileSync(path.join(dest,'wc004-'+name+'-'+device+'.png'),Buffer.from(data,'base64'));
      console.log('PASS',device,name,state.count,'catalog cards');
    }
  }
}
const timeout=setTimeout(()=>{chrome.kill();process.exit(1);},process.argv.includes('--readme-gallery') ? 600000 : 150000);
verify().catch(e=>{console.error(e.message);process.exitCode=1;}).finally(()=>{clearTimeout(timeout);chrome.kill();});
