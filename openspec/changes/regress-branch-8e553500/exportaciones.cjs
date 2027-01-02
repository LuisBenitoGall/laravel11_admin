// Desde la raíz de la copia privada de pruebas, tras el recorrido de 13.6.4 adaptado a 14.1.D.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const lines = file => fs.readFileSync(file, 'utf8').trimEnd().split(/\r?\n/);
const log = lines('results164.log');
assert.ok(!log.some(line => /^(ROWFAIL|FAIL|FORMFAIL|JSERROR|BRIDGE|BODY unavailable|BODY .* false)/.test(line)));
assert.ok(log.includes('DONE 33 0 30'));
for (const [prefix, file] of [['FORM ', 'formularios.tsv'], ['ROW ', 'exportaciones.tsv']]) {
    const [header,...reference] = lines(path.join(__dirname,'../accept-forms-exports',file));
    const actual = log.filter(line => line.startsWith(prefix)).map(line => line.slice(prefix.length).replaceAll(' ','\t'));
    const expected = reference.map(row => row.includes('/XLSX-0/')
        ? row.replace('/XLSX-0/0','/vacio/1').replace('/PDF/0','/vacio/1') : row);
    // Conservar los conteos originales y señalar la desviación sin perder la evidencia.
    for (const [i,row] of actual.entries()) {
        if (row === expected[i]) continue;
        console.error('Diferencia respecto a referencia',row.split('\t')[0]);
        process.exitCode = 1;
    }
    assert.equal(actual.length, expected.length);
    // Contrastar por separado el resultado funcional sin mezclarlo con la frecuencia HTTP.
    const functional = line => line.replace(/(?:200,)+200\//g,'200/');
    assert.deepEqual(actual.map(functional), expected.map(functional));
    fs.writeFileSync(path.join(__dirname,file),[header,...actual].join('\n')+'\n');
    console.log(file, actual.length);
}
