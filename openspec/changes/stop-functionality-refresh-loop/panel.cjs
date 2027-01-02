module.exports = async function checkPanel({ page, url, assert, afterCreate }) {
    page.setDefaultTimeout(30000);
    const moduleId = new URL(url, 'http://127.0.0.1:18764').pathname.split('/')[3];
    const reads = [], writes = [], alerts = [], downloads = [];
    const isList = request => new URL(request.url()).pathname === '/admin/functionalities/filtered-data';
    page.on('request', request => {
        if (isList(request)) reads.push(new URL(request.url()).searchParams.get('module_id'));
        if (['POST', 'DELETE'].includes(request.method())) writes.push(request.method());
    });
    page.removeAllListeners('dialog');
    page.on('dialog', async dialog => { alerts.push(dialog.message()); await dialog.dismiss(); });
    page.on('download', file => downloads.push(file));
    async function stable(count) {
        await page.waitForLoadState('networkidle');
        await page.waitForTimeout(1500);
        console.log('READS', reads.length, 'expected', count);
        assert.deepEqual(reads, Array(count).fill(moduleId));
    }
    const nextRead = () => page.waitForResponse(r => isList(r.request()) && r.status() === 200, { timeout: 45000 });
    await Promise.all([nextRead(), page.goto(url, {waitUntil:'domcontentloaded'})]);
    await stable(1);
    for (const [i,format] of ['Excel','PDF'].entries()) {
        await Promise.all([nextRead(), page.getByRole('button',{name:format,exact:true}).first().click()]);
        await stable(i+2);
    }
    assert.deepEqual(alerts,['Sin resultados','Sin resultados']);
    assert.equal(downloads.length,0);
    await page.getByText('Nueva funcionalidad',{exact:true}).first().click();
    const modal = page.locator('.modal.show');
    await modal.locator('input[name=name]').fill('pruebak');
    await modal.locator('input[name=label]').fill('Prueba local');
    await Promise.all([nextRead(),modal.locator('button').filter({hasText:'Guardar'}).click()]);
    const row = page.locator('tbody tr').filter({hasText:'pruebak'});
    await row.first().waitFor();
    await stable(4);
    assert.deepEqual(writes,['POST']);
    if (afterCreate) await afterCreate({page,row,stable,writes,assert,nextRead});
};
