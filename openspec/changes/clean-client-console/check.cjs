// Ejecutar desde la raíz en la revisión 14.1.H. El argumento opcional localiza node_modules.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const local = require('node:module').createRequire(path.resolve(process.argv[2] || '.', 'package.json'));
const { parse } = local('@babel/parser');
const git = (...args) => execFileSync('git', args, { encoding: 'utf8' });
const base = '62e090e7';
const files = git('ls-files', 'resources/js').trim().split('\n').filter(file =>
    /\.[jt]sx?$/.test(file) && !['resources/js/app.js', 'resources/js/ziggy.js'].includes(file)
);
const changed = new Set(git('diff', '--name-only', base, '--', 'resources/js').trim().split('\n'));
const records = [];
const method = node => node?.callee?.object?.name === 'console'
    ? node.callee.property.name ?? node.callee.property.value : undefined;
const skip = new Set(['loc', 'start', 'end', 'extra', 'comments', 'leadingComments', 'innerComments', 'trailingComments']);

function review(file, source, before) {
    const ast = parse(source, { sourceType: 'unambiguous', plugins: ['jsx', 'typescript'] });
    const calls = [];
    function visit(node) {
        if (!node || typeof node !== 'object') return node;
        if (Array.isArray(node)) return node.map(visit).filter(item => item !== undefined);
        const level = method(node);
        if (level) {
            assert(['log', 'error', 'warn'].includes(level), file);
            const args = node.arguments;
            if (!before) {
                assert.notEqual(level, 'log', file);
                assert(args[0]?.type === 'StringLiteral' && args[0].value.trim(), file);
                if (args.length !== 1) {
                    assert.equal(file, 'resources/js/Components/StatusButton.jsx');
                    assert.equal(args.length, 2);
                    assert.equal(source.slice(args[1].start, args[1].end), 'response.status');
                }
            }
            calls.push([node.loc.start.line, level]);
        }
        const result = {};
        for (const [key, value] of Object.entries(node)) {
            if (!skip.has(key)) result[key] = visit(value);
        }
        if (level) result.arguments = [];
        if (before && node.type === 'ExpressionStatement' && method(node.expression) === 'log') return;
        if (node.type === 'ObjectProperty' && node.value.type === 'ArrowFunctionExpression') {
            if (before && method(node.value.body) === 'log') {
                assert(['onSuccess', 'onFinish'].includes(node.key.name));
                return;
            }
            if (node.key.name === 'onError' && result.value.params.length === 1 &&
                result.value.params[0].name === 'errors' && !JSON.stringify(result.value.body).includes('"errors"')) {
                result.value.params = [];
            }
        }
        if (before && file.endsWith('/CompanyFormSearch.jsx') && node.type === 'VariableDeclaration' &&
            result.declarations.length === 1 && result.declarations[0].id.name === 'handleChange') {
            assert.deepEqual(result.declarations[0].init.body.body, []);
            return;
        }
        return result;
    }
    const tree = visit(ast.program);
    return { tree, calls };
}

for (const file of files) {
    const source = fs.readFileSync(file, 'utf8');
    const after = review(file, source, false);
    if (!changed.has(file)) {
        assert.equal(after.calls.length, 0, file);
        continue;
    }
    const before = review(file, git('show', base + ':' + file), true);
    assert.deepEqual(after.tree, before.tree, file);
    let next = 0;
    for (const [line, level] of before.calls) {
        const current = level === 'log' ? null : after.calls[next++];
        if (current) assert.equal(current[1], level);
        records.push([file, line, level, current?.[0] ?? '-', current ? 'limitado' : 'retirado']);
    }
    assert.equal(next, after.calls.length);
}
const counts = ['log', 'error', 'warn'].map(level => records.filter(row => row[2] === level).length);
assert.deepEqual(counts, [44, 62, 6]);
const inventory = ['archivo\tlinea_base\tnivel\tlinea_final\taccion', ...records.map(row => row.join('\t'))].join('\n') + '\n';
if (process.argv.includes('--write')) fs.writeFileSync(path.join(__dirname, 'inventario.tsv'), inventory);
else assert.equal(fs.readFileSync(path.join(__dirname, 'inventario.tsv'), 'utf8').replaceAll('\r\n', '\n'), inventory);
console.log({ sources: files.length, changed: changed.size, removed: counts[0], errors: counts[1], warnings: counts[2] });
