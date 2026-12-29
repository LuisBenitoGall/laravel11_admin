const fs=require('node:fs'), assert=require('node:assert/strict');
const tsv=file=>fs.readFileSync(file,'utf8').trim().split(/\r?\n/).map(row=>row.split('\t'));
const base=tsv('limits136.tsv').slice(1);
const routes=tsv('inventory136.tsv');
const menu=JSON.parse(fs.readFileSync('menu136.json'));
const links=JSON.parse(fs.readFileSync('expanded136.json'));
const missing=routes.filter(r=>r[4]!=='OK');
assert.equal(missing.length,65);
assert.equal(base.length,74);
const orphan=[], rows=[];
for(const m of menu)for(const f of m.functionalities){
 if(+f.status===1&&m.slug!=='schedule'&&!routes.some(r=>r[2]===f.slug+'.index'))orphan.push([m.slug,f.slug+'.index']);
}
for(const [area,verb,uri,name,action,issue] of base){
 const found=routes.filter(r=>r[0]===verb&&r[1]===uri&&r[2]===name&&r[3]===action);
 assert.equal(found.length,1,name);
 const state=found[0][4];
 assert.equal(state==='OK',issue==='listado 501',name);
 const mod=menu.find(m=>m.functionalities.some(f=>f.slug+'.index'===name));
 let exposure='sin enlace identificado';
 if(links.includes('/'+uri))exposure='enlace de menú';
 else if(name==='purchase-products.index')exposure='función inactiva';
 else if(name==='schedule-event-types.index')exposure='módulo oculto en barra';
 else if(name==='accounting-account-types.destroy')exposure='baja condicionada';
 else if(name==='companies.select-form')exposure='redirección condicional';
 else if(['customers.import','providers.import'].includes(name))exposure='acción comentada';
 else if(['customers.update','providers.update'].includes(name))exposure='manejador sin conectar';
 rows.push([area,verb,uri,name,state==='OK'?'501':state+' ausente',mod?.slug||'-',exposure]);
}
assert.equal(new Set(rows.map(r=>r[3])).size,74);
const write=(file,head,data)=>fs.writeFileSync(file,[head,...data.map(r=>r.join('\t'))].join('\n')+'\n');
write('matrix136.tsv','area\tmetodos\turi\tnombre\tlimitacion\tmodulo_menu\texposicion',rows);
write('orphan136.tsv','modulo\tnombre',orphan);
for(const label of new Set(rows.map(r=>r[6])))console.log(label,rows.filter(r=>r[6]===label).length);
console.log('501 menu',rows.filter(r=>r[4]==='501'&&r[6]==='enlace de menú').length);
