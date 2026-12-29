const fs = require('node:fs');
const http = require('node:http');
const {spawn} = require('node:child_process');
const path = require('node:path');
const assert = require('node:assert/strict');
const host = '127.0.0.1:18764';
const env = process.env;
assert.equal(env.APP_ENV, 'testing');
assert.equal(env.APP_URL, 'http://' + host);
assert.equal(env.PLAYWRIGHT_BASE_URL, env.APP_URL);
assert.equal(env.DB_CONNECTION, 'sqlite');
assert.match(env.CRM_RUN, /^access1202-[a-f0-9]{32}$/);
assert.equal(path.resolve(env.DB_DATABASE), path.resolve('storage/framework', env.CRM_RUN, 'test.sqlite'));
assert.ok(!fs.existsSync('.env') && !fs.existsSync('bootstrap/cache/config.php'));
const front = http.createServer(async (req,res)=>{
    try {
        assert.equal(req.headers.host, host);
        const url = new URL(req.url, env.APP_URL);
        assert.equal(url.origin, env.APP_URL);
        if (/^\/(img\/logo|images|fonts)\/[\w.-]+$/.test(url.pathname) && fs.existsSync('public'+url.pathname)) {
            return res.end(fs.readFileSync('public'+url.pathname));
        }
        const chunks = [];
        for await (const chunk of req) chunks.push(chunk);
        const body = Buffer.concat(chunks);
        const vars = {
            ...env, REDIRECT_STATUS:'200', SERVER_PROTOCOL:'HTTP/1.1', SERVER_NAME:'127.0.0.1',
            SERVER_PORT:'18764', REMOTE_ADDR:'127.0.0.1', REQUEST_METHOD:req.method,
            REQUEST_URI:req.url, QUERY_STRING:url.search.slice(1), SCRIPT_NAME:'/index.php',
            SCRIPT_FILENAME:path.resolve('router162.php'), DOCUMENT_ROOT:path.resolve('public'),
            CONTENT_LENGTH:String(body.length), CONTENT_TYPE:req.headers['content-type']||'',
        };
        for (const [k,v] of Object.entries(req.headers)) {
            if (/^(host|accept|accept-language|cookie|origin|referer|user-agent|x-inertia|x-inertia-version|x-requested-with|x-csrf-token|x-xsrf-token)$/.test(k))
                vars['HTTP_'+k.toUpperCase().replaceAll('-','_')] = v;
        }
        const child = spawn(path.join(path.dirname(env.CRM_PHP),'php-cgi.exe'),[
            '-d','auto_prepend_file='+path.resolve('block.php'),
            '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail',
            '-d','display_errors=0','-d','zlib.output_compression=0'
        ], {env:vars,windowsHide:true,timeout:30000,stdio:['pipe','pipe','ignore']});
        const data = [];
        child.stdout.on('data', chunk=>data.push(chunk));
        const done = new Promise((resolve,reject)=>{
            child.once('error',reject);
            child.once('close',resolve);
        });
        child.stdin.end(body);
        assert.equal(await done,0);
        const output=Buffer.concat(data);
        const split=output.indexOf('\r\n\r\n');
        assert.ok(split>0);
        const content=output.subarray(split+4);
        for (const header of output.subarray(0,split).toString('latin1').split('\r\n')) {
            const colon=header.indexOf(':');
            assert.ok(colon>0);
            const key=header.slice(0,colon).toLowerCase(), value=header.slice(colon+1).trim();
            if(key==='status') res.statusCode=parseInt(value,10);
            else if(key!=='content-length' && key!=='connection') res.appendHeader(key,value);
        }
        assert.ok(!res.hasHeader('content-encoding'));
        res.setHeader('Content-Length',content.length);
        res.end(content);
    } catch (e) {
        console.log('BRIDGE',e.name,e.code);
        res.writeHead(502);
        res.end();
    }
});
global.front=front;
front.listen(18764,'127.0.0.1',()=>require('./walk162.cjs'));

