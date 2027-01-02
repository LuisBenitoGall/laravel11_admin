module.exports = async function checkDelete({ page, row, stable, writes, assert, nextRead }) {
    const button = row.locator('button:has(.la-trash)');
    const requests = [];
    page.on('request', request => {
        if (request.method() === 'DELETE') requests.push(new URL(request.url()).pathname);
    });
    const path = new URL(await row.locator('a:has(.la-edit)').getAttribute('href'), page.url()).pathname;
    // La autorización real se verifica además por HTTP en AccessAdministrationTest.
    const preview = await page.context().newPage();
    try {
        let overridden = false;
        await preview.route(page.url(), async route => {
            const response = await route.fetch();
            const html = await response.text();
            const body = html.replaceAll('&quot;functionalities.destroy&quot;:true',
                '&quot;functionalities.destroy&quot;:false');
            overridden = body !== html;
            await route.fulfill({ response, body });
        });
        await preview.goto(page.url(), {waitUntil:'domcontentloaded'});
        const restricted = preview.locator('tbody tr').filter({hasText:'pruebak'});
        await restricted.locator('.la-edit').waitFor();
        await preview.waitForLoadState('networkidle');
        assert.ok(overridden);
        assert.equal(await restricted.locator('.la-trash').count(), 0);
        console.log('HIDDEN');
    } finally {
        await preview.close();
    }

    await button.click();
    await page.locator('.swal2-cancel').click();
    await stable(4);
    assert.deepEqual(writes, ['POST']);
    await button.click();
    await Promise.all([
        nextRead(),
        page.waitForResponse(r => r.request().method() === 'DELETE' && [302,303].includes(r.status())),
        page.locator('.swal2-confirm').click(),
    ]);
    await row.waitFor({state:'detached'});
    await stable(5);
    assert.deepEqual(writes, ['POST','DELETE']);
    assert.deepEqual(requests, [path.replace(/\/edit$/, '')]);
};
