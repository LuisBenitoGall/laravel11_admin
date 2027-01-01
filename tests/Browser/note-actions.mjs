import assert from 'node:assert/strict';
import path from 'node:path';
import { build } from 'esbuild';
import { chromium } from '@playwright/test';

const origin = 'http://127.0.0.1:18764/';
export async function testNoteActions(model) {
    const entity = model.toLowerCase();
    const bundle = await build({
        stdin: {
            resolveDir: process.cwd(), loader: 'jsx',
            contents: `
                import { createRoot } from 'react-dom/client';
                import ${model}Notes from './resources/js/Pages/Admin/${model}/Partials/${model}Notes.jsx';
                const root = createRoot(document.getElementById('root'));
                window.route = (name, id) => {
                    return '/' + name + '/' + id;
                };
                window.renderNotes = (company, subject, user, refreshKey) => {
                    window.props = { translations: {
                        error_eliminando_nota_empresa: 'Error de empresa',
                        error_eliminando_nota: 'Error de usuario',
                    }, auth: { user: { id: user } }, sessionData: { currentCompany: company } };
                    root.render(<${model}Notes ${entity}Id={subject} refreshKey={refreshKey} />);
                };
            `,
        },
        bundle: true, write: false, define: { global: 'globalThis' }, jsx: 'automatic', loader: { '.css': 'empty' },
        alias: { '@': path.resolve('resources/js') },
        plugins: [{
            name: 'notes-fixtures',
            setup(builder) {
                // Normalizar la exportación UMD en el empaquetador de prueba.
                builder.onResolve({ filter: /^html-to-draftjs$/ }, () => ({ path: 'html', namespace: 'html' }));
                builder.onLoad({ filter: /.*/, namespace: 'html' }, () => ({
                    resolveDir: process.cwd(),
                    contents: "const mod = require('./node_modules/html-to-draftjs'); export default mod.default ?? mod;",
                }));
                builder.onResolve({ filter: /^@\/Components\/DatePickerToForm$/ }, () => ({ path: 'date', namespace: 'date' }));
                builder.onLoad({filter: /.*/, namespace: 'date'}, () => ({
                    resolveDir: process.cwd(), contents: "import React from 'react'; export default ({onChange}) => React.createElement('button', {id:'date', onClick:()=>onChange(null,new Date(2030,2,12))}, 'Fecha')",
                }));
                builder.onResolve({ filter: /^(@inertiajs\/react|@\/Hooks\/useSweetAlert)$/ },
                    args => ({ path: args.path, namespace: 'stub' }));
                builder.onLoad({ filter: /.*/, namespace: 'stub' }, () => ({
                    contents: `
                        export const usePage = () => ({props: window.props});
                        export const useSweetAlert = () => ({showConfirm({onConfirm}) { window.confirmAction = onConfirm; }});
                    `,
                }));
            },
        }],
    });

    const note = (id, day) => ({
        id, title: 'Nota ' + id, created_at: '2026-03-' + String(day).padStart(2, '0') + ' 10:00:00',
        is_pinned: false, relevance: 2, tags: [], user: { name: 'Autor' }, owner: { name: 'Propietario' },
    });
    const result = data => ({ data, meta: { current_page: 1, last_page: 1 } });
    const browser = await chromium.launch({ channel: process.env.CRM_BROWSER || undefined });
    try {
        const page = await browser.newPage({ serviceWorkers: 'block' });
        page.setDefaultTimeout(5000);
        const errors = [];
        const rows = [note(2, 2), note(1, 1)];
        const writes = [];
        let deny = true;
        await page.route('**/*', async route => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.origin !== new URL(origin).origin) {
                errors.push('External request');
                return route.abort();
            }
            if (url.href === origin) return route.fulfill({ contentType: 'text/html', body: '<div id="root"></div>' });
            if (url.pathname === `/${entity}-notes.show/10`) return route.fulfill({ json: result(rows) });
            const payload = request.postDataJSON() || {};
            writes.push([request.method(), url.pathname, payload]);
            if (deny) return route.fulfill({ status: 403, json: { message: 'synthetic-detail' } });
            const data = { ...rows[1], ...payload, is_pinned: true, remind_at_formatted: '12/03/2030' };
            await route.fulfill({ json: { data, success: true } });
        });
        await page.goto(origin);
        await page.addScriptTag({ content: bundle.outputFiles[0].text });
        await page.evaluate(() => window.renderNotes(1, 10, 7, 0));
        const cards = page.locator('.card');
        const card = cards.last();
        const author = card.locator('.card-body .small strong').first();
        assert.equal(await author.textContent(), model === 'Company' ? 'Autor' : 'Propietario');
        const click = icon => card.locator('button:has(.la-' + icon + ')').click();
        const confirm = () => page.evaluate(() => window.confirmAction());
        await click('edit');
        await card.locator('.card-header input').fill('Cancelar');
        await card.getByText('cancelar', { exact: true }).click();
        await card.getByText('Nota 1', { exact: true }).waitFor();
        await click('trash');
        assert.equal(writes.length, 0);
        await confirm();
        assert.equal(await page.locator('.alert-danger').innerText(),
            model === 'Company' ? 'Error de empresa' : 'Error de usuario');
        assert.equal(await cards.count(), 2);
        assert.ok(!(await page.locator('body').innerText()).includes('synthetic-detail'));
        deny = false;
        await click('edit');
        await card.locator('.card-header input').fill('Título');
        await card.locator('[contenteditable=true]').pressSequentially('Contenido');
        await card.getByText('guardar', { exact: true }).click();
        await card.getByText('Título', { exact: true }).waitFor();
        await card.getByText('Contenido', { exact: true }).waitFor();
        await click('clock');
        await page.locator('#date').click();
        await card.locator('.card-body').getByText('12/03/2030').waitFor();
        const flag = card.locator('.card-header [title="cambiar_relevancia"]');
        await flag.click();
        await card.locator('.btn-group button').last().click();
        await card.locator('.btn-group').waitFor({state:'hidden'});
        await flag.click();
        assert.ok(await card.locator('.btn-group button').last().evaluate(b => b.classList.contains('btn-primary')));
        await flag.click();
        await click('thumbtack');
        await cards.first().getByText('Título', {exact:true}).waitFor();
        await cards.first().locator('button:has(.la-archive)').click();
        assert.equal(writes.length, 5);
        await confirm();
        await cards.nth(1).waitFor({state:'detached'});
        await card.getByText('Nota 2', {exact:true}).waitFor();
        await click('trash');
        await confirm();
        await cards.waitFor({state:'detached'});
        assert.deepEqual(writes, [
            ['DELETE', `/${entity}-notes.destroy/1`, {}],
            ['PUT', `/${entity}-notes.update/1`, { title: 'Título', body: '<p>Contenido</p>\n' }],
            ['PUT', `/${entity}-notes.update-reminder/1`, { remind_at: '2030-03-12' }],
            ['PUT', `/${entity}-notes.update-relevance/1`, { relevance: 5 }],
            ['PUT', `/${entity}-notes.toggle-pin/1`, {}],
            ['PUT', `/${entity}-notes.toggle-archive/1`, { archive: true }],
            ['DELETE', `/${entity}-notes.destroy/2`, {}],
        ]);
        assert.deepEqual(errors, []);
        console.log('OK', model, 'note actions');
    } finally {
        await browser.close();
    }
}
