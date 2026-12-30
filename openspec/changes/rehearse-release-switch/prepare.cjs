// Desde la raíz de la rama. Genera solo los scripts del ensayo en las tres copias privadas.
const fs=require('node:fs'),path=require('node:path'), assert=require('node:assert/strict');
const root=path.resolve('storage/framework/crm-check-41');
assert.equal(root.toLowerCase(),'c:\\laragon\\www\\laravel11_admin\\storage\\framework\\crm-check-41');
const read=name=>fs.readFileSync(path.join(__dirname,'../accept-forms-exports',name),'utf8').replaceAll('\r\n','\n');
const qa=path.join(root,'qa137');
const write=(name,s)=>fs.writeFileSync(path.join(qa,name),s);
for(const name of ['qa137','previous137','candidate137']){
    const dir=path.join(root,name);
    assert.equal(fs.realpathSync(dir).toLowerCase(),dir.toLowerCase());
    assert(!fs.readdirSync(dir).some(f=>f.startsWith('.env')));
    assert(!fs.existsSync(path.join(dir,'bootstrap/cache/config.php')));
    assert(!fs.existsSync(path.join(dir,'public/hot')));
    const router=read('router164.php.txt')
        .replace(/^ .*\\(Bank|Currency)::create.*$/gm,'')
        .replace("$dir=__DIR__.", "$dir=dirname(__DIR__).'/qa137'.")
        .replace('$kernel->bootstrap();',"if (!preg_match('/^access1202-[a-f0-9]{32}$/D',getenv('CRM_RUN'))) exit(2);\n$app->afterBootstrapping(\\Illuminate\\Foundation\\Bootstrap\\LoadConfiguration::class, function ($app) {\n    $shared=dirname(__DIR__).'/qa137/storage/framework/'.getenv('CRM_RUN');\n    $app['config']->set('session.files',$shared.'/sessions');\n});\n$kernel->bootstrap();")
        .replace("'session.files'=>$dir,", "'session.files'=>$dir.'/sessions',")
        .replace('$response->send();',"$response->headers->set('X-Release',basename(__DIR__)); $response->send();");
    fs.writeFileSync(path.join(dir,'probe137.php'),router);
    fs.copyFileSync(path.join(__dirname,'../verify-marketing-navigation/ensayo/block.php.txt'),path.join(dir,'block.php'));
}
write('switch137.cjs',read('cgi164.cjs')
    .replace('const front =', "global.release='previous137';\nconst front =")
    .replace('const vars = {',"const dir=path.resolve('..',global.release);\n        const vars = {")
    .replace("path.resolve('router164.php')","path.join(dir,'probe137.php')")
    .replace("path.resolve('public')","path.join(dir,'public')")
    .replace('{env:vars,','{cwd:dir,env:vars,')
    .replace('walk164.cjs','verify137.cjs'));
const start=read('walk164.cjs').split(' const counts=')[0]
    .replaceAll("'public'+path","'../'+global.release+'/public'+path");
write('verify137.cjs',start+fs.readFileSync(path.join(__dirname,'verify137.cjs.txt'),'utf8'));
const run=read('run.ps1').split('node cgi164.cjs')[0].replace('router164.php','probe137.php');
write('switch137.ps1',run+fs.readFileSync(path.join(__dirname,'switch137.ps1.txt'),'utf8'));
