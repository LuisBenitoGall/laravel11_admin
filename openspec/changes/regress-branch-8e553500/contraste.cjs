const fs=require('node:fs'),path=require('node:path');
const root=__dirname, matrix=path.join(root,'../define-crm-acceptance');
function read(f){return fs.readFileSync(f,'utf8').trimEnd().split(/\r?\n/).map(x=>x.split('\t'))}
const rows=f=>read(path.join(matrix,f+'.tsv')).slice(1);
const key=(m,u)=>m+' '+u;
const areas=new Map([...rows('operativas'),...rows('limitaciones')].map(([a,m,u])=>[key(m,u),a]));
const base=new Map(rows('escenarios').map(([a,m,u,t,n,s])=>[key(m,u)+' '+t,n+':'+s]));
for (const slug of ['accounting-accounts','{environment}/categories','marketing-campaigns','marketing-lists']) {
  const parent='GET|HEAD admin/'+slug;
  if (!areas.has(parent)) throw Error(parent);
  areas.set(parent+'/filtered-data',areas.get(parent));
}
function collect(file){
 const map=new Map();
 for(const [m,u,s,c,t,v,ops] of read(file)){
  const r=key(m,u),test=c+'::'+t,k=r+' '+test;
  if(!areas.has(r)||!s||!t||!['0','1'].includes(v)) throw Error('Formato o ruta desconocida');
  if(!map.has(k))map.set(k,{a:areas.get(r),r,test,codes:[],v:0,w:[]});
  const x=map.get(k);x.codes.push(s);x.v+=Number(v);
  if(ops)x.w.push(...ops.split(','));
 }
 return map;
}
const sql=collect(process.argv[2]),my=collect(process.argv[3]);
const summary=x=>x?x.codes.length+':'+[...new Set(x.codes)].sort().join(','):'-';
const signature=x=>x?[x.codes.slice().sort().join(','),x.v,...['insert','update','delete','replace'].map(op=>x.w.filter(y=>y===op).length)].join(';'):'-';
const out=['area\truta\tprueba\tbase_peticion_estados\tsqlite\tmysql'];
const totals={};
for(const k of [...new Set([...base.keys(),...sql.keys(),...my.keys()])].sort()){
 const x=sql.get(k),y=my.get(k);
 if(!x&&!y)continue;
 const {a,r,test}=x||y;
 const b=base.get(k)||'-';
 if(b!==summary(x)||signature(x)!==signature(y)) console.log(a,r,test.split('::').pop(),b,signature(x),signature(y));
 out.push([a,r,test,b,signature(x),signature(y)].join('\t'));
 const g=totals[a]??={routes:new Set(),sc:0,s:0,m:0,v:0,w:0};
 g.routes.add(r);g.sc++;g.s+=x?.codes.length||0;g.m+=y?.codes.length||0;g.v+=y?.v||0;g.w+=y?.w.length||0;
}
fs.writeFileSync(path.join(root,'contraste.tsv'),out.join('\n')+'\n');
const table=['area\trutas_observadas\tescenarios\tpeticiones_sqlite\tpeticiones_mysql\texcepciones_validacion_mysql\toperaciones_mysql'];
for(const a of [...new Set(areas.values())].sort()){
 const g=totals[a];
 table.push([a,...(g?[g.routes.size,g.sc,g.s,g.m,g.v,g.w]:[0,0,0,0,0,0])].join('\t'));
}
fs.writeFileSync(path.join(root,'areas.tsv'),table.join('\n')+'\n');

