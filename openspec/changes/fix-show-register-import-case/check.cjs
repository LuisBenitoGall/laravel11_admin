// Ejecutar desde la raíz en la revisión de 14.1.A.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const git = (...args) => execFileSync('git', args, { encoding: 'utf8' });
const read = file => fs.readFileSync(file, 'utf8').replaceAll('\r\n', '\n');
const tracked = new Set(git('ls-files', '-z', 'resources/js').split('\0'));
const rows = read('openspec/changes/audit-crm-technical-debt/references.tsv')
    .split('\n').map(line => line.split('\t')).filter(row => row[0] === 'mayúsculas');
const files = new Set(rows.map(row => row[1]));
assert.equal(rows.length, 20);
assert.equal(files.size, 10);
for (const file of files) {
    const original = git('show', '030df1c8:' + file).replaceAll('\r\n', '\n');
    const current = read(file);
    assert.equal(current, original.replaceAll('Components/ShowRegister/', 'Components/showRegister/'), file);
    if (process.argv[2]) assert.equal(read(process.argv[2] + '/' + file), current, file);
    for (const component of ['ShowRegister', 'ShowRegisterButton']) {
        const target = 'Components/showRegister/' + component;
        assert(tracked.has('resources/js/' + target + '.jsx'), target);
        assert(current.split('\n').some(line => line.trim().startsWith('import ') &&
            (line.includes("'@/" + target + "'") || line.includes('"@/' + target + '"'))), file);
    }
}
for (const file of tracked) {
    if (/\.[jt]sx?$/.test(file)) assert(!read(file).includes('Components/ShowRegister/'), file);
}
console.log('10 consumidores, 20 imports exactos, sin referencias antiguas');
