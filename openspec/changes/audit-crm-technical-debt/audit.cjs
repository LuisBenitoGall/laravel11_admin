// Desde la raíz del proyecto. No se carga la aplicación ni se leen archivos de entorno.
const fs=require('node:fs'),path=require('node:path'),cp=require('node:child_process'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const [php,qa,ref]=process.argv.slice(2);
const git=(...args)=>cp.execFileSync('git',args,{encoding:'utf8',maxBuffer:8e6});
assert.equal(git('rev-parse','--show-toplevel').trim().toLowerCase(),'c:/laragon/www/laravel11_admin');
assert.equal(git('branch','--show-current').trim(),'refactor_laravel13');
const read=f=>fs.readFileSync(f,'utf8').replaceAll('\r\n','\n');
const write=(f,data)=>fs.writeFileSync(path.join(__dirname,f),data.trimEnd()+'\n');
const tsv=(f,header,rows)=>write(f+'.tsv',[header,...rows].map(r=>r.join('\t')).join('\n'));
const group=(xs,key)=>Object.groupBy(xs,key);
const count=(xs,key)=>Object.fromEntries(Object.entries(group(xs,key)).map(([k,v])=>[k,v.length]));
const selected=['app','artisan','bootstrap','config','database','lang','public','resources','routes','storage','tests','e2e','composer.json','composer.lock','package.json','package-lock.json','phpunit.xml','playwright.config.js','vite.config.js','tailwind.config.js','postcss.config.js','jsconfig.json'];
const revision='2e8531f80b07bef960cf2b66ba63e1f6493dc889';
const files=git('ls-tree','-rz','--name-only',revision,'--',...selected).split('\0').filter(Boolean);
assert(!git('diff','--name-only',revision,'--',...selected).trim());
const set=new Set(files);
const phpFiles=files.filter(f=>(f.endsWith('.php')||f==='artisan')&&!f.endsWith('.blade.php'));
const run=cp.spawnSync(php,['-d','memory_limit=512M',path.join(__dirname,'backend.php'),qa],{input:JSON.stringify(phpFiles),encoding:'utf8',maxBuffer:16e6});
assert.equal(run.status,0);
const b=JSON.parse(run.stdout);
const routeFile=fs.readFileSync(ref+'/after137.json');
assert.equal(crypto.createHash('sha256').update(routeFile).digest('hex'),'f582034e6531319bb7fb77317af000e0a5564cec6cd145b5e0ea55df748d3d2e');
const routes=JSON.parse(routeFile);
const names=new Set(routes.map(r=>r[2]));
const js=files.filter(f=>/\.[cm]?[jt]sx?$/.test(f));
const client=js.filter(f=>f.startsWith('resources/js/'));
const code=files.filter(f=>/\.(php|[jt]sx?|scss)$/.test(f)||f==='artisan');
let matched=0;
const sizes=code.map(f=>{
    const s=read(f);
    if(!fs.existsSync(qa+'/'+f)||read(qa+'/'+f)!==s) throw Error('Referencia diferente '+f);
    matched++;
    return [f,s?s.split('\n').length-Number(s.endsWith('\n')):0,Buffer.byteLength(s)];
});
for(const f of ['composer.lock','composer.json','package.json','package-lock.json']) assert(read(qa+'/'+f)===read(f),f);
const parser=require(path.resolve(qa,'node_modules/@babel/parser'));
const issues=[],jsErrors=[],debug=[],edges=[],literalRoutes=[],components=[],empty=[],dynamic=[];
let parsed=0;
function walk(node,fn){
    if(!node||typeof node!=='object')return;
    if(Array.isArray(node)){for(const n of node)walk(n,fn);return}
    if(node.type)fn(node);
    for(const [k,v] of Object.entries(node))if(!['loc','extra','comments','leadingComments','trailingComments','innerComments','tokens','errors'].includes(k))walk(v,fn);
}
for(const f of js){
    const src=read(f);
    if(!src.trim()) empty.push(f);
    let ast;
    try{ast=parser.parse(src,{sourceType:'unambiguous',plugins:['jsx','typescript']});parsed++}
    catch(e){jsErrors.push([f,e.loc?.line,e.reasonCode]);continue}
    if(!client.includes(f)||['resources/js/app.js','resources/js/ziggy.js'].includes(f))continue;
    walk(ast,n=>{
        const line=n.loc.start.line;
        if(n.type==='DebuggerStatement') debug.push([f,line,'debugger']);
        if(['FunctionDeclaration','ArrowFunctionExpression','FunctionExpression'].includes(n.type)){
            const len=n.loc.end.line-line+1;
            if(len>=100)components.push([f,line,n.id?.name||'-',len]);
        }
        let source=n.source;
        if(n.type==='CallExpression'){
            if(n.callee.type==='Import')source=n.arguments[0];
            if(n.callee.name==='route'){
                const arg=n.arguments[0];
                if(arg?.type==='StringLiteral')literalRoutes.push([f,line,arg.value]);
                else if(arg)dynamic.push([f,line]);
            }
            if(n.callee.object?.name==='console')debug.push([f,line,'console.'+n.callee.property?.name]);
        }
        if(source?.type!=='StringLiteral'||!/^(@\/|\.)/.test(source.value))return;
        const id=source.value.split('?')[0];
        const target=id.startsWith('@/')?'resources/js/'+id.slice(2):path.posix.normalize(path.posix.join(path.posix.dirname(f),id));
        const match=['','.js','.jsx','.ts','.tsx','/index.js','/index.jsx'].map(e=>target+e).find(x=>set.has(x));
        if(match)edges.push([f,match]);
        else if(target==='vendor/tightenco/ziggy' && fs.existsSync(qa+'/'+target+'/package.json')) edges.push([f,target]);
        else {
            const real=files.find(v=>v.toLowerCase()===target.toLowerCase()+'.jsx');
            if(real)edges.push([f,real]);
            issues.push([real?'mayúsculas':'import',f,line,target]);
        }
    });
}
for(const [f,l,t] of b.catches)issues.push(['catch',f,l,t]);
for(const [f,line,key] of b.routes)if(!names.has(key))issues.push(['route PHP',f,line,key]);
for(const [f,line,key] of literalRoutes)if(!names.has(key))issues.push(['route',f,line,key]);
for(const [f,line,view] of b.views)if(!set.has('resources/js/Pages/'+view+'.jsx'))issues.push(['Inertia',f,line,view]);
for(const [f,line,view] of b.views)if(empty.includes('resources/js/Pages/'+view+'.jsx'))issues.push(['Inertia vacía',f,line,view]);
const rootless=client.filter(f=>/\/(Components|Hooks|Utils|Layouts)\//.test(f)&&!edges.some(r=>r[1]===f));
const limit=read('openspec/changes/classify-release-limitations/limitaciones.tsv').trim().split('\n').slice(1).map(l=>l.split('\t')[3]);
const gaps=[];
for(const [verb,uri,name,action,mw] of routes){
    if(!action.startsWith('App\\Http\\Controllers\\')) continue;
    const [cl,m='__invoke']=action.split('@');
    const f=cl.replace(/^App/,'app').replaceAll('\\','/')+'.php';
    if(mw.some(x=>x.endsWith('UnimplementedIndex')))gaps.push([name,'501',f,m]);
    else if(!b.classes[f]?.[2].includes(m))gaps.push([name,'sin declaración directa',f,m]);
}
const actions=new Set(routes.map(r=>r[3]));
const controllers=Object.keys(b.classes).filter(f=>f.startsWith('app/Http/Controllers/')&&!Array.from(actions).some(a=>a.split('@')[0]===f.slice(0,-4).replace(/^app/,'App').replaceAll('/','\\')));
const duplicates=Object.values(group(b.methods.filter(m=>m[5]>=200&&m[3]>=8),m=>m[6])).filter(g=>g.length>1);
const sorted=(xs,i)=>xs.sort((a,b)=>b[i]-a[i]);
const appSizes=sorted(sizes.filter(r=>r[0].startsWith('app/')),1);
const jsSizes=sorted(sizes.filter(r=>client.includes(r[0])),1);
const summary={revision,matched,areas:count(files,f=>f.split('/')[0]),php:b.parsed,phpErrors:b.errors,phpEmpty:b.emptyFiles,
js:parsed,jsErrors,jsEmpty:empty,methods:b.methods.length,longMethods:b.methods.filter(m=>m[3]>=100).length,
largeBackend:appSizes.filter(r=>r[1]>=500).length,largeClient:jsSizes.filter(r=>r[1]>=500).length,
duplicateGroups:duplicates.length,duplicateMethods:duplicates.flat().length,phpDebug:b.debug,emptyCatch:b.emptyCatch.length,
jsLog:count(debug,r=>r[2]),views:b.views.length,imports:edges.length,literalRoutes:literalRoutes.length,dynamicRoutes:dynamic.length,
issues:count(issues,x=>x[0]),phpRoutes:b.routes.length,unreferencedClients:rootless.length,unreferencedPrivate:b.possibleUnused.length,
routes:routes.length,limitations:count(gaps,r=>r[1]),additional:gaps.filter(g=>!limit.includes(g[0])).map(g=>g[0]),unmatched:limit.filter(k=>!gaps.some(g=>g[0]===k))};
write('summary.json',JSON.stringify(summary,null,2));
tsv('files',['archivo','lineas','bytesLF'],sorted(sizes,1));
tsv('methods',['archivo','linea','metodo','lineas','decisiones'],sorted(b.methods,3).map(m=>m.slice(0,5)));
tsv('duplicates',['grupo','archivo','linea','metodo','lineas'],duplicates.flatMap((g,i)=>g.map(m=>[i+1,...m.slice(0,4)])));
tsv('references',['tipo','archivo','linea','destino'],issues);
tsv('review',['indicador','archivo','linea','nombre'],[
 ...b.possibleUnused.map(r=>['privado',...r]), ...b.emptyCatch.map(r=>['catch vacío',...r,'-']),
 ...rootless.map(f=>['sin import local',f,1,'-']),...controllers.map(f=>['sin acción directa',f,1,'-']),
 ...debug.map(([f,l,x])=>['cliente',f,l,x])]);
tsv('limitations',['ruta','indicador','archivo','metodo'],gaps);
console.log('PHP',b.parsed,'JS',parsed,'files',matched,'issues',issues.length);
