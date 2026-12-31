import React from 'react';

// Hooks:
import { useTranslation } from '@/Hooks/useTranslation.js';

const TableExporter = ({ fetchData, columns, filename = 'export' }) => {
    const __ = useTranslation();
    const exportCols = columns.filter(col => !col.noExport);

    // Limpiar HTML si se detecta contenido con etiquetas:
    const cleanHtml = (html) => {
        if (typeof html !== 'string') return html;
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || '';
    };

    const fetchExportRows = async () => {
        const rows = await fetchData(null, { forExport: true });
        if (!Array.isArray(rows) || rows.some(row =>
            !row || typeof row !== 'object' || Array.isArray(row) ||
            !exportCols.some(col => Object.prototype.hasOwnProperty.call(row, col.key))
        )) {
            throw new TypeError('Invalid export rows');
        }
        if (!rows.length) {
            alert(__('sin_resultados'));
            return null;
        }
        return rows;
    };

    const cellToValue = (value, col) => {
        let v = col.export === 'html' ? cleanHtml(value) : value;
        if (v === null || v === undefined) return '';
        if (typeof col.exportValue === 'function') return col.exportValue(v);

        const isDateExport =
            col.export === 'date' ||
            col.exportFormat === 'date' ||
            col.key === 'birthday';

        if (isDateExport) {
            return formatExportDate(v);
        }

        if (typeof v === 'object') return JSON.stringify(v);
        return v;
    };

    const formatExportDate = (value) => {
        if (value === null || value === undefined || value === '') return '';
        if (typeof value === 'string') {
            // YYYY-MM-DD or ISO prefix
            const m = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (m) {
                return `${m[3]}/${m[2]}/${m[1]}`;
            }
            return value;
        }
        if (value instanceof Date && !Number.isNaN(value.getTime())) {
            const dd = String(value.getDate()).padStart(2, '0');
            const mm = String(value.getMonth() + 1).padStart(2, '0');
            const yyyy = value.getFullYear();
            return `${dd}/${mm}/${yyyy}`;
        }
        return String(value);
    };

    // Exportar a Excel real (.xlsx) con SheetJS
    const exportToExcel = async () => {
        try {
            const data = await fetchExportRows();
            if (!data) return;

            const [XLSX, { saveAs }] = await Promise.all([
                import('xlsx'),
                import('file-saver'),
            ]);

            const header = exportCols.map(col => col.label);
            const body   = data.map(row => exportCols.map(col => cellToValue(row[col.key], col)));

            const ws = XLSX.utils.aoa_to_sheet([header, ...body]);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Sheet1');

            const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
            const blob  = new Blob([wbout], {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            });

            saveAs(blob, `${filename}.xlsx`);
        } catch {
            alert(__('error_export_xlsx'));
        }
    };

    // Exportar a PDF (carga diferida de jsPDF y autotable)
    const exportToPDF = async () => {
        try {
            const data = await fetchExportRows();
            if (!data) return;

            const [{ default: jsPDF }, autoTableModule] = await Promise.all([
                import('jspdf'),
                import('jspdf-autotable'),
            ]);

            const autoTable = autoTableModule.default || autoTableModule;
            const doc       = new jsPDF();

            const headers = exportCols.map(col => col.label);
            const rows    = data.map(row =>
                exportCols.map(col => cellToValue(row[col.key], col))
            );

            autoTable(doc, {
                head: [headers],
                body: rows,
                styles: { fontSize: 8 },
                headStyles: { fillColor: [91, 201, 214] },
            });

            doc.save(`${filename}.pdf`);
        } catch {
            alert(__('error_export_pdf'));
        }
    };

    return (
        <div className="d-flex align-items-center ms-4">
            <div className="ms-auto d-flex gap-2">
                <button type="button" onClick={exportToExcel} className="btn btn-primary btn-rdn">
                    Excel
                </button>
                <button type="button" onClick={exportToPDF} className="btn btn-primary btn-rdn">
                    PDF
                </button>
            </div>
        </div>
    );
};

export default TableExporter;
