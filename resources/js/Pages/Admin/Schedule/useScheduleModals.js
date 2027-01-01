import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useTranslation } from '@/Hooks/useTranslation';

function reloadSchedules() {
    router.reload({ only: ['schedules'] });
}

export function useScheduleModals({ selectionKey, schedules, selectedScheduleIds, refreshEvents }) {
    const __ = useTranslation();
    const { showConfirm } = useSweetAlert();
    const [active, setActive] = useState(null);
    const modal = active?.context === selectionKey ? active : null;

    useEffect(() => {
        setActive(null);
    }, [selectionKey]);

    const open = data => setActive({ ...data, context: selectionKey });
    const closeModal = () => setActive(current => current === modal ? null : current);
    const saved = () => {
        closeModal();
        if (modal.type === 'event') refreshEvents();
        else reloadSchedules();
    };

    const newEvent = ({ start, end, allDay }) => {
        if (!schedules.length) {
            showConfirm({
                title: __('error'),
                text: __('debes_crear_agenda_antes_eventos'),
                icon: 'warning',
                onConfirm: () => {},
            });
            return;
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (start < today) {
            showConfirm({
                title: __('error'),
                text: __('evento_prohibido_fecha_pasada'),
                icon: 'error',
                onConfirm: () => {},
            });
            return;
        }

        open({
            type: 'event',
            interval: { start, end, allDay },
            scheduleId: selectedScheduleIds.length === 1 ? selectedScheduleIds[0] : null,
        });
    };

    const editEvent = ({ event }) => {
        open({
            type: 'event',
            scheduleId: event.extendedProps.schedule_id,
            interval: { start: event.start, end: event.end, allDay: event.allDay },
            event: {
                id: event.id,
                title: event.title,
                description: event.extendedProps.description || '',
                location: event.extendedProps.location || '',
            },
        });
    };

    const deleteSchedule = schedule => {
        showConfirm({
            title: __('agenda_eliminar'),
            text: __('agenda_eliminar_confirm', { name: schedule.name })
                || __('seguro_eliminar_agenda', { name: schedule.name })
                || __('seguro_eliminar_agenda') || `${__('seguro_eliminar')} "${schedule.name}"?`,
            icon: 'warning',
            onConfirm: () => router.delete(route('schedules.destroy', schedule.id), {
                preserveScroll: true,
                onSuccess: reloadSchedules,
            }),
        });
    };

    return {
        modal, closeModal, saved, newEvent, editEvent, deleteSchedule,
        openSchedule: schedule => open({ type: 'schedule', schedule }),
        manageUsers: schedule => open({ type: 'users', schedule }),
    };
}
