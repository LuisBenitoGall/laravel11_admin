const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const qa = process.argv[2];
const read = file => fs.readFileSync(file, 'utf8').trimEnd().split(/\r?\n/).map(line => line.split('\t'));
const old = read(path.join(__dirname, '../regress-release-9c72650f/mediciones.tsv')).slice(1);
const runs = [1,2].map(n => read(path.join(qa, 'perf'+n+'.tsv')));
const output = [['pantalla','filas','SQL_1361','SQL_K1','SQL_K2','ms_1361_aislada','ms_K1','ms_K2']];
for (const [screen,size,,sql,,,time] of old) {
    const data = runs.map(run => {
        const sample = run.filter(([s,n,i])=> s === screen && n === size && i !== '0');
        assert.equal(sample.length,5);
        assert.equal(new Set(sample.map(r=>r[3])).size,1);
        return [sample[0][3], sample.map(r=>Number(r[4])).sort((a,b)=>a-b)[2]];
    });
    output.push([screen,size,sql,data[0][0],data[1][0],time,data[0][1],data[1][1]]);
}
fs.writeFileSync(path.join(__dirname,'mediciones.tsv'),output.map(row=>row.join('\t')).join('\n')+'\n');
