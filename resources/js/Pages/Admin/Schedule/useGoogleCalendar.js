import { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useGoogleCalendarLabels } from './useGoogleCalendarLabels';

function endpoint(action) {
    return typeof route === 'function'
        ? route(`admin.integrations.google.${action}`)
        : `/admin/integrations/google/${action}`;
}

const initial = {
    show: false, connected: null, email: '', lastSync: null, busy: null, error: null,
};

export function useGoogleCalendar({ context, userEmail, locale, refreshEvents }) {
    const __ = useGoogleCalendarLabels(locale);
    const { showConfirm } = useSweetAlert();
    const [state, setState] = useState(initial);
    const current = useRef(null);
    const model = state.context === context ? state : initial;
    const gmail = /@(gmail|googlemail)\.com$/i.test(userEmail?.trim() || '');
    const defaultEmail = gmail ? userEmail : '';

    function update(changes) {
        setState(previous => ({ ...previous, ...changes }));
    }

    // Al sustituir la operación se invalidan también sus confirmaciones pendientes.
    function begin(busy) {
        current.current?.abort();
        const controller = new AbortController();
        current.current = controller;
        update({ busy, error: null });
        return controller.signal;
    }

    async function readStatus(signal) {
        try {
            const { data } = await axios.get(endpoint('status'), { signal });
            if (signal.aborted) return;
            if (typeof data?.connected !== 'boolean') throw new Error();
            update({
                connected: data.connected,
                email: data.email || defaultEmail,
                lastSync: data.last_synced_at || null,
                busy: null,
            });
        } catch {
            if (!signal.aborted) update({ error: 'google_status_error', busy: null });
        }
    }

    useEffect(() => {
        setState({ ...initial, context, email: defaultEmail });
        if (context) readStatus(begin('status'));
        return () => current.current?.abort();
    }, [context, defaultEmail]);

    function open() {
        update({ show: true });
        if (!model.busy && context) readStatus(begin('status'));
    }

    const uncertain = model.error === 'google_status_error' || model.error === 'google_disconnect_error';
    const blocked = !context || uncertain || model.connected === null || !!model.busy;

    async function sync() {
        if (blocked || !model.connected) return;
        const signal = begin('sync');
        try {
            const { data } = await axios.post(endpoint('sync'), null, { signal });
            if (signal.aborted) return;
            if (data?.success !== true) throw new Error();
            await readStatus(signal);
            if (!signal.aborted) refreshEvents();
        } catch {
            if (!signal.aborted) update({ error: 'google_sync_incomplete', busy: null });
        }
    }

    function toggle() {
        if (blocked) return;
        if (!model.connected) {
            window.location.href = endpoint('connect');
            return;
        }

        const pending = current.current.signal;
        showConfirm({
            title: __('google_desconectar'),
            text: __('google_desconectar_confirm'),
            icon: 'warning',
            onConfirm: async () => {
                if (pending.aborted) return;
                const signal = begin('disconnect');
                try {
                    const { data } = await axios.post(endpoint('disconnect'), null, { signal });
                    if (signal.aborted) return;
                    if (data?.success !== true) throw new Error();
                    update({ connected: false, lastSync: null, busy: null });
                } catch {
                    if (!signal.aborted) update({ error: 'google_disconnect_error', busy: null });
                }
            },
        });
    }

    const action = {
        text: model.connected ? __('google_desconectar') : __('google_conectar'),
        icon: model.connected ? 'la-unlink' : 'la-google',
        url: '',
        modal: true,
        onClick: open,
    };

    return {
        ...model, action, blocked, gmail, sync, toggle, translate: __,
        close: () => update({ show: false }),
        setEmail: email => update({ email }),
    };
}
