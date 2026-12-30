// Desde la raíz de cada copia sintética de 9.4. No iniciar Laravel.
const { chromium } = require('@playwright/test');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:18764';
const manifest = require('./public/build/manifest.json');
const old = fs.existsSync('manifest951.json') ? require('./manifest951.json') : manifest;

async function capture(browser, width, lang, name, url, round) {
    const page = await browser.newPage({
        viewport: { width, height: width===390?844:900 }, deviceScaleFactor: 1,
        isMobile: width===390, hasTouch: width===390, locale: 'es-ES', serviceWorkers: 'block',
    });
    try {
        const errors = []; let consoleErrors=0; page.on('console',m=>{if(m.type()==='error')consoleErrors++});
        page.on('pageerror', e => errors.push(e.name));
        await page.clock.setFixedTime(new Date('2026-12-15T12:00:00Z'));
        let html = fs.readFileSync('page1205-' + lang + '-' + name + '.html', 'utf8');
        await page.route('**/*', route => {
            const req = route.request(), u = new URL(req.url()), path = u.pathname;
            if (u.origin === base && req.isNavigationRequest())
                return route.fulfill({ contentType: 'text/html; charset=utf-8', body: html });
            if (/^\/(build\/assets|img\/logo|images|fonts)\/[\w.-]+$/.test(path) && fs.existsSync('public' + path))
                return route.fulfill({ path: 'public' + path });
            if (u.origin === base && ['xhr','fetch'].includes(req.resourceType()))
                return route.fulfill({ json: path.endsWith('/google/status') ? { connected: false } : [] });
            if (['script','stylesheet'].includes(req.resourceType()) && path.startsWith('/build/'))
                errors.push('missing-asset');
            return route.abort();
        });
        await page.goto(base + url);
        await page.waitForFunction(() => document.querySelector('#app')?.innerText.length > 10, null, {timeout: 25000});
        await page.evaluate(async () => {
            await document.fonts.ready;
            await Promise.allSettled(document.getAnimations().filter(a =>
                Number.isFinite(a.effect.getComputedTiming().endTime)).map(a => a.finished));
        });
        await page.waitForTimeout(500);
        const info = await page.evaluate(() => [
            document.documentElement.lang, document.documentElement.clientWidth, document.documentElement.scrollWidth,
            document.querySelector('#app').innerText.length,
            [...document.querySelectorAll('button,a')].filter(el => {
                const b = el.getBoundingClientRect();
                return b.width && b.left < innerWidth && b.right > innerWidth + 1 && b.top < innerHeight && b.bottom > 0;
            }).length
        ]);
        assert.equal(info[0], lang);

        await page.screenshot({path: 'v125-' + width + '-' + lang + '-' + name + '-' + round + '.png', animations:'disabled'});
        return [lang,name,width,round,...info,consoleErrors,errors.join(',') || '-'].join('\t');
    } finally { await page.close(); }
}

async function run() {
    assert.ok(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));
    const browser = await chromium.launch({executablePath: process.env.CHROME});
    try {
        console.log(browser.version());
        const results = [];
        const rows=fs.readdirSync('.').filter(n=>/^page1205-(es|en)-.*\.html$/.test(n)).map(f=>{
 const [,lang,name]=f.match(/^page1205-(es|en)-(.*)\.html$/);
 const data=fs.readFileSync(f,'utf8').match(/data-page="([^"]+)"/)[1];
 const url=JSON.parse(data.replaceAll('&quot;','"').replaceAll('&amp;','&')).url;
 assert.ok(url.startsWith('/')&&!url.startsWith('//'));
 return [lang,name,url];
});
        assert.equal(rows.length,46);
        for (const width of [1440,390]) for (const round of [1]) {
            console.log('round',width,round); for (let i=0; i<rows.length; i+=2) {
                results.push(...await Promise.all(rows.slice(i,i+2).map(([l,n,u]) => capture(browser,width,l,n,u,round).catch(e=>{console.log('FAIL',width,l,n,round,e.name);return 'FAIL'}))));
            }
        }
        fs.writeFileSync('visual1205.tsv',results.join('\n') + '\n');
        console.log('OK',results.length);
    } finally { await browser.close(); }
}
run().catch(e => { console.error(e.name, e.stack.split('\n').find(x => x.includes('mobile.cjs'))); process.exitCode = 1; });

