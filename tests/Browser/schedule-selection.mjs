import assert from 'node:assert/strict';
import path from 'node:path';
import { build } from 'esbuild';
import { chromium } from '@playwright/test';

// Montar la página real sin arrancar Laravel ni conectarse a Google.
const origin = 'http://127.0.0.1:18764/';
const bundle = await build({
    stdin: {
        resolveDir: process.cwd(), loader: 'jsx',
        contents: `
            import { createRoot } from 'react-dom/client';
            import Index from './resources/js/Pages/Admin/Schedule/Index.jsx';
            const root = createRoot(document.getElementById('root'));
            window.renderCalendar = (company, user, ids) => {
                window.company = { id: company };
                window.user = { id: user, email: 'calendar@example.test' };
                const schedules = ids.map(id => ({
                    id, name: 'Agenda ' + id, owner_id: id === 1 ? user : 99,
                    can: { update: id <= 2, manageAuthorizedUsers: id === 1 }
                }));
                root.render(<Index schedules={schedules} permissions={{'schedules.destroy': true}} />);
            };
        `,
    },
    bundle: true, write: false, jsx: 'automatic', alias: { '@': path.resolve('resources/js') },
    plugins: [{
        name: 'schedule-fixtures',
        setup(builder) {
            builder.onResolve({ filter: /^(@inertiajs\/react|@\/Layouts\/|@\/Hooks\/|@\/Components\/(PrimaryButton|modals\/)|\.\/Partials\/)/ },
                args => ({ path: args.path, namespace: 'stub' }));
            builder.onLoad({ filter: /.*/, namespace: 'stub' }, ({ path }) => ({
                contents: `
                    export default ${path.includes('Layouts/') ? '({children}) => children' : '() => null'};
                    export const Head = () => null, router = {};
                    export const usePage = () => ({props:{auth:{user:window.user},locale:'es'}});
                    export const useTranslation = () => key => key;
                    export const useCompanySession = () => ({currentCompany:window.company});
                    export const useSweetAlert = () => ({});
                `,
            }));
        },
    }],
});

const browser = await chromium.launch({ channel: process.env.CRM_BROWSER || undefined });
try {
    const page = await browser.newPage({ serviceWorkers: 'block' });
    page.setDefaultTimeout(5000);
    const errors = [];
    const requests = [];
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
        await route.fulfill({ json: [{ title: 'Evento ' + ids.join('-'), start, allDay: true }] });
    });
    await page.goto(origin);
    await page.addScriptTag({ content: bundle.outputFiles[0].text });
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
    await page.getByRole('button', { name: 'semana', exact: true }).click();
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
    const oldWeek = await holdRequest(() => page.locator('button[title=siguiente]').click());
    const current = await holdRequest(() => page.locator('button[title=siguiente]').click());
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
    assert.deepEqual(errors, []);
    console.log('OK: roles, selección, intervalo ISO, semana y vaciado');
} finally {
    await browser.close();
}