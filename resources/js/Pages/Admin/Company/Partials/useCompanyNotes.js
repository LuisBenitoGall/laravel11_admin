import { useCallback, useEffect, useRef, useState } from 'react';
import axios from 'axios';
import { useTranslation } from '@/Hooks/useTranslation';

export function sortNotes(items) {
    return [...items].sort((a, b) => {
        const pinned = Number(b.is_pinned) - Number(a.is_pinned);
        if (pinned !== 0) return pinned;

        const left = a.created_at || '';
        const right = b.created_at || '';
        if (left < right) return 1;
        if (left > right) return -1;
        return 0;
    });
}

function mergePage(previous, incoming) {
    // Si una nota cambia de página, mantener su posición de llegada en empates.
    const byId = new Map(previous.map(note => [note.id, note]));
    for (const note of incoming) byId.set(note.id, note);
    return sortNotes(byId.values());
}

export function useCompanyNotes(companyId, refreshKey) {
    const __ = useTranslation();
    const message = __('error_cargando_notas_empresa');
    const loadError = message === 'error_cargando_notas_empresa' ? __('data_error') : message;
    const [notes, setNotes] = useState([]);
    const [page, setPage] = useState(0);
    const [lastPage, setLastPage] = useState(0);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [search, setSearch] = useState('');
    const [term, setTerm] = useState('');
    const scrollContainerRef = useRef(null);
    const loaderRef = useRef(null);
    const pending = useRef(null);
    const hasMore = page < lastPage;

    useEffect(() => {
        const timer = setTimeout(() => setTerm(search.trim()), 400);
        return () => clearTimeout(timer);
    }, [search]);

    const load = useCallback(async number => {
        if (!companyId || pending.current) return;
        const controller = new AbortController();
        pending.current = controller;
        setLoading(true);
        setError(null);
        try {
            const { data } = await axios.get(route('company-notes.show', companyId), {
                params: { page: number, q: term || null },
                signal: controller.signal,
            });
            if (controller.signal.aborted) return;
            const current = data?.meta?.current_page || number;
            setNotes(previous => mergePage(number === 1 ? [] : previous, data?.data || []));
            setPage(current);
            setLastPage(data?.meta?.last_page || current);
        } catch {
            if (!controller.signal.aborted) setError(loadError);
        } finally {
            if (pending.current === controller) {
                pending.current = null;
                setLoading(false);
            }
        }
    }, [companyId, term, loadError]);

    useEffect(() => {
        setNotes([]);
        setPage(0);
        setLastPage(0);
        load(1);
        return () => {
            pending.current?.abort();
            pending.current = null;
        };
    }, [load, refreshKey]);

    useEffect(() => {
        const root = scrollContainerRef.current;
        const loader = loaderRef.current;
        if (!root || !loader || !hasMore) return;

        // El observador permanece activo tras un fallo. No reintentar por cambiar loading.
        let active = true;
        let visible = false;
        const observer = new IntersectionObserver(entries => {
            if (!active) return;
            for (const entry of entries) {
                if (entry.isIntersecting && !visible) load(page + 1);
                visible = entry.isIntersecting;
            }
        }, { root, threshold: 0.1 });
        observer.observe(loader);
        return () => {
            active = false;
            observer.disconnect();
        };
    }, [hasMore, load, page]);

    return {
        notes, setNotes, error, setError, loading, hasMore,
        search, setSearch, scrollContainerRef, loaderRef,
    };
}
