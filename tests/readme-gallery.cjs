const fs = require('node:fs');
const path = require('node:path');
const {spawn, execFileSync} = require('node:child_process');

module.exports = async function captureGallery({send,value,pause}) {
    const root = path.resolve(__dirname,'..'), site = process.env.SBD_LAB_SITE;
    if (!site || path.dirname(path.dirname(site)) !== path.join(root,'.local') ||
        fs.readFileSync(path.join(site,'../fixture-marker'),'utf8').trim() !== 'stockifybd-wc002-offline-v1') {
        throw Error('Marked local fixture required');
    }
    const php = path.join(root,'.local/wc-lab/php/php.exe'), base = 'http://127.0.0.1:8896';
    const seed = JSON.parse(execFileSync(php,[path.join(root,'.local/wp-cli.phar'),'--path='+site,'eval-file',
        path.join(root,'tests/readme-gallery-fixture.php')],{encoding:'utf8',windowsHide:true,stdio:['ignore','pipe','inherit']}));
    const dir = path.join(root,'docs','screens');
    fs.mkdirSync(dir,{recursive:true});
    const server = spawn(php,['-S','127.0.0.1:8896','-t',site],{windowsHide:true,stdio:'ignore'});
    try {
        await pause(650);
        if (server.exitCode !== null) throw Error('Fixture port occupied');
        await send('Network.enable');
        await send('Emulation.setDeviceMetricsOverride',{width:1200,height:860,deviceScaleFactor:1,mobile:false});
        let role;
        for (const page of seed.pages) {
            if (new URL(page.url).origin !== base) throw Error('Unexpected origin for '+page.name);
            if (role !== page.role) {
                role = page.role;
                await send('Network.clearBrowserCookies');
                if (role !== 'guest') await send('Network.setCookies',{cookies:seed[role].map(c=>({...c,url:base+'/',httpOnly:true}))});
            }
            await send('Page.navigate',{url:page.url});
            const match = 'document.readyState==="complete" && [...document.querySelectorAll('+JSON.stringify(page.selector)+')].some(el=>el.textContent.includes('+JSON.stringify(page.label)+'))';
            let ready=false;
            for (let i=0;i<120;i++) {
                if (await value(match).catch(()=>false)) {ready=true; break;}
                await pause(200);
            }
            if (!ready) throw Error('Unexpected page content for '+page.name);
            await value('document.fonts.ready.then(()=>true)');
            const {data} = await send('Page.captureScreenshot',{format:'webp',quality:82});
            fs.writeFileSync(path.join(dir,page.name+'.webp'),Buffer.from(data,'base64'));
            console.log('Captured '+page.name);
        }
    } finally { server.kill(); }
};
