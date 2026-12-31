// Desde la raíz de laravel11_admin. Compara una extracción limpia con Git y la compilación validada.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {createHash} = require('node:crypto');
const revision = '3d83d01b015b31b610345a646119a353c3d0a88f';
const sources = 'app artisan bootstrap composer.json composer.lock config database jsconfig.json lang package-lock.json package.json postcss.config.js public resources routes storage tailwind.config.js vite.config.js'.split(' ');
const [dir, reference] = process.argv.slice(2);
assert(dir && reference);
const hash = data => createHash('sha256').update(data).digest('hex');
const read = (root, file) => fs.readFileSync(path.join(root, file));
function list(root, prefix = '') {
    return fs.readdirSync(path.join(root, prefix), {withFileTypes:true}).flatMap(entry => {
        assert(entry.isFile() || entry.isDirectory());
        const file = path.posix.join(prefix,entry.name);
        return entry.isFile() ? [file] : list(root,file);
    });
}
const expected = new Set();
const git = execFileSync('git',['ls-tree','-rz',revision,'--',...sources],{encoding:'utf8'});
for (const item of git.split('\0').filter(Boolean)) {
    const [meta,file] = item.split('\t');
    const data = read(dir,file);
    const id = createHash('sha1').update('blob '+data.length+'\0').update(data).digest('hex');
    assert.equal(id,meta.split(' ')[2],file);
    expected.add(file);
}
const tracked = expected.size;
for (const prefix of ['public/build','bootstrap/ssr']) {
    for (const file of list(reference,prefix)) {
        assert.equal(hash(read(dir,file)),hash(read(reference,file)),file);
        expected.add(file);
    }
}
const actual = list(dir).sort();
assert.deepEqual(actual,[...expected].sort());
for(const file of actual) {
    assert(!/(^|\/)(\.env[^/]*|node_modules|vendor|\.git|hot)(\/|$)|\.(log|pem|key|sqlite|sql)$/i.test(file),file);
    if (/^(storage\/(framework|logs|app)\/|bootstrap\/cache\/)/.test(file)) assert(file.endsWith('/.gitignore'),file);
}
const digest = hash(actual.map(file=>hash(read(dir,file))+'  '+file+'\n').join(''));
console.log(JSON.stringify({revision,tracked,compiled:actual.length-tracked,files:actual.length,digest}));
const manifest = JSON.parse(read(dir,'public/build/manifest.json'));
const assets = new Set(Object.values(manifest).flatMap(entry =>
    [entry.file, ...(entry.css || []), ...(entry.assets || [])]));
assert(assets.size > 0);
for (const asset of assets) assert(expected.has('public/build/'+asset),asset);
assert(expected.has('bootstrap/ssr/ssr.js'));
assert(expected.has('app/Http/Controllers/Admin/MarketingController.php'));
assert(expected.has('public/img/logo/logo-rft-landscape.jpg'));
const removed = ['modal-bg.png','flags/us.svg',...[1,2,3,4].map(n=>'sidebar/img-'+n+'.jpg')];
for (const file of actual.filter(file => file.endsWith('.css'))) {
    const css = read(dir,file).toString('utf8');
    for (const url of removed) assert(!css.includes(url),file+' still uses '+url);
}
console.log('Assets verified:', assets.size);
