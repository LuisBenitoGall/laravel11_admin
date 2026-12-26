// Ejecutar desde la raíz de la copia aislada con la captura sintética de la fase 9.4.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const { chromium } = require('@playwright/test');

async function verify() {
    assert.equal(process.env.APP_ENV, 'testing');
    assert.ok(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));
    const browser = await chromium.launch({ executablePath: process.env.CHROME });
    const listen = http.Server.prototype.listen;
    let server;
    try {
        const page = await browser.newPage({ javaScriptEnabled: false, serviceWorkers: 'block' });
        await page.route('**/*', request => request.abort());
        await page.setContent(fs.readFileSync('page94-es-panel.html', 'utf8'));
        const payload = JSON.parse(await page.locator('#app').getAttribute('data-page'));
        assert.equal(payload.component, 'Admin/Dashboard/Index');
        const ready = new Promise((resolve, reject) => {
            http.Server.prototype.listen = function () {
                server = this;
                this.once('error', reject);
                return listen.call(this, 0, '127.0.0.1', resolve);
            };
            import('./bootstrap/ssr/ssr.js').catch(reject);
        });
        await ready;
        const response = await fetch('http://127.0.0.1:' + server.address().port + '/render', {
            method: 'POST',
            body: JSON.stringify(payload),
            signal: AbortSignal.timeout(10000),
        });
        assert.equal(response.status, 200);
        const result = await response.json();
        assert.ok(result?.body?.includes('navbar-menu'), 'Falta el menú del panel en el HTML SSR');
        console.log('OK SSR panel');
    } finally {
        http.Server.prototype.listen = listen;
        server?.close();
        await browser.close();
    }
}

verify().catch(error => {
    console.error('Fallo SSR del panel', error.name);
    process.exitCode = 1;
});
