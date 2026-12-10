const fs=require('node:fs');
module.exports=async({send,value,pause})=>{
  const input=JSON.parse(fs.readFileSync(0,'utf8'));
  if (new URL(input.url).origin!=='http://127.0.0.1:8896' ||
      input.cookies.some(c=>c.name!=='sbd_campaign_choice' || c.url!=='http://127.0.0.1:8896/')) throw Error('Disposable store required');
  await send('Page.enable');
  await send('Network.enable');
  await send('Network.setCookies',{cookies:input.cookies});
  await send('Page.addScriptToEvaluateOnNewDocument',{source:
    'window.fixturePixel=[];window.addEventListener("stockifybd:mock-pixel",e=>window.fixturePixel.push(e.detail));'});
  await send('Page.navigate',{url:input.url});
  for(let i=0;i<150;i++) {
    if(await value('document.readyState==="complete" && window.fixturePixel?.length===2')) {
      console.log(JSON.stringify(await value('window.fixturePixel')));
      return;
    }
    await pause(100);
  }
  const state=await value('({panel:!!document.querySelector("#sbd-mock-pixel"),listener:Array.isArray(window.fixturePixel),calls:window.fixturePixel?.length,product:document.body.classList.contains("single-product")})');
  throw Error('Missing browser mock events: '+JSON.stringify(state));
};
