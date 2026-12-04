// Windows local demo visual smoke. No external network, login or order submission.
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const dest = path.join(root, 'screenshots');
fs.mkdirSync(dest, { recursive: true });
const chrome = spawn(path.join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe'), [
  '--headless', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--remote-debugging-pipe',
  '--disable-background-networking', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
  '--user-data-dir=' + (process.argv.includes('--confirmation') && process.env.SBD_LAB_SITE ? path.join(path.dirname(process.env.SBD_LAB_SITE), 'receipt-preview') : path.join(path.dirname(process.env.SBD_LAB_SITE), 'staff-preview'))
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
  const fixture=JSON.parse(fs.readFileSync(0,'utf8'));
  if(fixture.label==='tracking') {
    if(!/^http:\/\/127\.0\.0\.1:8896\/track-order\/#t=[a-f0-9]{64}$/.test(fixture.url)) throw Error('Expected one-time loopback link');
    await send('Network.enable');
    await send('Page.navigate',{url:fixture.url});
    for(let i=0;i<160;i++){
      if(await value('location.hash==="" && document.getElementById("parcel-code")!==null && document.readyState==="complete"')) break;
      await pause(125);
    }
    if(!await value('location.href==="http://127.0.0.1:8896/track-order/" && !!document.getElementById("parcel-code")')) throw Error('Guest browser exchange failed: '+await value('JSON.stringify([location.pathname,!!location.hash,document.title,document.querySelector("[role=alert]")?.textContent,document.querySelector(".overview")!==null])'));
    for(const [device,width,height] of [['desktop',1440,950],['mobile',390,844]]){
      await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
      await value('document.querySelector(".brand img").decode().then(()=>true)');
      if(!await value('document.documentElement.scrollWidth===innerWidth && document.querySelector(".events .timeline").children.length===2')) throw Error('Timeline or responsive width check failed');
      const full=await value('document.documentElement.scrollHeight');
      const {data}=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:full,scale:1}});
      fs.writeFileSync(path.join(dest,'wc011-tracking-'+device+'.png'),Buffer.from(data,'base64'));
    }
    return;
  }
  if(new URL(fixture.url).origin!=='http://127.0.0.1:8896'||!['manual','confirmed','packed'].includes(fixture.label))throw Error('Unexpected fixture');
  await send('Network.enable');await send('Network.setCookies',{cookies:fixture.cookies});
  await send('Emulation.setDeviceMetricsOverride',{width:1360,height:1050,deviceScaleFactor:1,mobile:false});
  await send('Page.navigate',{url:fixture.url});
  let ready=false;for(let i=0;i<140;i++){ready=await value('document.readyState==="complete" && !!document.querySelector(".sbd-desk")');if(ready)break;await pause(125);}
  if(!ready)throw Error('Missing admin screen');
  const clip=await value('(()=>{const b=document.querySelector(".sbd-desk").getBoundingClientRect();return {x:Math.max(0,b.x-12),y:b.y,width:b.width+24,height:b.height+14,scale:1}})()');
  const image=await send('Page.captureScreenshot',{format:'png',clip,captureBeyondViewport:true});
  fs.writeFileSync(path.join(dest,'wc008-'+fixture.label+'.png'),Buffer.from(image.data,'base64'));
}
verify().catch(e=>{console.error(e.message);process.exitCode=1;}).finally(()=>chrome.kill());