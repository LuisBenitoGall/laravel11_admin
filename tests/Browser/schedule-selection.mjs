import assert from 'node:assert/strict';
import path from 'node:path';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { build } from 'esbuild';
import { testGoogleCalendar } from './schedule-google.mjs';
import { chromium } from '@playwright/test';

// Montar la página real sin arrancar Laravel ni conectarse a Google.
const origin = 'http://127.0.0.1:18764/';
const bundle = await build({
    stdin: {
        resolveDir: process.cwd(), loader: 'jsx',
        contents: `
            import { createRoot } from 'react-dom/client';
            import Index from './resources/js/Pages/Admin/Schedule/Index.jsx';
            import { Calendar } from '@fullcalendar/core';
            const render = Calendar.prototype.render;
            Calendar.prototype.render = function (...args) {
                window.calendar = this;
                return render.apply(this, args);
            };
            import { router } from '@inertiajs/react';
            window.calls = [];
            window.route = (name, id) => name.startsWith('admin.integrations.google.')
                ? '/' + name.split('.').join('/')
                : [name, id].filter(Boolean).join('/');
            router.reload = options => window.calls.push(['reload', options.only]);
            for (const method of ['put', 'post', 'delete']) {
                router[method] = (url, data, options) => {
                    window.calls.push([method, url]);
                    const callbacks = method === 'delete' ? data : options;
                    if (window.failSave) callbacks.onError?.({name: 'error'});
                    else callbacks.onSuccess?.({});
                };
            }
            const root = createRoot(document.getElementById('root'));
            window.renderCalendar = (company, user, ids) => {
                window.company = { id: company };
                window.user = { id: user, email: window.accountEmail || 'calendar@example.test' };
                const schedules = ids.map(id => ({
                    id, name: 'Agenda ' + id, owner_id: id === 1 ? user : 99,
                    authorizedUsers: [], can: { update: id <= 2, manageAuthorizedUsers: id === 1 }
                }));
                root.render(<Index schedules={schedules} permissions={{'schedules.create': true, 'schedules.destroy': true}} />);
            };
        `,
    },
    bundle: true, write: false, define: { global: 'globalThis' }, loader: { '.css': 'empty' }, jsx: 'automatic', alias: { '@': path.resolve('resources/js') },
    plugins: [{
        name: 'schedule-fixtures',
        setup(builder) {
            builder.onResolve({ filter: /^(@inertiajs\/react|@\/Layouts\/|@\/Hooks\/)/ },
                args => ({ path: args.path, namespace: 'stub' }));
            builder.onLoad({ filter: /.*/, namespace: 'stub' }, ({ path }) => ({
                resolveDir: process.cwd(), loader: "jsx",
                contents: `
                    export default ${path.includes('Layouts/') ? '({children, actions}) => <>{actions.map(a => <button key={a.text} onClick={a.onClick}>{a.text}</button>)}{children}</>' : '() => null'};
                    export { router, useForm } from ${JSON.stringify(fileURLToPath(import.meta.resolve('@inertiajs/react')))};
                    export const Head = () => null;
                    export const usePage = () => ({props:{auth:{user:window.user},locale:window.language || 'es'}});
                    export const useTranslation = () => key => window.messages[window.language || 'es']?.[key] ?? key;
                    export const useCompanySession = () => ({currentCompany:window.company});
                    export const useSweetAlert = () => ({ showConfirm: options => { window.confirmation = options; } });
                `,
            }));
        },
    }],
});

