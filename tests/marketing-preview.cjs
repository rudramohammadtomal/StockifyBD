const fs = require('node:fs');
const path = require('node:path');

module.exports = async ({send,value,pause,dest}) => {
  const site = process.env.SBD_LAB_SITE;
  const marker = site && path.join(path.dirname(site),'fixture-marker');
  if (!marker || fs.readFileSync(marker,'utf8').trim() !== 'stockifybd-wc002-offline-v1') throw Error('Disposable store required');
  const url = new URL(fs.readFileSync(0,'utf8').trim());
  if (url.origin !== 'http://127.0.0.1:8896' || !/^\?page_id=\d+$/.test(url.search)) throw Error('Expected public fixture policy');
  for (const [device,width,height] of [['desktop',1200,800],['mobile',390,844]]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
    await send('Page.navigate',{url:url.href});
    let ready=false;
    for (let n=0; n<120; n++) {
      if (await value('document.readyState==="complete" && !!document.querySelector("#campaign-choice button[value=off]")')) { ready=true; break; }
      await pause(100);
    }
    if (!ready || !await value('!!document.querySelector("#campaign-choice button[value=allow]") && document.documentElement.scrollWidth<=innerWidth')) throw Error('Preference form or layout failed');
    if (!await value('Array.from(document.querySelectorAll("#campaign-choice button")).every(b=>b.getBoundingClientRect().height>=44)')) throw Error('Consent controls too small');
    await value('document.querySelector("#campaign-choice").scrollIntoView({block:"center",behavior:"instant"})');
    const {data}=await send('Page.captureScreenshot',{format:'png'});
    fs.writeFileSync(path.join(dest,'wc019-campaign-choice-'+device+'.png'),Buffer.from(data,'base64'));
  }
  console.log('PASS consent choices at desktop and mobile widths');
};
