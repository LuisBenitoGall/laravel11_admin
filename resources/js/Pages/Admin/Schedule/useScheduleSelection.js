import { useEffect, useMemo, useState } from 'react';

function readSelection(key) {
    try {
        const ids = JSON.parse(localStorage.getItem(key));
        return Array.isArray(ids) ? ids : [];
    } catch {
        return [];
    }
}

export function useScheduleSelection(companyId, userId, schedules) {
    const selectionKey = companyId && userId ? `schedule_selection_${companyId}_${userId}` : null;
    const [selection, setSelection] = useState(null);

    useEffect(() => {
        setSelection(selectionKey ? { key: selectionKey, ids: readSelection(selectionKey) } : null);
    }, [selectionKey]);

    const selectedScheduleIds = useMemo(() => {
        if (!selectionKey || selection?.key !== selectionKey) return [];
        const visible = new Set(schedules.map(schedule => schedule.id));
        return [...new Set(selection.ids)].filter(id => visible.has(id));
    }, [selection, selectionKey, schedules]);

    useEffect(() => {
        // Esperar a leer esta clave antes de escribir en ella.
        if (!selectionKey || selection?.key !== selectionKey) return;
        if (selection.ids.length !== selectedScheduleIds.length) {
            setSelection({ key: selectionKey, ids: selectedScheduleIds });
        }
        try {
            localStorage.setItem(selectionKey, JSON.stringify(selectedScheduleIds));
        } catch {
            // Si el navegador bloquea el almacenamiento, conservar la selección en memoria.
        }
    }, [selectionKey, selection, selectedScheduleIds]);

    const toggleSchedule = id => {
        if (!selectionKey) return;
        setSelection(previous => {
            const ids = previous?.key === selectionKey ? previous.ids : [];
            return { key: selectionKey, ids: ids.includes(id) ? ids.filter(item => item !== id) : [...ids, id] };
        });
    };

    return { selectionKey, selectedScheduleIds, toggleSchedule };
}
