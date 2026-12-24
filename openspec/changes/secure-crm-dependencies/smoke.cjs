const requireLocal = require('node:module').createRequire(process.cwd() + '/package.json');
const { chromium } = requireLocal('playwright');
const { pathToFileURL } = require('node:url');
const assert = require('node:assert/strict');

(async () => {
    const { build } = await import(pathToFileURL(requireLocal.resolve('vite')));
    const source = `
                import './resources/js/polyfills/global';
                import React from 'react';
                import { createRoot } from 'react-dom/client';
                import Textarea from './resources/js/Components/Textarea.jsx';
                import jsPDF from 'jspdf';
                import autoTable from 'jspdf-autotable';
                import * as XLSX from 'xlsx';

                const data = [['Nombre'], ['Ángel Pérez']];
                const pdf = new jsPDF();
                autoTable(pdf, { head: [data[0]], body: data.slice(1) });
                window.pdfOK = pdf.output().startsWith('%PDF-') && pdf.lastAutoTable.body.length === 1;
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(data), 'Sheet1');
                const bytes = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                window.cell = XLSX.read(bytes, { type: 'array' }).Sheets.Sheet1.A2.v;
                createRoot(document.querySelector('main')).render(
                    <Textarea name="test" wysiwyg value='<p><strong>Texto</strong> https://example.org</p>'
                        onChange={event => window.html = event.target.value} />
                );
            `;
    const entry = process.cwd().replaceAll('\\\\', '/') + '/smoke-component.jsx';
    const [bundle] = await build({ configFile: false, envFile: false, logLevel: 'error',
        plugins: [{ name: 'synthetic', resolveId(id) { if (id.endsWith('smoke-component.jsx')) return entry; },
            load(id) { if (id.endsWith('smoke-component.jsx')) return source; } }],
        build: { write: false, minify: false, lib: { entry, name: 'Smoke', fileName: 'smoke', cssFileName: 'smoke', formats: ['iife'] } },
        define: { 'process.env.NODE_ENV': '"production"' }
    });
    const browser = await chromium.launch({ executablePath: process.env.CHROME, headless: true });
    try {
        const page = await browser.newPage();
        await page.route('**/*', route => route.abort());
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.setContent('<main></main>');
        await page.addScriptTag({ content: bundle.output.find(file => file.type === 'chunk').code });
        assert.deepEqual(errors, []);
        assert.equal(await page.evaluate(() => window.pdfOK), true);
        assert.equal(await page.evaluate(() => window.cell), 'Ángel Pérez');
        const field = page.locator('[contenteditable=true]').first();
        await field.click({ timeout: 5000 });
        assert.equal(await page.locator('.wysiwyg-toolbar').count(), 1);
        assert.equal(await page.locator('.rdw-embedded-wrapper, .rdw-embedded-modal').count(), 0);
        await page.keyboard.press('Control+End');
        await page.keyboard.type(' prueba');
        await page.waitForFunction(() => window.html?.includes('prueba'), null, { timeout: 5000 });
        assert.match(await page.evaluate(() => window.html), /<strong>Texto<\/strong>/);
        assert.deepEqual(errors, []);
        console.log('OK PDF, XLSX, editor HTML');
    } finally { await browser.close(); }
})().catch(error => { console.error(error.message.slice(0, 300)); process.exitCode = 1; });
