// Ejecutar en la copia sintética aislada descrita en informe.md.
const { chromium } = require('@playwright/test');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const menu = require('./menu136.json');
const expected = require('./expanded136.json');
const base = 'http://127.0.0.1:18764';
const group = slug => 'menu' + slug[0].toUpperCase() + slug.slice(1);
const groups = menu.map(m => '#' + group(m.slug) + ' a[href]').join(',');
const missing = fs.readFileSync('missing136.tsv','utf8').trim().split(/\r?\n/).map(line => line.split('\t')[1]);
assert.equal(missing.length, 13);
assert.equal(expected.length, 61);
assert.ok(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));

async function check(browser, lang, width, scenario) {
    const page = await browser.newPage({ viewport: {width, height: 900}, serviceWorkers: 'block' });
    const errors = [];
    page.on('pageerror', e => errors.push(e.name));
    try {
        let html = fs.readFileSync('page1205-' + lang + '-panel.html','utf8');
        let data = menu;
        let wanted = expected;
        if (scenario === 'empty') {
            data = [];
            wanted = [];
        } else if (scenario === 'missing') {
            data = menu.map(m => ({...m, functionalities: m.functionalities.filter(f => missing.includes(f.slug+'.index'))}));
            assert.equal(data.flatMap(m => m.functionalities).length, 13);
            wanted = [];
        } else if (scenario === 'removed') {
            html = html.replace(/(const Ziggy=.*?;)/, '$1delete Ziggy.routes["orders.index"];');
            wanted = expected.filter(path => path !== '/admin/orders');
            assert.equal(wanted.length, 60);
        }
        let served = false;
        await page.route('**/*', route => {
            const req = route.request(), url = new URL(req.url()), path = url.pathname;
            if (url.origin === base && req.isNavigationRequest())
                return route.fulfill({ contentType:'text/html; charset=utf-8', body:html });
            if (/^\/(build\/assets|img\/logo|images|fonts)\/[\w.-]+$/.test(path) && fs.existsSync('public'+path))
                return route.fulfill({path:'public'+path});
            if (url.origin === base && ['xhr','fetch'].includes(req.resourceType())) {
                if (path === '/secondary-menu') served = true;
                return route.fulfill({json:path === '/secondary-menu' ? data : []});
            }
            return route.abort();
        });
        await page.goto(base+'/admin');
        await page.waitForTimeout(1400);
        assert.ok(served);
        assert.deepEqual(errors, []);
        assert.ok((await page.locator('#app').innerText()).length > 10);
        const paths = await page.locator(groups).evaluateAll(nodes => nodes.map(n => new URL(n.href).pathname));
        assert.deepEqual(paths, wanted);
        for (const slug of ['calendar','timetables','quizzes','schedule']) {
            assert.equal(await page.locator('#'+group(slug)).count(), 0);
        }
        if (scenario === 'removed') assert.equal(await page.locator('#menuOrders').count(), 0);
        if (scenario === 'full' && width === 1440) {
            const visible = [];
            for (const m of menu) {
                const id = group(m.slug);
                const list = page.locator('#'+id);
                if (!await list.count()) continue;
                if (!await list.isVisible())
                    await page.locator('a[aria-controls="'+id+'"]').click({timeout:3000});
                await list.locator('a').first().waitFor({state:'visible', timeout:3000});
                visible.push(...await list.locator('a[href]:visible').evaluateAll(nodes => nodes.map(n => new URL(n.href).pathname)));
            }
            assert.deepEqual(visible, wanted);
        }
        console.log(lang,width,scenario,paths.length);
    } finally { await page.close(); }
}

(async()=>{
    const browser = await chromium.launch({executablePath:process.env.CHROME});
    try {
        for (const lang of ['es','en']) {
            for (const width of [1440,390]) await check(browser,lang,width,'full');
        }
        for (const scenario of ['missing','empty','removed']) await check(browser,'es',1440,scenario);
    } finally {await browser.close();}
})();
