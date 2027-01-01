import assert from 'node:assert/strict';
import path from 'node:path';
import { readFileSync } from 'node:fs';
import { build } from 'esbuild';
import { chromium } from '@playwright/test';

const origin = 'http://127.0.0.1:18764/';
const { data_error } = JSON.parse(readFileSync('lang/es.json', 'utf8'));
export async function testNotesList(model) {
    const entity = model.toLowerCase();
    const urlPattern = new RegExp('^/admin/' + entity + '-notes/[0-9]+/show$');
    const bundle = await build({
        stdin: {
            resolveDir: process.cwd(), loader: 'jsx',
            contents: `
                import { createRoot } from 'react-dom/client';
                import ${model}Notes from './resources/js/Pages/Admin/${model}/Partials/${model}Notes.jsx';
                const root = createRoot(document.getElementById('root'));
                window.route = (name, id) => {
                    if (name !== '${entity}-notes.show') throw new Error(name);
                    return '/admin/${entity}-notes/' + id + '/show';
                };
                window.renderNotes = (company, subject, user, refreshKey) => {
                    window.props = { translations: { data_error: ${JSON.stringify(data_error)} }, auth: { user: { id: user } }, sessionData: { currentCompany: company } };
                    root.render(<${model}Notes ${entity}Id={subject} refreshKey={refreshKey} />);
                };
            `,
        },
        bundle: true, write: false, define: { global: 'globalThis' }, jsx: 'automatic', loader: { '.css': 'empty' },
        alias: { '@': path.resolve('resources/js') },
        plugins: [{
            name: 'notes-fixtures',
            setup(builder) {
                builder.onResolve({ filter: /^(@inertiajs\/react|@\/Hooks\/useSweetAlert)$/ },
                    args => ({ path: args.path, namespace: 'stub' }));
                builder.onLoad({ filter: /.*/, namespace: 'stub' }, () => ({
                    contents: `
                        export const usePage = () => ({props: window.props});
                        export const useSweetAlert = () => ({showConfirm() {}});
                    `,
                }));
            },
        }],
    });

    const note = (id, day, pinned = false) => ({
        id, title: 'Nota ' + id, created_at: '2026-03-' + String(day).padStart(2, '0') + ' 10:00:00',
        is_pinned: pinned, relevance: 2, tags: [], owner: { name: 'Prueba' },
    });
    const result = (data, current = 1, last = 1) => ({ data, meta: { current_page: current, last_page: last } });
    const browser = await chromium.launch({ channel: process.env.CRM_BROWSER || undefined });
    try {
        const page = await browser.newPage({ serviceWorkers: 'block' });
        page.setDefaultTimeout(5000);
        const errors = [];
        const calls = [];
        page.on('pageerror', error => errors.push(error.message));
        let respond = ({ number, term }) => {
            if (term) return result(term === 'clave' ? [note(5, 1)] : []);
            return number === 1
                ? result([note(2, 2), note(3, 3), note(1, 1, true)], 1, 2)
                : result([note(4, 4)], 2, 2);
        };
        await page.route('**/*', async route => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.href === origin) return route.fulfill({
                contentType: 'text/html',
                body: '<style>.card {min-height:180px}.py-2 {min-height:24px}</style><div id="root"></div>',
            });
            if (url.origin !== new URL(origin).origin || request.method() !== 'GET'
                || !urlPattern.test(url.pathname)) {
                errors.push('Solicitud inesperada');
                return route.abort();
            }
            const query = {
                subject: Number(url.pathname.split('/')[3]),
                number: Number(url.searchParams.get('page')),
                term: url.searchParams.get('q'),
            };
            calls.push(query);
            const json = await respond(query);
            await route.fulfill({ status: json ? 200 : 500, json: json || { error: 'synthetic-detail' } });
        });
        await page.goto(origin);
        await page.addScriptTag({ content: bundle.outputFiles[0].text });
        assert.deepEqual(errors, []);
        const render = (company = 1, subject = 10, user = 7, refresh = 0) =>
            page.evaluate(args => window.renderNotes(...args), [company, subject, user, refresh]);
        const search = page.locator('.input-group input');
        const list = page.locator(`.${entity}-notes-scroll`);
        const titles = list.locator('.card-header strong');
        const scroll = bottom => list.evaluate((node, end) => { node.scrollTop = end ? node.scrollHeight : 0; }, bottom);
        const expectNotes = async (...ids) => {
            await titles.nth(ids.length - 1).waitFor();
            assert.deepEqual(await titles.allTextContents(), ids.map(id => 'Nota ' + id));
        };

        await render();
        await expectNotes(1, 3, 2);
        assert.deepEqual(calls, [{ subject: 10, number: 1, term: null }]);
        await scroll(true);
        await expectNotes(1, 4, 3, 2);
        assert.equal(calls[1].number, 2);
        await search.fill('cla');
        await search.fill(' clave ');
        await list.getByText('Nota 5', { exact: true }).waitFor();
        assert.equal(calls.length, 3);
        assert.deepEqual(calls.at(-1), { subject: 10, number: 1, term: 'clave' });
        await search.fill('ausente');
        await list.locator('p.text-warning').waitFor();
        assert.equal(await titles.count(), 0);
        await page.getByText('limpiar', { exact: true }).click();
        await expectNotes(1, 3, 2);
        const show = id => list.getByText('Nota ' + id, { exact: true }).waitFor();
        const nextFrame = () => page.evaluate(() => new Promise(resolve =>
            requestAnimationFrame(() => requestAnimationFrame(resolve))));
        const delayed = () => {
            const { promise, resolve } = Promise.withResolvers();
            respond = () => promise;
            return id => resolve(result([note(id, 1)]));
        };
        const startRequest = async action => {
            const started = page.waitForRequest(request => request.url().includes(`/${entity}-notes/`));
            await action();
            await started;
            await nextFrame();
        };

        const finishSearch = delayed();
        await startRequest(() => search.fill('lenta'));
        respond = () => result([note(8, 2)]);
        await search.fill('vigente');
        await show(8);
        finishSearch(7);
        await nextFrame();
        await expectNotes(8);

        const finishRefresh = delayed();
        await startRequest(() => render(1, 10, 7, 1));
        respond = () => result([note(9, 3)]);
        await render(1, 10, 7, 2);
        await show(9);
        assert.deepEqual(calls.at(-1), { subject: 10, number: 1, term: 'vigente' });
        finishRefresh(6);
        await nextFrame();
        await expectNotes(9);

        const finishOld = delayed();
        await startRequest(() => render(1, 11, 7));
        assert.deepEqual(calls.at(-1), { subject: 11, number: 1, term: null });
        assert.equal(await search.inputValue(), '');
        assert.equal(await titles.count(), 0);
        respond = () => result([note(11, 1)]);
        await render(2, 11, 7);
        await show(11);
        finishOld(10);
        await nextFrame();
        await expectNotes(11);

        let attempts = 0;
        respond = ({ number }) => {
            if (number === 1) return result([note(15, 2), note(13, 2), note(12, 1, true)], 1, 2);
            if (++attempts === 1) return null;
            return result([note(13, 2), note(14, 2)], 2, 2);
        };
        await render(2, 11, 8);
        await show(12);
        await expectNotes(12, 15, 13);
        await scroll(true);
        await list.locator('.alert-danger').waitFor();
        await nextFrame();
        assert.equal(attempts, 1);
        await expectNotes(12, 15, 13);
        assert.equal(await list.locator('.alert-danger').innerText(), data_error);
        assert.ok(!(await list.innerText()).includes('synthetic-detail'));
        await scroll(false);
        await nextFrame();
        await scroll(true);
        await show(14);
        await expectNotes(12, 15, 13, 14);
        assert.equal(attempts, 2);
        assert.equal(await list.locator('.alert-danger').count(), 0);
        assert.deepEqual(errors, []);
        console.log('OK: orden, paginación, filtro, recarga, contexto, concurrencia y reintento');
    } finally {
        await browser.close();
    }
}
