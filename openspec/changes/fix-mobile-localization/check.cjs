const assert = require('node:assert/strict');

module.exports = async function check({page, lang, name, width, errors, translations}) {
    assert.equal(await page.locator("html").getAttribute("lang"), lang);
    assert.equal(await page.evaluate(() => document.documentElement.clientWidth), width);
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
    assert.deepEqual(errors, []);
    let visible = await page.locator('#app').innerText();
    if (name === 'user-edit') {
        const catalog = await page.locator('select[name="salutation"] option:not([value=""])').allInnerTexts();
        assert.ok(catalog.length > 0);
        for (const label of catalog) visible = visible.replace(label, '');
    }
    const placeholders = await page.locator('input[placeholder]:visible,textarea[placeholder]:visible').evaluateAll(nodes => nodes.map(node => node.placeholder).join(' '));
    visible += ' ' + placeholders;
    if(lang === 'en') assert.doesNotMatch(placeholders, /Seleccionar|Nombre de la empresa|Filtrar/);
    assert.doesNotMatch(visible, /:attribute|\b\w+_\w+\b/);
    if (lang === 'en') assert.doesNotMatch(visible, /\d+ de \d+|Configuración|Guardar|Teléfonos/);
    if (name === 'account-edit') {
        const bar = page.locator('#top-actions');
        const last = bar.locator(':scope > *').last();
        assert.equal((await last.innerText()).trim(), translations.eliminar);
        if (width === 390) {
            assert.ok(await bar.evaluate(el => {
                el.scrollLeft = el.scrollWidth;
                return el.scrollLeft > 0 && el.firstElementChild.offsetTop === el.lastElementChild.offsetTop;
            }));
        }
        const bounds = await last.boundingBox();
        assert.ok(bounds.x >= 0 && bounds.x + bounds.width <= width);
        assert.ok(await last.evaluate(el => {
            const b = el.getBoundingClientRect();
            return el.contains(document.elementFromPoint(b.x+b.width/2,b.y+b.height/2));
        }));
        await bar.evaluate(el => {el.scrollLeft=0;});
    }
};
