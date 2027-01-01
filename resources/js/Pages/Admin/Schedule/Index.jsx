import AdminAuthenticatedLayout from '@/Layouts/Admin/AdminAuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';
import React, { useState } from 'react';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

// FullCalendar locales
import esLocale from '@fullcalendar/core/locales/es';
import caLocale from '@fullcalendar/core/locales/ca';
import enLocale from '@fullcalendar/core/locales/en-gb';

// Hooks
import { useTranslation } from '@/Hooks/useTranslation';
import { useCompanySession } from '@/Hooks/useCompanySession';
import { useGoogleCalendar } from './useGoogleCalendar';
import GoogleCalendarModal from './Partials/GoogleCalendarModal';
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

    const googleCalendar = useGoogleCalendar({
        context: selectionKey, userEmail: auth?.user?.email, locale, refreshEvents,
    });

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

    actions.push(googleCalendar.action);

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
            <GoogleCalendarModal calendar={googleCalendar} />
        </AdminAuthenticatedLayout>
    );
}
