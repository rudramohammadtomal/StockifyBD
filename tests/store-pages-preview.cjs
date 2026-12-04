const fs = require('node:fs');
const path = require('node:path');

module.exports = async function ({send,value,pause,dest}) {
  const origin = 'http://127.0.0.1:8895';
  async function visit(route, selector) {
    await send('Page.navigate',{url:'about:blank'});
    await send('Page.navigate',{url:origin+route});
    for (let attempt=0; attempt<200; attempt++) {
      if (await value('document.readyState==="complete" && location.origin==='+JSON.stringify(origin)+' && !!document.querySelector('+JSON.stringify(selector)+')')) return;
      await pause(125);
    }
    throw Error('Page failed to finish loading '+route);
  }
  await send('Network.enable');
  if (process.argv.includes('--performance')) {
    await send('Network.setCacheDisabled',{cacheDisabled:true});
    await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    for (let sample=0; sample<3; sample++) {
      await send('Network.clearBrowserCookies');
      await visit('/','.feature h1');
      await pause(450);
      const report=await value(`(()=>{
        const nav=performance.getEntriesByType('navigation')[0], resources=performance.getEntriesByType('resource');
        return {ttfb:Math.round(nav.responseStart),load:Math.round(nav.loadEventEnd),requests:resources.length,bytes:resources.reduce((sum,r)=>sum+r.transferSize,nav.transferSize)};
      })()`);
      if (!report.load) throw Error('Incomplete navigation timing');
      console.log(JSON.stringify(report));
    }
    return;
  }
  for(const [device,width,height] of [['desktop',1440,950],['mobile',390,844]]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
    for(const [route,selector,file] of [['/returns-and-refunds/','.info-page','returns'],['/stockifybd-missing-product-test/','.missing-page','404']]) {
      await visit(route,selector);
      const response=await value(`fetch(location.href).then(r=>({status:r.status,robots:r.headers.get('X-Robots-Tag')}))`);
      if (response.status!==(file==='404'?404:200) || !await value('innerWidth===document.documentElement.scrollWidth && document.querySelectorAll("h1").length===1')) throw Error('Status or layout failure '+file);
      if (file==='returns') {
        if (!await value('!!document.querySelector(".info-page a[href=\'tel:+8801410702527\']") && !!document.querySelector(".review-note") && document.querySelector("meta[name=robots]").content.includes("noindex")')) throw Error('Telephone, preview label or robots missing');
        await value('document.querySelector("details.translation summary").click()');
        if (!await value('document.querySelector("details.translation").open')) throw Error('Translation inaccessible');
        await value('document.querySelector("details.translation summary").click()');
      } else if (!response.robots?.includes('noindex') || !await value('!!document.querySelector("form #missing-search") && !!document.querySelector(".error-categories a")')) throw Error('404 recovery missing');
      const shot=await send('Page.captureScreenshot',{format:'png'});
      fs.writeFileSync(path.join(dest,'wc015-'+file+'-'+device+'.png'),Buffer.from(shot.data,'base64'));
      console.log('PASS',device,file,response.status);
    }
  }
};
