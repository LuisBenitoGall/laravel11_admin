// Desde la copia privada con la compilación nueva y el manifiesto anterior.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const old = require('./before171.json');
const current = require('./public/build/manifest.json');
assert(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));
const byFile = new Map();
const stable = key => key.replace(/-[\w-]{8}\.js$/, '.js');
function pair(a,b) {
    assert.equal(stable(a),stable(b));
    const from = old[a], to = current[b];
    assert(from && to);
    if (byFile.has(from.file)) return assert.equal(byFile.get(from.file),to.file);
    byFile.set(from.file,to.file);
    const imports = from.imports || [], next = to.imports || [];
    assert.equal(imports.length,next.length);
    imports.forEach((key,i)=>pair(key,next[i]));
}
for (const key of Object.keys(old)) if (current[key] && !key.startsWith('_')) pair(key,key);
const pages = fs.readdirSync('.').filter(f=>/^page1205-(es|en)-.*\.html$/.test(f));
assert.equal(pages.length,46);
const ready = pages.map(f=>[f,fs.readFileSync(f,'utf8').replace(/assets\/[\w.-]+\.(js|css)/g, file=>{
    const next = byFile.get(file) || file;
    assert(fs.existsSync('public/build/'+next),file);
    return next;
})]);
for (const [file,html] of ready) fs.writeFileSync(file,html);
console.log('Fixtures',ready.length);

