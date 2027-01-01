import { useCallback, useEffect, useMemo, useReducer, useState } from 'react';
import axios from 'axios';

export function useScheduleEvents(selectionKey, selectedScheduleIds) {
    const [currentDateRange, setCurrentDateRange] = useState({ type: 'dayGridMonth', start: null, end: null });
    const [revision, refreshEvents] = useReducer(value => value + 1, 0);
    const [result, setResult] = useState(null);
    const handleDatesSet = useCallback(({ start, end, view }) => {
        setCurrentDateRange({ start, end, type: view.type, currentStart: view.currentStart });
    }, []);

    const start = currentDateRange.start?.toISOString();
    const end = currentDateRange.end?.toISOString();
    // Cada consulta tiene identidad propia, incluso al volver al mismo rango tras navegar.
    const query = useMemo(() => {
        if (!selectionKey || !selectedScheduleIds.length || !start || !end) return null;
        return { start, end, schedule_ids: selectedScheduleIds };
    }, [selectionKey, selectedScheduleIds, start, end, revision]);
    useEffect(() => {
        if (!query) {
            setResult(null);
            return;
        }

        const controller = new AbortController();
        const { signal } = controller;
        const load = async () => {
            try {
                const { data } = await axios.get('/admin/schedule-events', {
                    params: query,
                    signal,
                });
                if (!signal.aborted) setResult({ query, events: data || [] });
            } catch {
                if (signal.aborted) return;
                console.error('Error fetching events');
                setResult({ query, events: [] });
            }
        };
        load();
        return () => controller.abort();
    }, [query]);

    const ready = query !== null && result?.query === query;
    return {
        events: ready ? result.events : [],
        loading: query !== null && !ready,
        currentDateRange, refreshEvents, handleDatesSet,
    };
}
