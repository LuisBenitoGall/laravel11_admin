// Desde una copia de pruebas aislada, con la compilación previa en before173/.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('@playwright/test');

function readTheme(dir) {
    const manifest = JSON.parse(fs.readFileSync(dir+'/manifest.json','utf8'));
    return fs.readFileSync(dir+'/'+manifest['resources/sass/themes.scss'].file,'utf8');
}

const files = ['modal-bg.png','flags/us.svg', ...[1,2,3,4].map(n=>'sidebar/img-'+n+'.jpg')];
const original = readTheme('before173');
const updated = readTheme('public/build');
for (const file of files) {
    assert(original.includes(file), file);
    assert(!updated.includes(file), file);
}
for (const file of fs.readdirSync('public/build/assets').filter(f=>f.endsWith('.css'))) {
    const css = fs.readFileSync('public/build/assets/'+file,'utf8');
    for (const missing of files) assert(!css.includes(missing), file);
}

async function sample(browser, css, mode) {
    const page = await browser.newPage({serviceWorkers:'block'});
    try {
        const requests=[];
        await page.route('**/*', route=>{
            requests.push(new URL(route.request().url()).pathname);
            return route.abort();
        });
        await page.setContent('<!doctype html><html data-bs-theme="'+mode+'"><head><base href="http://127.0.0.1:18764/build/assets/"></head><body>'+
            '<div class="bg-pattern">Modal</div><div data-option-flag-img-name><input class="flag-input"></div>'+
            [1,2,3,4].map(n=>'<div data-sidebar-image="img-'+n+'"><div class="sidebar-background"></div></div>').join('')+
            '</body></html>');
        // Las fuentes externas están bloqueadas en ambas muestras.
        await page.addStyleTag({content:css.replace(/@import"https:\/\/fonts\.googleapis\.com\/[^"]*";/g,'')});
        const data = await page.evaluate(async () => {
            await document.fonts.ready;
            return [...document.querySelectorAll('.bg-pattern,.flag-input,.sidebar-background')].map(el=>{
                const style=getComputedStyle(el);
                return {image:style.backgroundImage, color:style.backgroundColor, width:style.width,
                    height:style.height, padding:style.padding, opacity:style.opacity, position:style.position};
            });
        });
        return {data, requests};
    } finally { await page.close(); }
}

(async()=>{
    assert(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));
    const browser=await chromium.launch({executablePath:process.env.CHROME,headless:true});
    try {
        for(const mode of ['light','dark']){
            const before=await sample(browser,original,mode);
            const after=await sample(browser,updated,mode);
            assert.equal(before.data.length,6);
            before.data.forEach((s,i)=>assert(s.image.includes(files[i]),files[i]));
            assert.deepEqual(after.data,before.data.map(s=>({...s,image:'none'})));
            assert(!after.requests.some(url=>files.some(file=>url.endsWith(file))));
            console.log('OK',mode,after.data[0].color,after.data[1].padding);
        }
    } finally { await browser.close(); }
})().catch(e=>{console.error(e.message.slice(0,200));process.exitCode=1;});
