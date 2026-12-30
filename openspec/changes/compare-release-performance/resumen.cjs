const fs = require('node:fs');
const assert = require('node:assert/strict');
const read = f => fs.readFileSync(f,'utf8').trim().split(/\r?\n/).slice(1).map(s=>s.split('\t'));
const write = (f,lines) => fs.writeFileSync(f,lines.map(a=>a.join('\t')).join('\n')+'\n');
const median = values => {
    const s = values.map(Number).sort((a,b)=>a-b);
    const i = Math.floor(s.length/2);
    return s.length%2 ? s[i] : (s[i-1]+s[i])/2;
};
const med = (r,k) => median(r.map(x=>x[k]));
const fix = n => Number(n.toFixed(2));
const group = (rows,keys) => {
    const out = new Map();
    for (const row of rows) {
        const name = keys.map(k=>row[k]).join('/');
        if(!out.has(name))out.set(name,[]);
        out.get(name).push(row);
    }
    return out;
};
function summarize(file, rows, keys, time, fields, count) {
    const out=[['escenario','ms_A','ms_B','delta_pct','pares_B_mayor','min_delta_pct','max_delta_pct',
        ...Object.keys(fields).flatMap(name=>[name+'_A',name+'_B'])]];
    for (const [name,items] of group(rows,keys)) {
        const split = id=>items.filter(x=>x[1]===id);
        const a=split('A'), b=split('B');
        assert.equal(a.length,count*4);
        assert.equal(b.length,count*4);
        const pairs=[0,1,2,3].map(p=>{
            const round = r=>r.filter(x=>Math.floor((Number(x[0])-1)/2)===p);
            const left=round(a),right=round(b);
            assert.equal(left.length,count);
            assert.equal(right.length,count);
            return 100*(med(right,time)/med(left,time)-1);
        });
        out.push([name,med(a,time),med(b,time),100*(med(b,time)/med(a,time)-1),
            pairs.filter(n=>n>0).length,Math.min(...pairs),Math.max(...pairs),
            ...Object.values(fields).flatMap(k=>[med(a,k),med(b,k)])].map(v=>typeof v==='number'?fix(v):v));
    }
    write(file,out);
}
const kernel=read('kernel.tsv');
assert.equal(kernel.length,960);
for(const [key,items] of group(kernel,[2,3,4,5])){
    assert.equal(items.length,8,key);
    assert.equal(new Set(items.map(x=>x[6])).size,1,key);
    assert.equal(new Set(items.map(x=>x[10])).size,1,key);
}
const warm=kernel.filter(r=>r[5]!=='0');
summarize('servidor.tsv',warm,[2,3,4],8,{SQL:6,sql_ms:7,bytes:9},5);
for(const [id,rows] of group(warm.filter(r=>r[2]==='es'&&r[4]==='0'),[1])){
    console.log(id,fix(med(rows,8)),fix(med(rows,7)));
    for(const [k,v] of group(rows,[0]))console.log('round',k,fix(med(v,8)),fix(med(v,7)));
}
if(fs.existsSync('browser163.tsv')){
    const browser=read('browser163.tsv');
    assert.equal(browser.length,48);
    summarize('navegador.tsv',browser,[2,3],5,{load_ms:4,bytes:6,recursos:7},1);
}


if (fs.existsSync('factor163.tsv')) {
    const rows = read('factor163.tsv');
    assert.equal(rows.length,480);
    const lines=[['escenario','ms_A','ms_B','ms_C','ms_D','delta_diccionario_ms','delta_manifiesto_ms','bytes_A','bytes_B','pares_diccionario_mayor','pares_manifiesto_mayor']];
    for (const [key,items] of group(rows.filter(x=>x[2]!=='0'),[0,1])) {
        assert.equal(items.length,64);
        assert.equal(new Set(items.map(x=>x[4])).size,1);
        const arms=[...'ABCD'].map(id=>items.filter(x=>x[3]===id));
        const dict=[], manifest=[];
        for (let i=0;i<items.length;i+=4) {
            const block=Object.fromEntries(items.slice(i,i+4).map(x=>[x[3],Number(x[6])]));
            const {A,B,C,D}=block;
            dict.push((B-C+D-A)/2);
            manifest.push((B-D+C-A)/2);
        }
        lines.push([key,...arms.map(a=>fix(med(a,6))),fix(median(dict)),fix(median(manifest)),
            med(arms[0],7),med(arms[1],7),dict.filter(x=>x>0).length,manifest.filter(x=>x>0).length]);
    }
    write('factores.tsv',lines);
}
