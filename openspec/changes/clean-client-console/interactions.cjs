// JSX real con hooks, navegación, consola y red simulados.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const local = require('node:module').createRequire(path.resolve(process.argv[2] || '.', 'package.json'));
const React = local('react');
const marker = 'synthetic-console-marker';
const messages = [];
const posts = [];
const capture = Object.fromEntries(['log', 'error', 'warn'].map(level =>
    [level, (...args) => messages.push([level, ...args])]));
const router = { post: (...args) => posts.push(args) };
function load(file, get) {
    const state = [];
    let index, data;
    const mocks = {
        react: {
            useState(initial) {
                const i = index++;
                if (!(i in state)) state[i] = initial;
                return [state[i], value => { state[i] = typeof value === 'function' ? value(state[i]) : value; }];
            },
            useEffect(effect) { effect(); },
        },
        'prop-types': local('prop-types'),
        'react/jsx-runtime': local('react/jsx-runtime'),
        axios: { get },
        '@inertiajs/react': {
            router, Head: 'head', usePage: () => ({ props: {} }),
            useForm(initial) {
                data ??= initial;
                return { data, errors: {}, setData(key, value) { data[key] = value; } };
            },
        },
        '@/Hooks/useTranslation': { useTranslation: () => key => key },
    };
    const source = fs.readFileSync('resources/js/' + file + '.jsx', 'utf8');
    const { code } = local('esbuild').transformSync(source, { loader: 'jsx', format: 'cjs', jsx: 'automatic' });
    const mod = {};
    new Function('module', 'require', 'console', 'route', code)(mod, id => mocks[id] || 'div', capture, name => name);
    return { state, render(props) { index = 0; return mod.exports.default(props); } };
}
function find(node, match) {
    if (!React.isValidElement(node)) return;
    if (match(node)) return node.props;
    for (const child of React.Children.toArray(node.props.children)) {
        const result = find(child, match);
        if (result) return result;
    }
}
async function run() {
    let closed = 0, created = 0;
    const modal = load('Components/modals/ModalFunctionalityCreate');
    const render = () => modal.render({ show: true, moduleId: 7, onClose: () => closed++, onCreate: () => created++ });
    render().props.onConfirm();
    assert.equal(posts.length, 0);
    assert.deepEqual(Object.keys(modal.state[1]), ['name', 'label']);
    for (const name of ['name', 'label']) {
        find(render(), node => node.props.name === name).onChange({ target: { name, value: marker } });
    }
    render().props.onConfirm();
    const [url, body, callbacks] = posts.shift();
    assert.equal(url, 'functionalities.store');
    assert.deepEqual(body, { name: marker, label: marker, module_id: 7 });
    callbacks.onError({ name: marker });
    assert.equal(modal.state[1].name, marker);
    callbacks.onSuccess();
    callbacks.onFinish();
    assert.deepEqual([closed, created, modal.state[2]], [1, 1, false]);
    assert.deepEqual(modal.state[0], { name: '', label: '' });

    const role = load('Pages/Admin/Role/Edit');
    const edit = () => role.render({ auth: {}, role: { id: 8, name: 'Test' } });
    find(edit(), node => node.props.name === 'description').onChange({ target: { value: marker } });
    find(edit(), node => node.type === 'form').onSubmit({ preventDefault() {} });
    const [target, form, options] = posts.shift();
    assert.equal(target, 'roles.update');
    assert.equal(form.get('description'), marker);
    assert.equal(form.get('_method'), 'PUT');
    assert.deepEqual(messages, []);
    options.onError({ description: marker });

    for (const result of ['<!DOCTYPE html>' + marker, new Error(marker), { data: { id: 1 } }]) {
        const view = load('Components/showRegister/ShowRegister', async () => {
            if (result instanceof Error) throw result;
            return { data: result };
        });
        view.render({ id: 1, open: true, routeName: 'users.show' });
        await new Promise(resolve => setImmediate(resolve));
        const [loading, record, error] = view.state;
        assert.equal(loading, false);
        if (result.data) {
            assert.deepEqual(record, result.data);
            assert.equal(error, null);
        } else {
            assert.equal(record, null);
            assert(error);
        }
    }
    assert.equal(messages.length, 3);
    for (const [level, text, ...extra] of messages) {
        assert.equal(level, 'error');
        assert.equal(extra.length, 0);
        assert.equal(typeof text, 'string');
        assert(!text.includes(marker));
    }
    console.log('OK: ModalFunctionalityCreate, Role/Edit, ShowRegister');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
