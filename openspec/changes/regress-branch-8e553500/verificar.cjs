// Desde la raíz. Lee los resultados sintéticos de 14.1.K sin arrancar Laravel.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const qa = process.argv[2];
const table = file => fs.readFileSync(file, 'utf8').trimEnd().split(/\r?\n/).slice(1).map(row => row.split('\t'));
const old = table(path.join(__dirname, '../regress-release-9c72650f/escenarios.tsv'));
const current = table(path.join(__dirname, 'contraste.tsv'));
const key = row => row[1] + ' ' + row[2];
const indexed = new Map(current.map(row => [key(row), row]));
assert.equal(indexed.size, current.length);
const history = 'test_historical_notes_without_company_are_visible_but_read_only';
for (const row of old) {
    const next = indexed.get(key(row));
    assert.ok(next, key(row));
    assert.equal(next[4], row[4]);
    if (row[5] !== next[5]) assert.ok(row[2].endsWith(history));
}
const operational = table(path.join(__dirname, '../define-crm-acceptance/operativas.tsv'));
for (const engine of [4, 5]) {
    const rows = current.filter(row => row[engine] !== '-');
    const routes = new Set(rows.map(row => row[1]));
    for (const [,method,uri] of operational) assert.ok(routes.has(method + ' ' + uri));
    console.log(engine === 4 ? 'SQLite' : 'MySQL', routes.size, rows.reduce((sum,row) =>
        sum + row[engine].split(';')[0].split(',').length, 0));
}
for (const row of current) if (row[4] !== row[5]) assert.ok(row[2].endsWith(history));
console.log('Escenarios previos y nuevos', old.length, current.length-old.length);
const visual = table(path.join(__dirname,'visual.tsv'));
assert.equal(new Set(visual.map(row => row.slice(0,3).join('/'))).size,92);
for (const row of visual) {
    assert.equal(row.length,11);
    assert.equal(row[0], row[4]);
    assert.equal(row[5], row[6]);
    assert.equal(row[10], '-');
}
const build = path.join(qa,'public/build');
const manifest = JSON.parse(fs.readFileSync(path.join(build,'manifest.json')));
const assets = new Set(Object.values(manifest).flatMap(entry=>[entry.file,...entry.css||[],...entry.assets||[]]));
for (const file of assets) assert.ok(fs.statSync(path.join(build,file)).size > 0, file);
assert.ok(fs.statSync(path.join(qa,'bootstrap/ssr/ssr.js')).size > 0);
console.log('Recursos y vistas',assets.size,visual.length);
