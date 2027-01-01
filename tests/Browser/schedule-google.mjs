import assert from 'node:assert/strict';

export async function testGoogleCalendar({ page, render, requests, messages }) {
    const calls = [];
    const previous = '2031-02-01T10:00:00Z';
    const latest = '2031-02-02T10:00:00Z';
    let status = { connected: true, email: 'linked@example.test', last_synced_at: previous };
    let fail = '';
    let hold;
    await page.route('**/admin/integrations/google/**', async route => {
        const request = route.request();
        const url = new URL(request.url());
        const action = url.pathname.split('/').pop();
        calls.push({ action, method: request.method(), query: url.search, body: request.postData() });
        if (hold?.action === action) {
            const deferred = hold;
            hold = null;
            deferred.resolve(json => route.fulfill({ json }));
            return;
        }
        if (fail === action) {
            return route.fulfill({ status: action === 'sync' ? 409 : 500, json: { error: 'synthetic-detail' } });
        }
        if (action === 'status') return route.fulfill({ json: status });
        if (action === 'connect') return route.fulfill({ contentType: 'text/html', body: 'OAuth fixture' });
        if (action === 'disconnect') status = { connected: false };
        if (action === 'sync') status.last_synced_at = latest;
        return route.fulfill({ json: { success: true } });
    });

    const modal = page.locator('.modal.show');
    const email = modal.locator('input[type=email]');
    const confirm = modal.locator('.modal-footer .btn-danger, .modal-footer .btn-primary');
    const sync = modal.locator('.btn-outline-primary');
    const warning = modal.locator('[role=alert]');
    const close = () => modal.locator('.close').click();
    const open = text => page.getByRole('button', { name: text, exact: true }).click();
    const en = messages.en;
    const es = messages.es;
    const disconnect = () => page.evaluate(() => window.confirmation.onConfirm());
    const selectContext = async (company, user, locale, address = 'calendar@example.test') => {
        await page.evaluate(([lang, value]) => {
            window.language = lang;
            window.accountEmail = value;
        }, [locale, address]);
        const loaded = page.waitForResponse(response => response.url().endsWith('/admin/integrations/google/status'));
        await render(company, user, [1]);
        await loaded;
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    };

    fail = 'status';
    await selectContext(20, 7, 'en');
    await open(en.google_conectar);
    await warning.waitFor();
    assert.equal(await warning.innerText(), en.google_status_error);
    assert.equal(await modal.locator('.alert-secondary, .alert-success').count(), 0);
    assert.ok(await confirm.isDisabled());
    await close();
    fail = '';

    await selectContext(21, 7, 'en');
    await page.locator('.list-group-item input').check();
    await page.locator('.fc-event').first().waitFor();
    await open(en.google_desconectar);
    await modal.getByText(en.google_conectado).waitFor();
    assert.equal(await email.inputValue(), status.email);
    assert.equal(await email.isDisabled(), false);
    await email.fill('informational@example.test');
    const lastRange = requests.at(-1);
    const count = requests.length;
    fail = 'sync';
    await sync.click();
    await warning.waitFor();
    assert.equal(await warning.innerText(), en.google_sync_incomplete);
    assert.ok((await modal.innerText()).includes(previous));
    assert.equal(requests.length, count);

    fail = '';
    hold = { action: 'sync', ...Promise.withResolvers() };
    const pendingSync = hold.promise;
    await sync.click();
    const finish = await pendingSync;
    assert.ok(await sync.isDisabled());
    assert.ok(await confirm.isDisabled());
    status.last_synced_at = latest;
    const refreshed = page.waitForRequest(request => request.url().includes('/admin/schedule-events?'));
    await finish({ success: true });
    await refreshed;
    await modal.getByText(latest, { exact: false }).waitFor();
    assert.deepEqual(requests.at(-1), lastRange);
    assert.equal(await warning.count(), 0);

    fail = 'disconnect';
    await confirm.click();
    assert.equal(calls.filter(call => call.action === 'disconnect').length, 0);
    await disconnect();
    await warning.waitFor();
    assert.equal(await warning.innerText(), en.google_disconnect_error);
    assert.ok(await confirm.isDisabled());
    assert.ok(await sync.isDisabled());
    await close();
    fail = 'status';
    await open(en.google_desconectar);
    await warning.waitFor();
    assert.equal(await warning.innerText(), en.google_status_error);
    assert.ok((await modal.innerText()).includes(latest));
    assert.ok(await confirm.isDisabled());
    await close();

    fail = '';
    await open(en.google_desconectar);
    await confirm.click();
    const before = calls.filter(call => call.action === 'disconnect').length;
    status = { connected: false };
    await selectContext(22, 7, 'ca');
    await modal.waitFor({ state: 'hidden' });
    await disconnect();
    assert.equal(calls.filter(call => call.action === 'disconnect').length, before);
    await open(es.google_conectar);
    await modal.getByText(es.google_no_conectado).waitFor();
    assert.equal(await email.inputValue(), '');
    assert.ok(!(await modal.innerText()).includes(latest));
    await close();

    hold = { action: 'status', ...Promise.withResolvers() };
    const pendingStatus = hold.promise;
    await open(es.google_conectar);
    const lateStatus = await pendingStatus;
    status = { connected: true, email: 'new@example.test' };
    await selectContext(22, 8, 'es');
    await modal.waitFor({ state: 'hidden' });
    await page.getByRole('button', { name: es.google_desconectar }).waitFor();
    await lateStatus({ connected: false });
    await open(es.google_desconectar);
    await modal.getByText(es.google_conectado).waitFor();
    assert.equal(await email.inputValue(), status.email);
    await confirm.click();
    await disconnect();
    await modal.getByText(es.google_no_conectado).waitFor();
    assert.equal(await sync.count(), 0);
    await close();

    status = { connected: true, email: 'old@example.test', last_synced_at: previous };
    await selectContext(23, 8, 'ca');
    await open(es.google_desconectar);
    await modal.getByText(es.google_conectado).waitFor();
    hold = { action: 'sync', ...Promise.withResolvers() };
    const priorSync = hold.promise;
    await sync.click();
    const completeOldSync = await priorSync;
    status = { connected: false };
    await selectContext(22, 9, 'es', 'synthetic@gmail.com');
    await modal.waitFor({ state: 'hidden' });
    const readCount = calls.length;
    await completeOldSync({ success: true });
    const reopened = page.waitForResponse(response => response.url().endsWith('/admin/integrations/google/status'));
    await open(es.google_conectar);
    await reopened;
    await modal.getByText(es.google_no_conectado).waitFor();
    assert.equal(await email.inputValue(), 'synthetic@gmail.com');
    assert.ok(await email.isDisabled());
    assert.equal(calls.length, readCount + 1, 'Solo la reapertura vuelve a consultar el estado');
    await confirm.click();
    await page.waitForURL('**/admin/integrations/google/connect');
    for (const { action, method, query, body } of calls) {
        assert.equal(method, ['sync', 'disconnect'].includes(action) ? 'POST' : 'GET');
        assert.equal(query, '');
        assert.ok(!body || body === 'null');
    }
}