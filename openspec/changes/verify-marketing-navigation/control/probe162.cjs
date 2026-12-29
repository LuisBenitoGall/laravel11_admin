const http=require('node:http'),crypto=require('node:crypto');
async function probe(k){
return new Promise(done=>{
let size=0,hash=crypto.createHash('sha256'),end=false;
function finish(msg){if(!end){end=true; console.log(k,size,msg);done()}}
const req=http.get('http://127.0.0.1:18765/'+k,{agent:false},r=>{
r.on('data',d=>{size+=d.length;hash.update(d)});
r.on('end',()=>finish(hash.digest('hex')===r.headers['x-probe']?'ok':'mismatch'));
r.on('error',e=>finish(e.code));
});
req.setTimeout(4500,()=>req.destroy());req.on('error',e=>finish(e.code))
})}
(async()=>{for(let i=0;i<5;i++){await probe('');await probe('?length=1')}})()
