const {chromium}=require('@playwright/test'),fs=require('fs'),{execFileSync}=require('child_process');
const env=process.env, base=env.PLAYWRIGHT_BASE_URL;
if(base!=='http://127.0.0.1:18764'||env.APP_URL!==base||env.APP_ENV!=='testing')throw Error('guard');
const [ids,cam]=JSON.parse(fs.readFileSync('storage/framework/'+env.CRM_RUN+'/ids.json'));
const fixture=op=>execFileSync(env.CRM_PHP,['-d','auto_prepend_file=block.php','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail','router164.php',op],{stdio:'ignore'});
let step='launch',browser;
(async()=>{
 browser=await chromium.launch({executablePath:env.CHROME,headless:true,args:['--disable-background-networking']});
 const ctx=await browser.newContext({baseURL:base,serviceWorkers:'block'}), page=await ctx.newPage();
 let external=0,errors=0;
const checks=[];
page.on('response', r=>{
 if(r.request().resourceType()!=='document'||r.status()!==200)return;
 checks.push((async()=>{
 const body=await r.body();
 const same=require('node:crypto').createHash('sha256').update(body).digest('hex')===r.headers()['x-probe-hash'];
 console.log('BODY',r.headers()['x-probe-size'],body.length,same);
 return same;
 })().catch(()=>{console.log('BODY unavailable');return false}));
});
 await ctx.route('**/*',r=>{if(new URL(r.request().url()).origin!==base){external++;return r.abort()}const path=new URL(r.request().url()).pathname;
if(/^\/build\/assets\/[\w.-]+$/.test(path)&&fs.existsSync('public'+path))return r.fulfill({path:'public'+path});
return r.continue()});
 page.on('pageerror',e=>{errors++;console.log('JSERROR',step,e.name,/Network Error|Failed to fetch|aborted|cancelled/i.test(e.message)?'network':/Ziggy/i.test(e.message)?'route':'other',e.stack?.match(/assets\/[\w.-]+\.js:\d+:\d+/)?.[0])});page.on('dialog',d=>d.dismiss());
 page.on('response',r=>{if(new URL(r.url()).origin===base && (r.request().method()==='POST'||r.request().resourceType()==='document'||r.request().resourceType()==='xhr'))console.log('WEB',r.request().method(),r.status(),new URL(r.url()).pathname.replace(/\d+/g,'#').slice(0,55))});
 const check=(name,got,want)=>{step=name;console.log('CHECK',name,typeof got==='number'?got:got===want);if(got!==want)throw Error('check')};
 const token=async()=>decodeURIComponent((await ctx.cookies()).find(c=>c.name==='XSRF-TOKEN').value);
 const req=async(name,path,code,body,csrf)=>{
  step=name; const headers={Accept:'application/json'};if(csrf)headers['X-XSRF-TOKEN']=csrf;
  const r=await ctx.request.fetch(base+path,{method:body?'POST':'GET',headers,data:body,maxRedirects:0,timeout:45000});check(name,r.status(),code);return r;
 };
 const show=i=>'/admin/marketing-campaigns/'+cam[i]+'/show',change='/admin/companies/select',data=i=>({selectedCompany:ids[i]});
 step='login-screen';check('login-get',(await page.goto(base+'/login',{waitUntil:'domcontentloaded'})).status(),200);
 await page.locator('#email').waitFor({timeout:35000});const old=await token();
 await req('guest',show(0),401);await req('no-token','/login',419,{});await req('bad-token','/login',419,{},'invalid');
 step='login-submit';await page.fill('#email','acceptance@example.test');await page.fill('#password',env.CRM_PASS);
 const dashboard=page.waitForResponse(r=>new URL(r.url()).pathname==='/admin' && r.status()===200,{timeout:45000}); await page.locator('button[type=submit]').first().click({timeout:5000});
 await dashboard;await page.waitForTimeout(1200);await page.waitForTimeout(600); console.log('WEB panel-path',new URL(page.url()).pathname==='/admin','errors',errors);
 await page.waitForLoadState('networkidle');
 const assert=require('node:assert/strict');
 const pages=JSON.parse(fs.readFileSync('storage/framework/'+env.CRM_RUN+'/pages.json'));
 const counts=()=>JSON.parse(execFileSync(env.CRM_PHP,['-d','auto_prepend_file=block.php','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail','router164.php','counts'],{encoding:'utf8'}));
 const visit=async url=>{
    const r=await page.goto(base+url,{waitUntil:'domcontentloaded'});
    await page.locator('#app .page-content').first().waitFor({state:'attached',timeout:6000});
    return r.status();
 };
 for(const [index,name] of ['products','marketing-lists','units'].entries()){
    try {
        for(const mode of ['invalid','valid','repeat']){
            step=name+'-'+mode;
            await visit('/admin/'+name+'/create');
            const input=page.locator('.page-content form input[type=text]').first();
            const form=input.locator('xpath=ancestor::form');
            const before=counts();
            if(mode==='invalid'){
                assert.ok(await input.evaluate(el=>!el.checkValidity()));
                await form.evaluate(el=>el.noValidate=true);
            } else await input.fill('Sample164',{timeout:3000});
            if(name==='products')await form.locator('input[value=p]').check({force:true,timeout:3000});
            const resp=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname.startsWith('/admin/'),{timeout:8000}).catch(()=>null);
            await form.evaluate(el=>el.requestSubmit(),undefined,{timeout:3500});
            const post=await resp;
            await page.waitForLoadState('networkidle');
            await page.waitForTimeout(500);
            const after=counts();
            const err=await page.locator('#app').evaluate(el=>Object.keys(window.history.state?.page?.props?.errors||{}).length);
            console.log('FORM',name,mode,post?.status()||0,before[index],after[index],err);
            assert.equal(post?.status(),302);
            const rejected=mode==='invalid'||(mode==='repeat'&&name==='marketing-lists');
            assert.equal(err>0,rejected);
            assert.equal(after[index],before[index]+Number(!rejected));
        }
    }catch(e){console.log('FORMFAIL',step,e.name,e.stack.match(/walk164.cjs:\d+/)?.[0]);}
 }
 const x=require('xlsx');
 let calls=[],alerts=0;
 page.removeAllListeners('dialog');
 page.on('dialog',async d=>{alerts++;await d.dismiss()});
 page.on('response',r=>{if(new URL(r.url()).pathname.includes('filtered-data'))calls.push(r.status())});
 for(const [name,[url,route,exists]] of Object.entries(pages)){
    step=name;
    const start=errors;
    try{
        const status=await visit(url+(name==='products'?'?name=Sample164':''));
        await page.waitForTimeout(250);
        const result=[];
        for(const format of ['Excel','PDF']){
            const btn=page.getByRole('button',{name:format,exact:true}).first();
            if(!await btn.isVisible()){result.push('sin-boton');continue;}
            calls=[];alerts=0;
            const download=page.waitForEvent('download',{timeout:4500}).catch(()=>null);
            await btn.click({timeout:3000});
            const file=await download;
            let info='sin-fichero';
            if(file){
                const b=fs.readFileSync(await file.path());
                if(format==='Excel'){
                    const wb=x.read(b);
                    const rows=x.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]],{header:1});
                    info='XLSX-'+(rows.length-1);
                    if(name==='products')assert.ok(rows.length===3&&rows.slice(1).every(row=>row.includes('Sample164')));
                }else{
                    const pdf=b.toString('latin1');
                    info=pdf.startsWith('%PDF-')&&pdf.includes('%%EOF')?'PDF':'invalido';
                    if(name==='products')assert.ok(pdf.split('(Sample164)').length===3&&!pdf.includes('Other164')&&!pdf.includes('Foreign164'));
                }
            }
            result.push([calls.join(',')||'-',info,alerts].join('/'));
        }
        console.log('ROW',name,route,exists,status,...result,errors-start);
    }catch(e){console.log('ROWFAIL',name,e.name,e.stack.match(/walk164.cjs:\d+/)?.[0]);}
 }
 console.log('DONE',Object.keys(pages).length,errors);
})().catch(e=>{console.log('FAIL',step,e.name);process.exitCode=1}).finally(async()=>{if(browser)await browser.close();global.front.close();global.front.closeAllConnections()});

