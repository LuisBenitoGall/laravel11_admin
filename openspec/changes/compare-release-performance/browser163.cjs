// Desde la copia 1d4db70e, junto a la copia histórica base1363.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const origin = 'http://127.0.0.1:18764';
const dirs = { A: path.resolve('../base1363'), B: process.cwd() };
assert.equal(process.env.PLAYWRIGHT_BASE_URL, origin);
for (const dir of Object.values(dirs)) {
    assert.ok(!fs.existsSync(path.join(dir,'.env')) && !fs.existsSync(path.join(dir,'bootstrap/cache/config.php')));
}
const pages = [
    ['es','login','/login'], ['es','panel','/admin'],
    ['es','agenda','/admin/schedules'], ['es','campaigns','/admin/marketing-campaigns'],
    ['es','products','/admin/products'], ['en','agenda','/admin/schedules'],
];

async function sample(browser, id, [lang,name,url]) {
    const dir = dirs[id];
    const page = await browser.newPage({viewport:{width:1440,height:900},serviceWorkers:'block'});
    try {
        const html = fs.readFileSync(path.join(dir,'sample163-'+lang+'-'+name+'.html'),'utf8');
        let bytes = 0, requests = 0;
        const errors = [];
        page.on('pageerror', e => errors.push(e.name));

        await page.route('**/*', route => {
            const req = route.request(), u = new URL(req.url());
            if (u.origin !== origin) return route.abort();
            if (req.isNavigationRequest()) return route.fulfill({ contentType:'text/html; charset=utf-8', body:html });
            if (/^\/(build\/assets|img\/logo|images|fonts)\/[\w.-]+$/.test(u.pathname)) {
                const file = path.join(dir,'public'+u.pathname);
                if (fs.existsSync(file)) {
                    if (u.pathname.startsWith('/build/')) {
                        bytes += fs.statSync(file).size;
                        requests++;
                    }
                    return route.fulfill({path:file});
                }
            }
            if (['xhr','fetch'].includes(req.resourceType()))
                return route.fulfill({json:u.pathname.endsWith('/google/status') ? {connected:false} : []});
            if (u.pathname.startsWith('/build/')) errors.push('asset');
            return route.abort();
        });
        await page.goto(origin+url);
        const timing = await page.evaluate(async () => {
            while (!document.querySelector('#app')?.innerText.trim()) {
                if (performance.now()>12000) throw Error('mount');
                await new Promise(requestAnimationFrame);
            }
            await document.fonts.ready;
            await new Promise(requestAnimationFrame);
            await new Promise(requestAnimationFrame);
            return [window.performance.getEntriesByType('navigation')[0].loadEventEnd,performance.now()].map(Math.round);
        });
        assert.deepEqual(errors,[]);
        assert.ok(bytes && requests && timing[0]>0);
        return [lang,name,...timing,bytes,requests];
    } catch (e) {console.error(id,lang,name,e.message.slice(0,100));throw e;} finally { await page.close(); }
}

(async()=>{
    const browser = await chromium.launch({executablePath:process.env.CHROME});
    try {
        const lines = ['ronda\tversion\tidioma\tpantalla\tload_ms\tcontenido_ms\tbytes_build\tpeticiones_build'];
        for (const [i,id] of [...'ABBAABBAAB'].entries()) {
            for (const entry of pages) {
                const row = await sample(browser,id,entry);
                if (i>=2) lines.push([i-1,id,...row].join('\t'));
            }
            console.log('round', i, id);
        }
        fs.writeFileSync('browser163.tsv', lines.join('\n')+'\n');
    } finally { await browser.close(); }
})().catch(err => {console.error(err.name, err.stack.split('\n').find(x=>x.includes('browser163.cjs:')));process.exitCode=1;});
