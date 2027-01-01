import React from 'react';
import DatePickerToForm from '@/Components/DatePickerToForm';
import TextInput from '@/Components/TextInput';
import Textarea from '@/Components/Textarea';
import { useTranslation } from '@/Hooks/useTranslation';

export default function CompanyNoteCard({ note, actions }) {
    const __ = useTranslation();
    const {
        editingReminderId, setEditingReminderId, savingReminderId, handleReminderChange,
        editingRelevanceId, setEditingRelevanceId, savingRelevanceId, handleRelevanceChange,
        editingNoteId, editForm, savingEditId, startEditing, cancelEditing, handleEditChange, saveEdit,
        savingPinId, handleTogglePin, savingArchiveId, handleArchive, deletingId, handleDelete,
    } = actions;

    const relevanceColor = (relevance) => {
        switch (Number(relevance)) {
            case 1: return '#0d6efd'; // baja
            case 2: return '#0dcaf0';
            case 3: return '#ffc107';
            case 4: return '#fd7e14';
            case 5: return '#dc3545'; // alta
            default: return '#6c757d';
        }
    };

    // 🔹 Opciones de relevancia (las mismas 1..5)
    const relevanceOptions = [
        { value: 1, label: __('baja') },
        { value: 2, label: __('media_baja') },
        { value: 3, label: __('media') },
        { value: 4, label: __('media_alta') },
        { value: 5, label: __('alta') },
    ];

    return (
        <div className="card mb-3 shadow-sm">
            <div className="card-header d-flex justify-content-between align-items-center">
                <div className="d-flex align-items-center flex-grow-1">
                    {/* 🔹 Flag clicable para cambiar relevancia */}
                    <span
                        className="me-2"
                        style={{
                            fontSize: '1.1rem',
                            color: relevanceColor(note.relevance),
                            cursor: savingRelevanceId === note.id ? 'default' : 'pointer',
                        }}
                        title={__('cambiar_relevancia') || 'Cambiar relevancia'}
                        onClick={() => {
                            if (savingRelevanceId === note.id) return;
                            setEditingRelevanceId(
                                editingRelevanceId === note.id ? null : note.id
                            );
                        }}
                    >
                        ⚑
                    </span>

                    {editingNoteId === note.id ? (
                        <div className="flex-grow-1">
                            <TextInput
                                value={editForm.title}
                                onChange={(e) =>
                                    handleEditChange('title', e.target.value)
                                }
                                placeholder={__('nota_titulo_placeholder') || 'Título de la nota'}
                            />
                        </div>
                    ) : (
                        <strong>
                            {note.title || __('nota_sin_titulo') || 'Nota'}
                        </strong>
                    )}
                </div>

                <small className="text-muted ms-2 text-nowrap">
                    {note.created_at_formatted}
                </small>

                {note.is_pinned && (
                    <span className="badge bg-warning text-dark ms-2">
                        {__('fijada') || 'Fijada'}
                    </span>
                )}
            </div>

            {/* 🔹 Selector inline de relevancia */}
            {editingRelevanceId === note.id && (
                <div className="px-3 pt-2">
                    <div className="btn-group btn-group-sm" role="group">
                        {relevanceOptions.map((opt) => (
                            <button
                                key={opt.value}
                                type="button"
                                className={
                                    'btn btn-sm ' +
                                    (Number(note.relevance) === Number(opt.value)
                                        ? 'btn-primary'
                                        : 'btn-outline-secondary')
                                }
                                onClick={() =>
                                    handleRelevanceChange(note, opt.value)
                                }
                                disabled={savingRelevanceId === note.id}
                            >
                                <span
                                    className="me-1"
                                    style={{
                                        color: relevanceColor(opt.value),
                                        fontSize: '1rem',
                                    }}
                                >
                                    ⚑
                                </span>
                                {opt.label}
                            </button>
                        ))}
                    </div>
                </div>
            )}

            <div className="card-body">
                {editingNoteId === note.id ? (
                    <div className="mb-2">
                        <Textarea
                            value={editForm.body}
                            onChange={(e) =>
                                handleEditChange('body', e.target.value)
                            }
                            wysiwyg={true}
                            rows={6}
                        />
                    </div>
                ) : note.body ? (
                    <div
                        className="mb-2"
                        dangerouslySetInnerHTML={{ __html: note.body }}
                    />
                ) : (
                    <p className="text-muted fst-italic mb-2">
                        {__('nota_sin_contenido') || 'Nota sin contenido.'}
                    </p>
                )}

                {/* Autor / user_id */}
                <div className="small text-muted">
                    <span>
                        {__('autor') || 'Autor'}:{' '}
                        <strong>
                            {
                                note.user?.name
                                || note.owner?.name
                                || note.user_name
                                || (note.user_id ? `ID: ${note.user_id}` : __('desconocido') || 'Desconocido')
                            }
                        </strong>
                    </span>

                    {note.remind_at_formatted && (
                        <>
                            <span className="mx-2">·</span>
                            <span>
                                {__('recordar_en_fecha') || 'Recordar en'}:{' '}
                                <strong>{note.remind_at_formatted}</strong>
                            </span>
                        </>
                    )}
                </div>

                {note.tags && note.tags.length > 0 && (
                    <div className="mt-2">
                        {note.tags.map((tag) => (
                            <span
                                key={tag}
                                className="badge bg-light text-dark me-1"
                            >
                                {tag}
                            </span>
                        ))}
                    </div>
                )}
            </div>

            <div className="card-footer d-flex justify-content-end gap-2">
                <div className="me-auto">
                    {editingReminderId === note.id && (
                        <div style={{ maxWidth: '260px' }}>
                            <DatePickerToForm
                                name="remind_at"
                                selected={note.remind_at}
                                onChange={(_, date) => handleReminderChange(note, date)}
                                dateFormat="dd/MM/yyyy"
                                required={false}
                                addon={true}
                                minDate={new Date()}
                                maxDate={null}
                                disabled={savingReminderId === note.id}
                            />
                        </div>
                    )}
                </div>

                <button
                    type="button"
                    className="btn btn-sm btn-outline-secondary"
                    onClick={() =>
                        setEditingReminderId(
                            editingReminderId === note.id ? null : note.id
                        )
                    }
                    disabled={savingReminderId === note.id || savingEditId === note.id}
                >
                    <i className="la la-clock me-1" />
                    {note.remind_at_formatted
                        ? note.remind_at_formatted
                        : __('recordatorio') || 'Recordatorio'}
                </button>

                {editingNoteId === note.id ? (
                    <>
                        <button
                            type="button"
                            className="btn btn-sm btn-outline-secondary"
                            onClick={cancelEditing}
                            disabled={savingEditId === note.id}
                        >
                            {__('cancelar') || 'Cancelar'}
                        </button>
                        <button
                            type="button"
                            className="btn btn-sm btn-primary"
                            onClick={() => saveEdit(note)}
                            disabled={savingEditId === note.id}
                        >
                            {savingEditId === note.id && (
                                <span
                                    className="spinner-border spinner-border-sm me-1"
                                    role="status"
                                />
                            )}
                            {__('guardar') || 'Guardar'}
                        </button>
                    </>
                ) : (
                    <>
                        <button
                            type="button"
                            className={
                                'btn btn-sm ' +
                                (note.is_pinned
                                    ? 'btn-warning'
                                    : 'btn-outline-warning')
                            }
                            onClick={() => handleTogglePin(note)}
                            disabled={savingPinId === note.id}
                        >
                            {savingPinId === note.id && (
                                <span
                                    className="spinner-border spinner-border-sm me-1"
                                    role="status"
                                />
                            )}
                            <i className="la la-thumbtack me-1" />
                            {note.is_pinned
                                ? __('desfijar') || 'Desfijar'
                                : __('fijar') || 'Fijar'}
                        </button>

                        <button
                            type="button"
                            className="btn btn-sm btn-outline-primary"
                            onClick={() => startEditing(note)}
                        >
                            <i className="la la-edit me-1" />
                            {__('editar') || 'Editar'}
                        </button>

                        <button
                            type="button"
                            className="btn btn-sm btn-outline-secondary"
                            onClick={() => handleArchive(note)}
                            disabled={
                                savingArchiveId === note.id ||
                                deletingId === note.id ||
                                savingEditId === note.id
                            }
                        >
                            {savingArchiveId === note.id && (
                                <span
                                    className="spinner-border spinner-border-sm me-1"
                                    role="status"
                                />
                            )}
                            <i className="la la-archive me-1" />
                            {__('archivar') || 'Archivar'}
                        </button>

                        <button
                            type="button"
                            className="btn btn-sm btn-outline-danger"
                            onClick={() => handleDelete(note)}
                            disabled={deletingId === note.id || savingEditId === note.id}
                        >
                            {deletingId === note.id && (
                                <span
                                    className="spinner-border spinner-border-sm me-1"
                                    role="status"
                                />
                            )}
                            <i className="la la-trash me-1" />
                            {__('eliminar') || 'Eliminar'}
                        </button>
                    </>
                )}
            </div>
        </div>
    );
}
