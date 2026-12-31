// Desde la raíz, con la ruta opcional de la copia que contiene node_modules.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const local = require('node:module').createRequire(require('node:path').resolve(process.argv[2] || '.', 'package.json'));
const React = local('react');
function elements(node) {
    if (!React.isValidElement(node)) return [];
    return [node, ...React.Children.toArray(node.props.children).flatMap(elements)];
}
const codes = { swift: 'demo es-xx 123', lei: 'abcd-1234 5678-90ab cdef' };
const errors = { swift: 'error-swift', lei: 'error-lei' };
for (const form of ['Create', 'Edit']) {
    let data, sent, callbacks, localErrors = {};
    const mocks = {
        react: { useState: () => [localErrors, value => { localErrors = value; }] },
        'react/jsx-runtime': local('react/jsx-runtime'),
        'react-tooltip': { Tooltip: 'span' },
        '@/Hooks/useTranslation': { useTranslation: () => key => key },
        '@/Components/InputError': 'field-error',
        '@inertiajs/react': {
            Head: 'head', Link: 'a', usePage: () => ({ props: {} }),
            useForm(initial) {
                data ??= initial;
                return {
                    data, errors: form === 'Create' ? errors : {},
                    setData(key, value) { data[key] = value; },
                    post(url) { assert.equal(url, 'banks.store'); sent = data; },
                };
            },
            router: { post(url, body, options) {
                assert.equal(url, 'banks.update');
                sent = Object.fromEntries(body);
                assert.equal(sent._method, 'PUT');
                callbacks = options;
            } },
        },
    };
    const source = fs.readFileSync('resources/js/Pages/Admin/Bank/' + form + '.jsx', 'utf8');
    const { code } = local('esbuild').transformSync(source, { loader: 'jsx', format: 'cjs', jsx: 'automatic' });
    const mod = {};
    new Function('module', 'require', 'route', code)(mod, id => mocks[id] || 'div', name => name);
    const render = () => elements(mod.exports.default({ auth: {}, bank: { id: 1 } }));
    for (const [name, value] of Object.entries(codes)) {
        const input = render().find(node => node.props.name === name).props;
        assert.equal(input.maxLength, undefined);
        input.onChange({ target: { name, value } });
    }
    render().find(node => node.type === 'form').props.onSubmit({ preventDefault() {} });
    callbacks?.onError(errors);
    const messages = () => render().filter(node => node.type === 'field-error').map(node => node.props.message);
    for (const name of Object.keys(codes)) {
        assert.equal(sent[name], codes[name]);
        assert(messages().includes(errors[name]));
    }
    if (callbacks) {
        callbacks.onSuccess();
        assert(!messages().some(Boolean));
    }
    console.log(form + ' OK');
}
