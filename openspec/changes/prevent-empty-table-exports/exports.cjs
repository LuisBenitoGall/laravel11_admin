// Desde la raíz. Usar node exports.cjs [directorio con node_modules].
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const local = require('node:module').createRequire(path.resolve(process.argv[2] || '.', 'package.json'));
const XLSX = local('xlsx');
const { jsPDF } = local('jspdf');
const files = [], notices = [], requests = [];
let response, messages;
const totals = { ok: 0, empty: 0, error: 0 };
class MemoryPDF extends jsPDF {
    constructor() {
        super({ compress: false });
        this.save = name => files.push([name, this.output()]);
    }
}
const translate = () => key => messages[key] || key;
const mocks = {
    react: {
        useState: initial => [typeof initial === 'function' ? initial() : initial, () => {}],
        useEffect() {}, useRef: current => ({ current }),
    },
    'react/jsx-runtime': local('react/jsx-runtime'),
    '@inertiajs/react': { usePage: () => ({ props: {} }) },
    '@/Hooks/useSweetAlert': { useSweetAlert: () => ({}) },
    '@/Hooks/useTranslation': { useTranslation: translate },
    '@/Hooks/useTranslation.js': { useTranslation: translate },
    axios: { get: async (...args) => {
        requests.push(args);
        if (response instanceof Error) throw response;
        return response;
    } },
};
const modules = {
    xlsx: XLSX, 'file-saver': { saveAs: (blob, name) => files.push([name, blob]) },
    jspdf: { default: MemoryPDF }, 'jspdf-autotable': local('jspdf-autotable'),
};
function load(file) {
    const source = fs.readFileSync('resources/js/' + file + '.jsx', 'utf8').replaceAll('import(', 'loadModule(');
    const { code } = local('esbuild').transformSync(source, { loader: 'jsx', format: 'cjs', jsx: 'automatic' });
    const mod = {};
    new Function('module', 'require', 'loadModule', 'route', 'alert', 'console', code)(
        mod, id => mocks[id], async id => modules[id], (name, args) => [name, args],
        text => notices.push(text), { error() {} });
    return mod.exports;
}
const { useTableManagement } = load('Hooks/useTableManagement');
const Exporter = load('Components/TableExporter').default;
const filters = { name: 'Serie', sort_direction: 'desc' };
const route = { name: 'towns.filtered-data', params: [17] };
const rows = [{ name: 'Serie-2', hidden: 'OMIT' }, { name: 'Serie-1' }];
const columns = [{ key: 'name', label: 'Nombre' }, { key: 'hidden', noExport: true }];
function buttons(config) {
    const { filteredData } = useTableManagement({ filteredDataRoute: route, queryParams: filters, ...config });
    return Exporter({ fetchData: filteredData, columns, filename: 'test' }).props.children.props.children;
}
async function check(button, result, expected, format) {
    totals[expected]++;
    response = result;
    await button.props.onClick();
    assert.deepEqual(requests.splice(0), [[[route.name, route.params], { params: filters, headers: { Accept: 'application/json' } }]]);
    assert.equal(files.length, expected === 'ok' ? 1 : 0, format + ' ' + expected);
    if (expected !== 'ok') {
        const key = expected === 'empty' ? 'sin_resultados' : 'error_export_' + format;
        assert(messages[key]);
        assert.deepEqual(notices.splice(0), [messages[key]]);
        return;
    }
    assert.equal(notices.length, 0);
    const [name, file] = files.pop();
    assert.equal(name, 'test.' + format);
    if (format === 'xlsx') {
        const book = XLSX.read(await file.arrayBuffer());
        assert.deepEqual(XLSX.utils.sheet_to_json(book.Sheets.Sheet1, { header: 1 }), [['Nombre'], ['Serie-2'], ['Serie-1']]);
    } else {
        assert(file.startsWith('%PDF-') && file.includes('%%EOF'));
        assert(file.includes('Nombre') && file.includes('Serie-2') && file.indexOf('Serie-2') < file.indexOf('Serie-1'));
        assert(!file.includes('OMIT'));
    }
}
async function checkConsumers() {
    // Claves de respuesta contrastadas con los controladores de filtered-data.
    const contracts = {
        Account: 'accounts', AccountingAccount: 'accounts', AccountingAccountType: 'types',
        Bank: 'banks', BankAccount: 'accounts', Category: 'categories', Company: 'companies',
        CompanyAccount: 'companies', Content: 'contents', Country: 'countries', CrmAccount: 'accounts',
        CrmContact: 'rows', CrmOpportunity: 'users', Currency: 'currencies', Customer: 'companies',
        IvaType: 'iva_types', MarketingCampaign: 'campaigns', MarketingList: 'lists', Module: 'modules',
        'Module/Partials/FunctionalitiesTab': 'functionalities', Permission: 'permissions',
        Product: 'products', ProductPattern: 'patterns', Provider: 'companies', Province: 'provinces',
        Role: 'roles', StockMovement: 'stock_movements', Town: 'towns', Unit: 'units',
        'User/Contacts': 'users', User: 'users', Workplace: 'workplaces', TableUsers: 'users',
    };
    for (const [page, key] of Object.entries(contracts)) {
        const file = page === 'TableUsers' ? 'Components/TableUsers'
            : 'Pages/Admin/' + (page.includes('/') ? page : page + '/Index');
        const source = fs.readFileSync('resources/js/' + file + '.jsx', 'utf8');
        assert(source.includes('fetchData={filteredData}'), file);
        const entityName = source.match(/entityName\s*[:=]\s*'([^']+)'/)?.[1];
        const filteredDataKey = source.match(/filteredDataKey:\s*'([^']+)'/)?.[1];
        assert(entityName, file);
        const actions = buttons({ entityName, filteredDataKey });
        for (const [i, format] of ['xlsx', 'pdf'].entries()) {
            await check(actions[i], { status: 200, data: { links: [], [key]: rows } }, 'ok', format);
            await check(actions[i], { status: 200, data: { [key]: [] } }, 'empty', format);
        }
    }
    console.log(Object.keys(contracts).length, 'consumidores OK');
    const internal = useTableManagement({ filteredDataRoute: route, entityName: 'contacts' });
    response = new Error('test');
    assert.deepEqual(await internal.filteredData(filters), []);
    response = { status: 200, data: { legacy: rows } };
    assert.deepEqual(await internal.filteredData(filters), rows);
    assert.equal(notices.length + files.length, 0);
}
async function main() {
    for (const locale of ['es', 'en']) {
        messages = JSON.parse(fs.readFileSync('lang/' + locale + '.json', 'utf8'));
        for (const [i, format] of ['xlsx', 'pdf'].entries()) {
            const button = buttons({ entityName: 'towns' })[i];
            for (const result of [new Error('private'), { status: 403, data: rows }, { status: 500, data: [] }])
                await check(button, result, 'error', format);
            for (const data of [null, '<html>', {}, { errors: [] }, { other: rows }, { success: false, data: [] },
                { rows: null, data: rows }, { rows: [null] }, { towns: ['bad'] }, { rows: [{}] }, { rows: [{ message: 'bad' }] }, { rows: [rows[0], null] }])
                await check(button, { status: 200, data }, 'error', format);
            for (const data of [[], { data: [] }, { rows: [], towns: rows }, { towns: { data: [] } }])
                await check(button, { status: 200, data }, 'empty', format);
            for (const data of [rows, { rows: { data: rows } }, { data: rows }, { towns: rows, links: [] }])
                await check(button, { status: 200, data }, 'ok', format);
            console.log(locale, format, 'OK');
        }
    }
    await checkConsumers();
    console.log(totals);
}
main().catch(error => { console.error(error); process.exitCode = 1; });
