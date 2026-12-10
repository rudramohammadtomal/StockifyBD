const fs=require('node:fs'),path=require('node:path'),{spawn,execFileSync}=require('node:child_process');
module.exports=async({send,value,pause,dest})=>{
 const site=process.env.SBD_LAB_SITE,root=path.resolve(__dirname,'..');
 if(!site || path.dirname(path.dirname(site))===site || path.dirname(path.dirname(path.dirname(site)))!==root || fs.readFileSync(path.join(site,'../fixture-marker'),'utf8').trim()!=='stockifybd-wc002-offline-v1')throw Error('Disposable fixture required');
 const php=path.join(root,'.local/wc-lab/php/php.exe'),base='http://127.0.0.1:8896';
 const fixture=(file,...args)=>execFileSync(php,[path.join(root,'.local/wp-cli.phar'),'--path='+site,'eval-file',path.join(root,'tests',file),...args],{encoding:'utf8'});
 const seed=JSON.parse(fixture('shopping-fixture.php'));
 const server=spawn(php,['-S','127.0.0.1:8896','-t',site],{windowsHide:true,stdio:'ignore'});
 try{
 await pause(900); if(server.exitCode!==null)throw Error('Fixture port occupied');
 await send('Network.enable'); await send('Network.setCookies',{cookies:[{name:seed.name,value:seed.cookie,url:base+'/',httpOnly:true}]});
 for(const [label,width,height] of [['desktop',1300,850],['mobile',390,844]]){
 await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width===390});
 await send('Page.navigate',{url:seed.url});
 let ready=false; for(let i=0;i<100;i++){if(await value('document.readyState==="complete" && !!document.querySelector(".account-actions")')){ready=true;break}await pause(100)}
 if(!ready || !await value('document.querySelector(".shop-nav .browse-links").textContent.includes("Fixture offers") && document.querySelectorAll(".account-actions a").length>=4 && document.documentElement.scrollWidth<=innerWidth'))throw Error('Account actions or Browse category missing');
 fs.writeFileSync(path.join(dest,'wc032-dashboard-'+label+'.png'),Buffer.from((await send('Page.captureScreenshot',{format:'png'})).data,'base64'));
 }
 await require('./variation-sku-search.cjs')(base, fixture, {send, value, pause});
 console.log('PASS signed-in customer actions at two widths and populated opt-in Browse category');
 }finally{server.kill()}
};