const browser = await chromium.launch({ channel: process.env.CRM_BROWSER || undefined });
try {
    const page = await browser.newPage({ serviceWorkers: 'block', timezoneId: 'Europe/Madrid' });
    page.setDefaultTimeout(5000);
    const errors = [];
    const requests = [];
    const writes = [];
    let holdNext;
    async function holdRequest(action) {
        const { promise, resolve, reject } = Promise.withResolvers();
        holdNext = resolve;
        const timer = setTimeout(() => reject(new Error('No se recibió la consulta esperada')), 5000);
        try {
            await action();
            return await promise;
        } finally {
            clearTimeout(timer);
        }
    }
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin !== new URL(origin).origin) return route.abort();
        if (url.pathname === '/') return route.fulfill({ contentType: 'text/html', body: '<div id="root"></div>' });
        if (url.pathname === '/admin/integrations/google/status') return route.fulfill({ json: { connected: false } });
        if (route.request().method() !== 'GET') {
            writes.push([route.request().method(), url.pathname, route.request().postDataJSON()]);
            return route.fulfill({ json: {} });
        }
        if (url.pathname !== '/admin/schedule-events') return route.abort();
        const params = url.searchParams;
        const ids = params.getAll('schedule_ids[]').map(Number);
        const start = params.get('start');
        const end = params.get('end');
        requests.push({ ids, start, end });
        if (holdNext) {
            const resolve = holdNext;
            holdNext = null;
            resolve(status => route.fulfill({ status, json: [{ title: 'Caducado', start, allDay: true }] }));
            return;
        }
        await route.fulfill({ json: [{ id: 42, schedule_id: ids[0], title: 'Evento ' + ids.join('-'), start, end, allDay: true }] });
    });
    await page.goto(origin);
    const messages = {};
    for (const locale of ['es', 'en']) {
        const catalog = JSON.parse(readFileSync('lang/' + locale + '.json', 'utf8'));
        const googleKeys = Object.keys(catalog).filter(key => key.includes('google') || key === 'email_autocompletado_gmail');
        messages[locale] = Object.fromEntries(['mes', 'semana', 'dia', 'lista', 'hoy', 'anterior', 'siguiente',
            'email', 'cancelar', ...googleKeys]
            .map(key => [key, catalog[key]]));
    }
    await page.evaluate(messages => { window.messages = messages; }, messages);
    await page.addScriptTag({ content: bundle.outputFiles[0].text });
    assert.deepEqual(errors, []);
    const render = (company, user, ids) => page.evaluate(args => window.renderCalendar(...args), [company, user, ids]);
    const boxes = page.locator('.list-group-item input');
    const event = title => page.getByText(title, { exact: true }).first();
    await page.evaluate(() => localStorage.setItem('schedule_selection_10_7', '[1]'));
    await render(10, 7, [1, 2, 3]);
    await event('Evento 1').waitFor();
    assert.equal(await boxes.first().isChecked(), true);
    for (const [i, count] of [3, 1, 0].entries()) {
        assert.equal(await page.locator('.list-group-item').nth(i).locator('button').count(), count);
    }
    await page.getByRole('button', { name: 'Semana', exact: true }).click();
    await page.locator('.fc-timeGridWeek-view').waitFor();
    await page.waitForFunction(() => !document.querySelector('[role=status]'));
    await boxes.nth(1).check();
    await event('Evento 1-2').waitFor();
    const range = requests.at(-1);
    assert.deepEqual(range.ids, [1, 2]);
    assert.equal(new Date(range.start).toISOString(), range.start);
    assert.equal(new Date(range.end).toISOString(), range.end);
    assert.ok([167, 168, 169].includes((Date.parse(range.end) - Date.parse(range.start)) / 3600000));
    await page.locator('.fc-timeGridWeek-view').waitFor();
    await boxes.first().uncheck();
    await event('Evento 2').waitFor();
    assert.equal(requests.at(-1).start, range.start);
    await boxes.nth(1).uncheck();
    await page.getByText('agenda_selec_texto').waitFor();
    await event('Evento 2').waitFor({ state: 'hidden' });
    const saved = key => page.evaluate(key => JSON.parse(localStorage.getItem(key)), key);
    await boxes.first().check();
    await event('Evento 1').waitFor();
    await render(20, 7, [1, 2]);
    await page.getByText('agenda_selec_texto').waitFor();
    assert.deepEqual(await saved('schedule_selection_10_7'), [1]);
    assert.deepEqual(await saved('schedule_selection_20_7'), []);
    await page.evaluate(() => localStorage.setItem('schedule_selection_20_8', '[3,2,2,999]'));
    await render(20, 8, [1, 2, 3]);
    await event('Evento 3-2').waitFor();
    assert.deepEqual(await saved('schedule_selection_20_8'), [3, 2]);
    await render(20, 8, [1, 2]);
    await event('Evento 2').waitFor();
    assert.deepEqual(await saved('schedule_selection_20_8'), [2]);
    await page.evaluate(() => localStorage.setItem('schedule_selection_30_8', '{'));
    await render(30, 8, [1, 2]);
    await page.getByText('agenda_selec_texto').waitFor();
    await render(10, 7, [1, 2, 3]);
    await event('Evento 1').waitFor();

    const previous = await holdRequest(() => boxes.nth(1).check());
    await boxes.first().uncheck();
    await event('Evento 2').waitFor();
    await previous(200);
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    assert.equal(await event('Evento 2').isVisible(), true);
    assert.equal(await event('Caducado').isVisible(), false);
    const oldWeek = await holdRequest(() => page.locator('button[title=Sig]').click());
    const current = await holdRequest(() => page.locator('button[title=Sig]').click());
    await oldWeek(500);
    await page.locator('[role=status]').waitFor();
    await boxes.nth(1).uncheck();
    await page.getByText('agenda_selec_texto').waitFor();
    await current(200);
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    assert.equal(await page.locator('.fc-event, [role=status]').count(), 0);
    await page.locator('.fc-timeGridWeek-view').waitFor();
    const context = await holdRequest(() => boxes.first().check());
    await render(20, 8, [1, 2]);
    await event('Evento 2').waitFor();
    await context(200);
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    assert.equal(await event('Evento 2').isVisible(), true);
    assert.equal(await event('Caducado').isVisible(), false);
    const failed = await holdRequest(() => boxes.first().check());
    await failed(500);
    await page.locator('[role=status]').waitFor({ state: 'hidden' });
    assert.equal(await page.locator('.fc-event').count(), 0);
    await boxes.first().uncheck();
    await event('Evento 2').waitFor();
    const modal = page.locator('.modal.show');
    const save = () => modal.locator('.modal-footer .btn-primary').click();
    const close = () => modal.locator('.close').click();
    const owner = page.locator('.list-group-item').first();
    const calls = () => page.evaluate(() => window.calls);
    await owner.locator('[title=editar]').click();
    assert.equal(await modal.locator('input[name=name]').inputValue(), 'Agenda 1');
    await close();
    assert.deepEqual(await calls(), []);
    await page.getByText('agenda_nueva', { exact: true }).click();
    await modal.locator('input[name=name]').fill('Nueva');
    await save();
    await modal.waitFor({ state: 'hidden' });
    assert.deepEqual(await calls(), [['post', 'schedules.store'], ['reload', ['schedules']]]);
    await owner.locator('[title=usuarios_autorizados]').click();
    await page.evaluate(() => { window.failSave = true; });
    await save();
    assert.equal(await modal.count(), 1);
    await page.evaluate(() => { window.failSave = false; });
    await save();
    assert.equal(await modal.count(), 0, 'El guardado debe cerrar usuarios autorizados');
    assert.deepEqual((await calls()).slice(-2), [['put', 'schedules.authorized-users.update/1'], ['reload', ['schedules']]]);
    const select = (start, end, allDay) => page.evaluate(
        range => window.calendar.select(range), { start, end, allDay }
    );
    const dates = () => modal.locator('.react-datepicker-wrapper input').evaluateAll(nodes => nodes.map(n => n.value));
    const submitEvent = async () => {
        await modal.locator('input[name=title]').fill('Prueba');
        const refreshed = page.waitForRequest(request => request.url().includes('/admin/schedule-events?'));
        await save();
        await refreshed;
        await modal.waitFor({ state: 'hidden' });
        await event('Evento 2').waitFor();
        await page.locator('.fc-timeGridWeek-view').waitFor();
        return writes.at(-1);
    };

    await select('2031-03-29T09:30', '2031-03-29T10:15', false);
    await modal.waitFor();
    assert.deepEqual(await dates(), ['2031-03-29 09:30', '2031-03-29 10:15']);
    const [method, url, timed] = await submitEvent();
    assert.equal(method, 'POST');
    assert.equal(url, '/admin/schedules/2/events');
    assert.equal(timed.starts_at, '2031-03-29T08:30:00.000Z');
    assert.equal(timed.ends_at, '2031-03-29T09:15:00.000Z');
    assert.equal(timed.all_day, false);

    for (const [first, last, exclusive] of [
        ['2031-03-29', '2031-03-31', '2031-04-01'],
        ['2031-10-26', '2031-10-26', '2031-10-27'],
    ]) {
        await select(first, exclusive, true);
        await modal.waitFor();
        assert.deepEqual(await dates(), [first, last]);
        const [, , payload] = await submitEvent();
        assert.equal(payload.all_day, true);
        assert.equal(payload.starts_at, first);
        assert.equal(payload.ends_at, exclusive);
    }

    await event('Evento 2').click();
    await modal.waitFor();
    const [editMethod, editUrl, edited] = await submitEvent();
    assert.equal(editMethod, 'PUT');
    assert.equal(editUrl, '/admin/schedule-events/42');
    const localDate = value => new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Europe/Madrid',
    }).format(new Date(value));
    assert.equal(edited.starts_at, localDate(requests.at(-1).start));
    assert.equal(edited.ends_at, localDate(requests.at(-1).end));

    await select('2031-03-29T09:30', '2031-03-29T09:35', false);
    await save();
    await modal.getByText('evento_duracion_minima_15').waitFor();
    assert.equal(writes.length, 4);
    await close();
    await select('2000-01-01', '2000-01-02', true);
    assert.equal(await page.evaluate(() => window.confirmation.text), 'evento_prohibido_fecha_pasada');

    for (const open of [
        () => owner.locator('[title=editar]').click(),
        () => owner.locator('[title=usuarios_autorizados]').click(),
        () => select('2031-03-10', '2031-03-13', true),
    ]) {
        await open();
        await modal.waitFor();
        await render(30, 8, [1]);
        await modal.waitFor({ state: 'hidden' });
        await render(10, 7, [1, 2, 3]);
        await modal.waitFor({ state: 'hidden' });
    }
    await owner.locator('[title=editar]').click();
    await modal.locator('input[name=name]').fill('Borrador');
    await render(10, 8, [1, 2, 3]);
    await modal.waitFor({ state: 'hidden' });
    await owner.locator('[title=editar]').click();
    assert.equal(await modal.locator('input[name=name]').inputValue(), 'Agenda 1');
    await save();
    await modal.waitFor({ state: 'hidden' });
    assert.deepEqual((await calls()).slice(-2), [['put', 'schedules.update/1'], ['reload', ['schedules']]]);
    await select('2031-03-10', '2031-03-13', true);
    await modal.waitFor();
    assert.deepEqual(await dates(), ['2031-03-10', '2031-03-12']);
    assert.equal(await modal.locator('.modal-footer .btn-primary').isDisabled(), true);
    await close();
    await render(10, 8, []);
    await page.getByText('agendas_0').waitFor();
    await select('2031-03-10', '2031-03-13', true);
    assert.equal(await page.evaluate(() => window.confirmation.text), 'debes_crear_agenda_antes_eventos');
    await render(10, 7, [1, 2, 3]);
    await owner.locator('button').last().click();
    assert.equal((await calls()).some(([method]) => method === 'delete'), false);
    await page.evaluate(() => window.confirmation.onConfirm());
    assert.deepEqual((await calls()).slice(-2), [['delete', 'schedules.destroy/1'], ['reload', ['schedules']]]);
    const toolbar = page.locator('.col-md-9 .card-header');
    const viewButtons = toolbar.locator('.btn-group button');
    const controls = toolbar.locator('.d-flex.gap-1 button');
    const heading = toolbar.locator('.fw-semibold');
    const modes = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek'];
    async function checkView(index) {
        const mode = modes[index];
        await page.locator('.fc-' + mode + '-view').waitFor();
        await page.locator('[role=status]').waitFor({ state: 'hidden' });
        assert.match(await viewButtons.nth(index).getAttribute('class'), /\bbtn-primary\b/);
        const view = await page.evaluate(() => {
            const { type, activeStart, activeEnd } = window.calendar.view;
            return { type, start: activeStart.toISOString(), end: activeEnd.toISOString() };
        });
        assert.equal(view.type, mode);
        assert.deepEqual(requests.at(-1), { ids: [1], start: view.start, end: view.end });
        return view;
    }
    const goTo = async date => {
        await page.evaluate(date => window.calendar.gotoDate(date), date);
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    };

    for (const [locale, month, first] of [
        ['es', 'Febrero de 2024', '26/2'],
        ['ca', 'Febrer del 2024', '26/02'],
        ['en', 'February 2024', '26/02'],
    ]) {
        await page.evaluate(locale => { window.language = locale; }, locale);
        await render(10, 7, [1, 2, 3]);
        const expected = {
            es: ['Mes', 'Semana', 'Día', 'Lista', 'Anterior', 'Hoy', 'Sig'],
            ca: ['Mes', 'Setmana', 'Dia', 'Agenda', 'Anterior', 'Avui', 'Següent'],
            en: ['Month', 'Week', 'Day', 'List', 'Previous List', 'Today', 'Next List'],
        }[locale];
        await toolbar.getByRole('button', { name: expected[1], exact: true }).waitFor();
        assert.deepEqual(await viewButtons.allInnerTexts(), expected.slice(0, 4));
        for (const [index, title] of [month, first + ' - 03/03/2024', '29/02/2024', first + ' - 03/03/2024'].entries()) {
            await viewButtons.nth(index).click();
            await goTo('2024-02-29');
            const initial = await checkView(index);
            assert.equal(await heading.innerText(), title, locale + ' ' + modes[index]);
            await controls.last().click();
            const next = await checkView(index);
            assert.ok(next.start > initial.start);
            await controls.first().click();
            assert.deepEqual(await checkView(index), initial);
            await controls.nth(1).click();
            const today = await checkView(index);
            assert.ok(Date.parse(today.start) <= Date.now() && Date.parse(today.end) > Date.now());
        }
        assert.deepEqual(await controls.evaluateAll(nodes => nodes.map(n => n.title || n.innerText)), expected.slice(4));
        await goTo('2030-12-31');
        const crossing = await checkView(3);
        assert.equal(localDate(crossing.end), '2031-01-06');
        assert.equal(await heading.innerText(), '30/12 - 05/01/2031');
        await goTo('2031-03-30');
        const spring = await checkView(3);
        assert.equal(Date.parse(spring.end) - Date.parse(spring.start), 167 * 3600000);
        assert.ok((await heading.innerText()).endsWith('30/03/2031'));
        await goTo('2031-10-26');
        const autumn = await checkView(3);
        assert.equal(Date.parse(autumn.end) - Date.parse(autumn.start), 169 * 3600000);
        assert.ok((await heading.innerText()).endsWith('26/10/2031'));
    }
    await boxes.first().uncheck();
    await page.getByText('agenda_selec_texto').waitFor();
    const beforeEmptyNavigation = requests.length;
    await controls.last().click();
    await toolbar.getByText('27/10 - 02/11/2031', { exact: true }).waitFor();
    assert.equal(requests.length, beforeEmptyNavigation);
    await testGoogleCalendar({ page, render, requests, messages });
    assert.deepEqual(errors, []);
    console.log('OK: roles, selección, intervalo ISO, semana, vaciado, modales, navegación, fechas y Google simulado (es, ca, en)');
} finally {
    await browser.close();
}