// Ejecutar desde una copia privada con el entorno de 13.6.4.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = process.cwd();
assert.match(root, /^C:\\laragon\\www\\laravel11_admin\\storage\\framework\\crm-check-41\\[\w-]+$/i);
const read = file => fs.readFileSync(path.join(root,'openspec/changes/accept-forms-exports',file),'utf8');
const source = read('walk164.cjs');
const start = source.indexOf(' const counts=');
const end = source.lastIndexOf('})().catch');
assert.ok(start > 0 && end > start);
const action = process.argv[2] ? JSON.stringify(path.resolve(process.argv[2])) : null;
const check = JSON.stringify(path.join(__dirname,'panel.cjs'));
fs.writeFileSync('walkK1.cjs',source.slice(0,start)+`
    step='functionalities';
    await require(${check})({page,url:pages.functionalities[0],assert,
        afterCreate:${action ? 'require('+action+')' : 'null'}});
    assert.equal(errors,0);
    console.log('PASS');
`+source.slice(end).replace("console.log('FAIL',step,e.name)", "console.log('FAIL',step,e.name,e.stack.split('\\n').find(line=>line.includes('.cjs:')))"));
fs.writeFileSync('bridgeK1.cjs',read('cgi164.cjs').replace('walk164.cjs','walkK1.cjs'));
fs.writeFileSync('router164.php',read('router164.php.txt'));
fs.writeFileSync('block.php',fs.readFileSync('openspec/changes/verify-marketing-navigation/ensayo/block.php.txt'));
const run = read('run.ps1').split('$log = Get-Content results164.log')[0];
assert.ok(run.includes('node cgi164.cjs'));
fs.writeFileSync('runK1.ps1',run.replace('cgi164.cjs','bridgeK1.cjs').replaceAll('results164.log','panelK1.log')+
    "\nif ((Get-Content panelK1.log) -notcontains 'PASS') { throw 'Panel' }\n");
