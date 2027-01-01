import React from 'react';
import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/Hooks/useTranslation';
import { useUserNotes } from './useUserNotes';
import { useUserNoteActions } from './useUserNoteActions';
import UserNoteCard from './UserNoteCard';

export default function UserNotes({ userId, refreshKey }) {
    const { auth, sessionData } = usePage().props;
    const active = sessionData?.currentCompany;
    const context = JSON.stringify([active?.id ?? active, userId, auth?.user?.id]);

    return <UserNotesPanel key={context} userId={userId} refreshKey={refreshKey} />;
}

function UserNotesPanel({ userId, refreshKey }) {
    const __ = useTranslation();
    const {
        notes, setNotes, error, setError, loading, hasMore,
        search, setSearch, scrollContainerRef, loaderRef,
    } = useUserNotes(userId, refreshKey);
    const actions = useUserNoteActions(setNotes, setError);
    const isInitialLoading = loading && notes.length === 0;

    return (
        <div className="col-12 gy-2">

            {/* Buscador contextual */}
            <div className="mb-3 d-flex align-items-center gap-2">
                <div className="flex-grow-1">
                    <div className="input-group">
                        <span className="input-group-text">
                            <i className="la la-search" aria-hidden="true" />
                        </span>
                        <input
                            type="text"
                            className="form-control"
                            placeholder={
                                __('notas_filtrar')
                                || 'Buscar en título, texto y etiquetas...'
                            }
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                    </div>
                </div>
                {search && (
                    <button
                        type="button"
                        className="btn btn-outline-secondary btn-sm"
                        onClick={() => setSearch('')}
                    >
                        <i className="la la-times me-1" />
                        {__('limpiar') || 'Limpiar'}
                    </button>
                )}
            </div>

            {/* Contenedor con scroll vertical propio */}
            <div
                ref={scrollContainerRef}
                className="user-notes-scroll border rounded"
                style={{
                    maxHeight: '60vh',
                    overflowY: 'auto',
                    padding: '0.75rem',
                }}
            >
                {error && (
                    <div className="alert alert-danger mx-0">
                        {error}
                    </div>
                )}

                {/* Spinner de carga inicial */}
                {isInitialLoading && (
                    <div className="d-flex justify-content-center py-3">
                        <div className="spinner-border text-secondary" role="status">
                            <span className="visually-hidden">
                                {__('cargando') || 'Cargando...'}
                            </span>
                        </div>
                    </div>
                )}

                {notes.length === 0 && !loading && !error && (
                    <p className="text-center text-warning my-5">
                        {__('notas_no_mas') || 'No hay notas para este usuario.'}
                    </p>
                )}

                {notes.map((note) => (
                    <UserNoteCard key={note.id} note={note} actions={actions} />
                ))}

                {/* Loader para el infinite scroll */}
                <div ref={loaderRef} className="text-center py-2">
                    {loading && notes.length > 0 && (
                        <div className="d-flex justify-content-center">
                            <div
                                className="spinner-border spinner-border-sm text-secondary"
                                role="status"
                            >
                                <span className="visually-hidden">
                                    {__('cargando') || 'Cargando...'}
                                </span>
                            </div>
                        </div>
                    )}
                    {!hasMore && notes.length > 0 && !loading && (
                        <span className="text-muted small">
                            {__('notas_no_mas') || 'No hay más notas.'}
                        </span>
                    )}
                </div>
            </div>
        </div>
    );
}
