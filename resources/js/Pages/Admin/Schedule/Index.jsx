import AdminAuthenticatedLayout from '@/Layouts/Admin/AdminAuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';
import React, { useState, useEffect, useCallback } from 'react';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';
import axios from 'axios';

// FullCalendar locales
import esLocale from '@fullcalendar/core/locales/es';
import caLocale from '@fullcalendar/core/locales/ca';
import enLocale from '@fullcalendar/core/locales/en-gb';

// Components
import PrimaryButton from '@/Components/PrimaryButton';
import ReusableModal from '@/Components/modals/ModalTemplate';

// Hooks
import { useTranslation } from '@/Hooks/useTranslation';
import { useCompanySession } from '@/Hooks/useCompanySession';
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useScheduleSelection } from './useScheduleSelection';
import { useScheduleEvents } from './useScheduleEvents';

import { useScheduleModals } from './useScheduleModals';
import ScheduleSidebar from './Partials/ScheduleSidebar';
import ScheduleModals from './Partials/ScheduleModals';
import ScheduleNavigation from './Partials/ScheduleNavigation';

export default function Index({ 
    title, 
    subtitle, 
    module, 
    slug, 
    schedules = [],
    permissions = []
}) {
    const __ = useTranslation();
    const { currentCompany } = useCompanySession();
    const { showConfirm } = useSweetAlert();
    const page = usePage();
    const auth = page?.props?.auth || {};
    const userId = auth?.user?.id;
    const locale = page?.props?.locale || 'es';
    
    // Mapeo de locales para FullCalendar
    const calendarLocales = {
        'es': esLocale,
        'ca': caLocale,
        'en': enLocale,
    };
    const calendarLocale = calendarLocales[locale] || esLocale;
    const labels = calendarLocale.code === 'ca' ? calendarLocale.buttonText : {
        today: __('hoy'),
        month: __('mes'),
        week: __('semana'),
        day: __('dia'),
        list: __('lista'),
    };

    // Estados
    const [calendarApi, setCalendarApi] = useState(null);
    const { selectionKey, selectedScheduleIds, toggleSchedule } = useScheduleSelection(currentCompany?.id, userId, schedules);
    const { events, loading, currentDateRange, refreshEvents, handleDatesSet } =
        useScheduleEvents(selectionKey, selectedScheduleIds);

    const { modal, openSchedule, manageUsers, deleteSchedule, newEvent, editEvent, closeModal, saved } =
        useScheduleModals({ selectionKey, schedules, selectedScheduleIds, refreshEvents });

    // --- Google Calendar Integration (modal + toggle) ---
    const [showGoogleCalendarModal, setShowGoogleCalendarModal] = useState(false);
    const [googleCalendarLoading, setGoogleCalendarLoading] = useState(false);
    const [syncIncomplete, setSyncIncomplete] = useState(false);
    const [googleCalendarSyncLoading, setGoogleCalendarSyncLoading] = useState(false);
    const [googleCalendarConnected, setGoogleCalendarConnected] = useState(false);
    const [googleCalendarEmail, setGoogleCalendarEmail] = useState('');
    const [googleCalendarLastSync, setGoogleCalendarLastSync] = useState(null);

    const isGmailAddress = (email) => {
        if (!email) return false;
        const e = String(email).toLowerCase().trim();
        return e.endsWith('@gmail.com') || e.endsWith('@googlemail.com');
    };

    const getDefaultGoogleEmail = () => {
        const userEmail = auth?.user?.email || '';
        return isGmailAddress(userEmail) ? userEmail : '';
    };

    // Cargar estado de conexión (GET) - no recibe user_id (siempre el usuario en sesión)
    const fetchGoogleCalendarStatus = useCallback(async () => {
        setGoogleCalendarLoading(true);
        try {
            // Si ya tienes estos nombres de rutas, perfecto. Si no, ajusta.
            const url = (typeof route === 'function')
                ? route('admin.integrations.google.status')
                : '/admin/integrations/google/status';

            const res = await axios.get(url);
            const data = res?.data || {};

            setGoogleCalendarConnected(!!data.connected);
            setGoogleCalendarEmail(data.email || getDefaultGoogleEmail());
            setGoogleCalendarLastSync(data.last_synced_at || null);
        } catch (e) {
            // Si el endpoint no existe aún (404), asumimos "no conectado"
            setGoogleCalendarConnected(false);
            setGoogleCalendarEmail(getDefaultGoogleEmail());
            setGoogleCalendarLastSync(null);
        } finally {
            setGoogleCalendarLoading(false);
        }
    }, [auth?.user?.email]);

    useEffect(() => {
        fetchGoogleCalendarStatus();
    }, [fetchGoogleCalendarStatus, currentCompany?.id]);

    // Abrir modal de conexión a Google Calendar
    const handleConnectGoogleCalendar = async () => {
        setSyncIncomplete(false);
        setShowGoogleCalendarModal(true);
        await fetchGoogleCalendarStatus();
    };

    const closeGoogleCalendarModal = () => {
        setShowGoogleCalendarModal(false);
    };

    // Acción conectar: redirige al OAuth (sin params de usuario)
    const doGoogleConnect = () => {
        const url = (typeof route === 'function')
            ? route('admin.integrations.google.connect')
            : '/admin/integrations/google/connect';

        window.location.href = url;
    };

    // Acción desconectar: POST/DELETE (sin params de usuario)
    const doGoogleDisconnect = () => {
        showConfirm({
            title: __('google_desconectar') || 'Desconectar Google Calendar',
            text: __('google_desconectar_confirm') || 'Se desactivará la conexión de tu usuario con Google Calendar.',
            icon: 'warning',
            onConfirm: async () => {
                setGoogleCalendarLoading(true);
                try {
                    const url = (typeof route === 'function')
                        ? route('admin.integrations.google.disconnect')
                        : '/admin/integrations/google/disconnect';

                    // POST por compatibilidad CSRF y porque es “acción”
                    await axios.post(url);

                    setGoogleCalendarConnected(false);
                    setGoogleCalendarLastSync(null);
                } catch (e) {
                    console.error('Schedule: error al desconectar Google Calendar');
                } finally {
                    setGoogleCalendarLoading(false);
                }
            },
        });
    };

    // Toggle (lo usa tanto el modal como el botón del header)
    const toggleGoogleCalendarConnection = () => {
        if (googleCalendarConnected) {
            doGoogleDisconnect();
        } else {
            doGoogleConnect();
        }
    };

    // Sincronizar ahora con Google Calendar
    const doGoogleSync = useCallback(async () => {
        if (!googleCalendarConnected) return;
        const url = (typeof route === 'function')
            ? route('admin.integrations.google.sync')
            : '/admin/integrations/google/sync';
        setSyncIncomplete(false);
        setGoogleCalendarSyncLoading(true);
        try {
            await axios.post(url);
            await fetchGoogleCalendarStatus();
            if (calendarApi?.view?.activeStart && calendarApi?.view?.activeEnd) {
                refreshEvents();
            }
        } catch (e) {
            setSyncIncomplete(true);
        } finally {
            setGoogleCalendarSyncLoading(false);
        }
    }, [googleCalendarConnected, calendarApi, fetchGoogleCalendarStatus, refreshEvents]);

    const actions = [];
    if (permissions?.['schedules.create']) {
        actions.push({
            text: __('agenda_nueva'),
            icon: 'la-plus',
            url: '',
            modal: true,
            onClick: () => openSchedule(null)
        });
    }

    actions.push({
        text: googleCalendarConnected ? (__('google_desconectar') || 'Google: desconectar') : (__('google_conectar') || 'Google: conectar'),
        icon: googleCalendarConnected ? 'la-unlink' : 'la-google',
        url: '',
        modal: true,
        onClick: handleConnectGoogleCalendar
    });

    return (
        <AdminAuthenticatedLayout
            user={auth?.user}
            title={title}
            subtitle={subtitle}
            actions={actions}
        >
            <Head title={title} />

            <div className="contents">
                <div className="row pt-2">
                    <ScheduleSidebar
                        schedules={schedules}
                        userId={userId}
                        permissions={permissions}
                        selectedScheduleIds={selectedScheduleIds}
                        toggleSchedule={toggleSchedule}
                        onEdit={openSchedule}
                        onManageUsers={manageUsers}
                        onDelete={deleteSchedule}
                    />

                    {/* Calendario principal */}
                    <div className="col-md-9">
                        <div className="card">
                            <ScheduleNavigation
                                calendarApi={calendarApi}
                                range={currentDateRange}
                                calendarLocale={calendarLocale}
                                labels={labels}
                            />
                            <div className="card-body">
                                {loading && (
                                    <div className="text-center py-3">
                                        <div className="spinner-border" role="status">
                                            <span className="visually-hidden">{__('cargando')}</span>
                                        </div>
                                    </div>
                                )}
                                <FullCalendar
                                    plugins={[dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin]}
                                    initialView="dayGridMonth"
                                    headerToolbar={false}
                                    height="auto"
                                    events={events}
                                    editable={false}
                                    selectable={true}
                                    selectMirror={true}
                                    dayMaxEvents={true}
                                    weekends={true}
                                    locale={calendarLocale}
                                    buttonText={labels}
                                    select={newEvent}
                                    eventClick={editEvent}
                                    datesSet={handleDatesSet}
                                    ref={(ref) => {
                                        if (ref) {
                                            setCalendarApi(ref.getApi());
                                        }
                                    }}
                                    eventContent={(eventInfo) => {
                                        const color = eventInfo.event.extendedProps?.schedule_color || '#3788d8';
                                        return (
                                            <div style={{ backgroundColor: color, color: 'white', padding: '2px 4px', borderRadius: '3px' }}>
                                                {eventInfo.event.title}
                                            </div>
                                        );
                                    }}
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <ScheduleModals modal={modal} schedules={schedules} onClose={closeModal} onSaved={saved} />

            <ReusableModal
                show={showGoogleCalendarModal}
                onClose={closeGoogleCalendarModal}
                title={__('google_calendar') || 'Google Calendar'}
                cancelText={__('cancelar') || 'Cancelar'}
                onConfirm={toggleGoogleCalendarConnection}
                confirmText={googleCalendarConnected
                    ? (__('google_desconectar') || 'Desconectar')
                    : (__('google_conectar') || 'Conectar a Google')}
                confirmIcon={googleCalendarConnected ? 'la-unlink' : 'la-google'}
                confirmClassName={googleCalendarConnected ? 'btn-danger' : 'btn-primary'}
                confirmLoading={googleCalendarLoading}
                confirmDisabled={googleCalendarSyncLoading}
                footerLeft={googleCalendarConnected ? (
                    <button
                        type="button"
                        className="btn btn-outline-primary btn-sm"
                        onClick={doGoogleSync}
                        disabled={googleCalendarLoading || googleCalendarSyncLoading}
                    >
                        {googleCalendarSyncLoading ? (
                            <>
                                <span className="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" />
                                {__('procesando') || 'Procesando'}
                            </>
                        ) : (
                            <>
                                <i className="la la-sync me-1" />
                                {__('sincronizar_ahora') || 'Sincronizar ahora'}
                            </>
                        )}
                    </button>
                ) : null}
            >
                <div className="mb-3">
                    <div className={`alert ${googleCalendarConnected ? 'alert-success' : 'alert-secondary'} mb-2 mx-0`}>
                        <i className={`la ${googleCalendarConnected ? 'la-check-circle' : 'la-info-circle'}`}></i>{' '}
                        {googleCalendarConnected
                            ? (__('google_conectado') || 'Conectado con Google Calendar')
                            : (__('google_no_conectado') || 'No hay conexión activa con Google Calendar')}
                    </div>

                    {syncIncomplete && (
                        <div className="alert alert-warning mx-0" role="alert">
                            {__('google_sync_incomplete')}
                        </div>
                    )}
                    {googleCalendarLastSync && (
                        <div className="text-muted small">
                            {__('ultima_sync') || 'Última sincronización'}: {googleCalendarLastSync}
                        </div>
                    )}
                </div>

                <div className="mb-3">
                    <label className="form-label">{__('email') || 'Email'}</label>
                    <input
                        type="email"
                        className="form-control"
                        value={googleCalendarEmail}
                        onChange={(e) => setGoogleCalendarEmail(e.target.value)}
                        placeholder={__('email_google_placeholder') || 'tuemail@gmail.com'}
                        // Si es el email del usuario y es Gmail, lo dejamos bloqueado por comodidad y coherencia.
                        // Si no es Gmail, permitimos escribir (solo informativo; Google OAuth mandará lo que el usuario use).
                        disabled={isGmailAddress(auth?.user?.email)}
                    />
                    <div className="form-text">
                        {isGmailAddress(auth?.user?.email)
                            ? (__('email_autocompletado_gmail') || 'Se usa el email Gmail de tu usuario.')
                            : (__('email_google_info') || 'Este campo es informativo: Google te pedirá iniciar sesión para autorizar la conexión.')}
                    </div>
                </div>
            </ReusableModal>
        </AdminAuthenticatedLayout>
    );
}
