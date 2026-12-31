import AdminAuthenticatedLayout from '@/Layouts/Admin/AdminAuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { OverlayTrigger, Table, Tooltip } from 'react-bootstrap';
import axios from 'axios';

//Components:
import ColumnFilter from '@/Components/ColumnFilter';
import FilterRow from '@/Components/FilterRow';
import { Pagination } from '@/Components/Pagination';
import RecordsPerPage from '@/Components/RecordsPerPage';
import ShowRegister from '@/Components/showRegister/ShowRegister';
import ShowRegisterButton from '@/Components/showRegister/ShowRegisterButton';
import { SortControl } from '@/Components/SortControl';
import StatusButton from '@/Components/StatusButton';
import TableExporter from '@/Components/TableExporter';

//Hooks:
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useTableManagement } from '@/Hooks/useTableManagement';
import { useTranslation } from '@/Hooks/useTranslation';

//Partials:
import MarketingCampaignShowView from '@/Pages/Admin/MarketingCampaign/Partials/MarketingCampaignShowView';

//Utils:
import renderCellContent from '@/Utils/renderCellContent.jsx';

export default function Index({ auth, session, title, subtitle, campaigns, queryParams: rawQueryParams = {}, availableLocales }) {
    const queryParams = typeof rawQueryParams === 'object' && rawQueryParams !== null ? rawQueryParams : {};
    const __ = useTranslation();

    //Columna Show Register
    const [showId, setShowId] = useState(null);
    const [showPanelOpen, setShowPanelOpen] = useState(false);

    const handleShowRegister = (row) => {
        setShowId(row.id);
        setShowPanelOpen(true);
    };

    const handleCloseShowPanel = () => {
        setShowPanelOpen(false);
        setShowId(null);
    };

    //Columnas:
    const columns = [
        { key: 'name', label: __('campanya'), sort: true, filter: 'text', type: 'link', link: 'marketing-campaigns.edit', class_th: '', class_td: '', placeholder: __('campanya_filtrar') },
        { key: 'code', label: __('codigo'), sort: true, filter: 'text', class_th: '', class_td: '', placeholder: __('codigo_filtrar') },
        { key: 'type', label: __('tipo'), sort: true, filter: 'text', class_th: '', class_td: '', placeholder: __('tipo_filtrar') },
        { key: 'start_at', label: __('fecha_inicio'), sort: true, filter: 'date', class_th: 'text-center', class_td: 'text-end', placeholder: __('fecha_inicio'), dateKeys: ['date_from', 'date_to'] },
        { key: 'finish_at', label: __('fecha_fin'), sort: true, filter: 'date', class_th: 'text-center', class_td: 'text-end', placeholder: __('fecha_fin'), dateKeys: ['date_from', 'date_to'] },
    ];    

    //Métodos de la tabla:
	const {
        permissions,
        sortParams,
        perPage,
        setPerPage,
        visibleColumns,
        setVisibleColumns,
        toggleColumnVisibility,
        SearchFieldChanged,
        sortChanged,
        filteredData,
        handleDelete
    } = useTableManagement({
        table: 'tblMarketingCampaigns',
        allColumnKeys: columns.map(col => col.key),
        entityName: 'marketing-campaigns',
        indexRoute: 'marketing-campaigns.index',
        destroyRoute: 'marketing-campaigns.destroy',
        filteredDataKey: 'campaigns',
        filteredDataRoute: 'marketing-campaigns.filtered-data',
        labelName: 'campanya',
        queryParams
    });

    //Acciones:
    const actions = [];
    if (permissions?.['marketing-campaigns.create']) {
        actions.push({
            text: __('campanya_nueva'),
            icon: 'la-plus',
            url: 'marketing-campaigns.create',
            modal: false
        });
    }

    return (
        <AdminAuthenticatedLayout
            user={auth.user}
            title={title}
            subtitle={subtitle}
            actions={actions}
        >
            <Head title={title} />

            <div className="contents">
                {/* Controles */}
                <div className="row">
                    <div className="controls d-flex align-items-center">
                        <ColumnFilter columns={columns} visibleColumns={visibleColumns} toggleColumn={toggleColumnVisibility} />
                        <RecordsPerPage perPage={perPage} setPerPage={setPerPage} />
                        <TableExporter filename={ __('empresas') } columns={columns} fetchData={filteredData}/>
                    </div>
                </div>

                {/* Tabla */}
                <div className="table-responsive">
                    <Table className="table table-nowrap table-striped align-middle mb-0" id="tblMarketingCampaigns">
                        <thead>
                            <tr>
                                <th className="text-center first-column">
                                    &nbsp;
                                </th>

                                {columns.map(col => (
                                    <th key={col.key} className={`${col.class_th ?? ''} ${visibleColumns.includes(col.key) ? '' : 'd-none'}`.trim()}>
                                        {__(col.label)}
                                        {col.sort && (
                                            <SortControl
                                                name={col.key}
                                                sortable={true}
                                                sort_field={queryParams.sort_field}
                                                sort_direction={queryParams.sort_direction}
                                                sortChanged={sortChanged}
                                            />
                                        )}
                                    </th>
                                ))}
                                <th className="text-center">{ __('acciones') }</th> 
                            </tr>
                        </thead>

                        <FilterRow
                            columns={columns}
                            queryParams={queryParams}
                            visibleColumns={visibleColumns}
                            SearchFieldChanged={SearchFieldChanged}
                            PrependColumns={1}
                        />

                        <tbody>
                            {campaigns.data.map((campaign) => (
                                <tr key={"campaign-"+campaign.id}>
                                    {/* Columna "show" fija */}
                                    <td className="text-center">
                                        <ShowRegisterButton onClick={() => handleShowRegister(campaign)} />
                                    </td>

                                    {columns.map(col => (
                                        <td key={col.key} className={`${col.class_td ?? ''} ${visibleColumns.includes(col.key) ? '' : 'd-none'}`.trim()}>
                                            {col.key === 'name' && !permissions?.['marketing-campaigns.edit']
                                                ? campaign.name
                                                : renderCellContent(campaign[col.key], col, campaign)}
                                        </td>
                                    ))}

                                    {/* Acciones */}
                                    <td className="text-end">
                                        {/* Estado */}
                                        {permissions?.['marketing-campaigns.edit'] && (
                                            <OverlayTrigger
                                                key={"status-"+campaign.id}
                                                placement="top"
                                                overlay={<Tooltip className="ttp-top">{ campaign.status == 1 ? __('campanya_activa') : __('campanya_inactiva') }</Tooltip>}
                                            >
                                                <StatusButton 
                                                    status={campaign.status} 
                                                    id={campaign.id} 
                                                    updateRoute='marketing-campaigns.status'
                                                    reloadUrl={route('marketing-campaigns.index')}
  													reloadResource="marketing-campaigns"
                                                />
                                            </OverlayTrigger>
                                        )}

                                        {/* Editar */}
                                        {permissions?.['marketing-campaigns.edit'] && (
                                            <OverlayTrigger
                                                key={"edit-"+campaign.id}
                                                placement="top"
                                                overlay={<Tooltip className="ttp-top">{ __('editar') }</Tooltip>}
                                            >
                                                <Link href={route('marketing-campaigns.edit', campaign.id)} className="btn btn-sm btn-info ms-1">
                                                    <i className="la la-edit"></i>
                                                </Link>
                                            </OverlayTrigger>
                                        )}

                                        {/* Eliminar */}
                                        {permissions?.['marketing-campaigns.destroy'] && (
                                            <OverlayTrigger
                                                key={"delete-"+campaign.id}
                                                placement="top"
                                                overlay={<Tooltip className="ttp-top">{ __('eliminar') }</Tooltip>}
                                            >
                                                <span>
                                                    <button
                                                        type="button"
                                                        className="btn btn-sm btn-danger ms-1"
                                                        onClick={() => handleDelete(campaign.id)}
                                                    >
                                                        <i className="la la-trash"></i>
                                                    </button>
                                                </span>
                                            </OverlayTrigger>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                </div>

                <ShowRegister
                    id={showId}
                    open={showPanelOpen}
                    onClose={handleCloseShowPanel}
                    routeName="marketing-campaigns.show"        // tu ruta JSON
                    title={__('campanya')}         // o lo que quieras
                    ViewComponent={MarketingCampaignShowView}
                />

                <Pagination 
                    links={campaigns.meta.links} 
                    totalRecords={campaigns.meta.total} 
                    currentPage={campaigns.meta.current_page} 
                    perPage={campaigns.meta.per_page}
                    onPageChange={(page) => {
                        router.get(route("marketing-campaigns.index"), {
                            ...queryParams,
                            page,
                            per_page: perPage,
                            sort_field: sortParams.sort_field,
                            sort_direction: sortParams.sort_direction,
                        }, { preserveState: true });
                    }}
                />
            </div>
        </AdminAuthenticatedLayout>
    );
}