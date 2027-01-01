import React from 'react';
import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/Hooks/useTranslation';
import { useCompanyNotes } from './useCompanyNotes';
import { useCompanyNoteActions } from './useCompanyNoteActions';
import CompanyNoteCard from './CompanyNoteCard';

export default function CompanyNotes({ companyId, refreshKey }) {
    const { auth, sessionData } = usePage().props;
    const active = sessionData?.currentCompany;
    const context = JSON.stringify([active?.id ?? active, companyId, auth?.user?.id]);

    return <CompanyNotesPanel key={context} companyId={companyId} refreshKey={refreshKey} />;
}

function CompanyNotesPanel({ companyId, refreshKey }) {
    const __ = useTranslation();
    const {
        notes, setNotes, error, setError, loading, hasMore,
        search, setSearch, scrollContainerRef, loaderRef,
    } = useCompanyNotes(companyId, refreshKey);
    const actions = useCompanyNoteActions(setNotes, setError);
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
                className="company-notes-scroll border rounded"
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
                        {__('notas_no_mas') || 'No hay notas para esta empresa.'}
                    </p>
                )}

                {notes.map((note) => (
                    <CompanyNoteCard key={note.id} note={note} actions={actions} />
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
