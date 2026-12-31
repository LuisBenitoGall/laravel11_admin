// Desde la raíz. JSX real y enrutador Inertia simulado, sin tráfico HTTP.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { createRequire } = require('node:module');
const path = require('node:path');
const local = createRequire(path.resolve(process.argv[2] || '.', 'package.json'));
const { transformSync } = local('esbuild');
const React = local('react');
const visits = [];
const origin = 'http://127.0.0.1';
const url = '/admin/stock-movements';
const mocks = {
    'react-bootstrap': { Table: 'table' },
    '@/Components/SortControl': { SortControl: 'button' },
    react: {
        useState: initial => [typeof initial === 'function' ? initial() : initial, () => {}],
        useEffect() {}, useRef: current => ({ current }),
    },
    '@inertiajs/react': {
        Link: 'a', Head: 'head', usePage: () => ({ props: {} }),
        router: { get: (...args) => visits.push(args) },
    },
    '@/Hooks/useTranslation': { useTranslation: () => key => key },
    '@/Hooks/useSweetAlert': { useSweetAlert: () => ({}) },
};
function route(name) {
    assert.equal(name, 'stock-movements.index');
    return url;
}
function load(file) {
    const { code } = transformSync(fs.readFileSync('resources/js/' + file + '.jsx', 'utf8'),
        { loader: 'jsx', format: 'cjs', jsx: 'automatic' });
    const mod = {};
    const resolve = id => id === 'react/jsx-runtime' ? local(id) : mocks[id] || 'div';
    new Function('module', 'require', 'window', 'route', code)(mod, resolve, { location: { origin } }, route);
    return mod.exports;
}
const { Pagination } = mocks['@/Components/Pagination'] = load('Components/Pagination');
mocks['@/Hooks/useTableManagement'] = load('Hooks/useTableManagement');
const Index = load('Pages/Admin/StockMovement/Index').default;
function find(element, type) {
    if (!React.isValidElement(element)) return undefined;
    if (element.type === type) return element.props;
    for (const child of React.Children.toArray(element.props.children)) {
        const match = find(child, type);
        if (match) return match;
    }
}
function click(query, current, next, size) {
    const links = [{ label: 'page', url: next ? url + '?page=' + next : null }];
    const meta = { links, total: size + 1, per_page: size, current_page: current };
    const screen = Index({ auth: {}, queryParams: query, stock_movements: { data: [], meta } });
    const button = find(Pagination(find(screen, Pagination)), 'a');
    let prevented = false;
    button.onClick({ preventDefault() { prevented = true; } });
    assert(prevented);
    assert.deepEqual(visits.splice(0), next ? [[url, { ...query, page: next, per_page: size },
        { preserveState: true }]] : []);
}
for (const query of [null, { name: 'Serie', sign: '+', sort_field: 'acronym', sort_direction: 'asc', per_page: '25' },
    { name: 'Serie', sort_field: 'name', sort_direction: 'desc', per_page: '10' }]) {
    const size = Number(query?.per_page || 10);
    click(query, 1, null, size);
    click(query, 1, 2, size);
    click({ ...query, page: '2' }, 2, 1, size);
}
console.log('OK: 9 clics, orden implícito y explícito, filtros, tamaño y preserveState');
