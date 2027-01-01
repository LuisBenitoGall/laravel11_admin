import { useState } from 'react';
import axios from 'axios';
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useTranslation } from '@/Hooks/useTranslation';
import { toLocalYmd } from '@/Utils/dateHelpers';
import { sortNotes } from './useNotes';

export function useNoteActions({ routes, errors, deleteFallback, reminderFallback }, setNotes, setError) {
    const __ = useTranslation();
    const { showConfirm } = useSweetAlert();
    const [editingReminderId, setEditingReminderId] = useState(null);
    const [savingReminderId, setSavingReminderId] = useState(null);

    const [editingNoteId, setEditingNoteId] = useState(null);
    const [editForm, setEditForm] = useState({ title: '', body: '' });
    const [savingEditId, setSavingEditId] = useState(null);
    const [editingRelevanceId, setEditingRelevanceId] = useState(null);
    const [savingRelevanceId, setSavingRelevanceId] = useState(null);
    const [savingPinId, setSavingPinId] = useState(null);
    const [savingArchiveId, setSavingArchiveId] = useState(null);

    // Eliminar
    const [deletingId, setDeletingId] = useState(null);

    const handleDelete = (note) => {
        showConfirm({
            title: __('nota_eliminar') || 'Eliminar nota',
            text: __('nota_eliminar_confirm') || '¿Seguro que quieres eliminar esta nota?',
            icon: 'warning',
            onConfirm: async () => {
                setDeletingId(note.id);
                setError(null);

                try {
                    await axios.delete(route(routes.destroy, note.id));

                    setNotes((prev) => prev.filter((n) => n.id !== note.id));

                    if (editingNoteId === note.id) {
                        cancelEditing();
                    }
                    if (editingReminderId === note.id) {
                        setEditingReminderId(null);
                    }
                } catch (e) {
                    console.error(routes.destroy);
                    setError(
                        __(errors.destroy) ||
                        deleteFallback
                    );
                } finally {
                    setDeletingId(null);
                }
            },
        });
    };

    //Fecha recordatorio:
    const handleReminderChange = async (note, date) => {
        const newDate = toLocalYmd(date); // 'YYYY-MM-DD' o null

        setSavingReminderId(note.id);
        setError(null);

        try {
            const response = await axios.put(
                route(routes.reminder, note.id),
                {
                    remind_at: newDate,
                }
            );

            const updated = response.data?.data || null;

            if (updated) {
                setNotes(prev =>
                    prev.map((n) =>
                        n.id === note.id
                            ? {
                                ...n,
                                remind_at: updated.remind_at,
                                remind_at_formatted: updated.remind_at_formatted,
                            }
                            : n
                    )
                );
            }

            setEditingReminderId(null);
        } catch (e) {
            console.error(routes.reminder);
            setError(__(errors.reminder) || reminderFallback);
        } finally {
            setSavingReminderId(null);
        }
    };

    // 🔹 Cambio de relevancia
    const handleRelevanceChange = async (note, value) => {
        setSavingRelevanceId(note.id);
        setError(null);

        try {
            const response = await axios.put(
                route(routes.relevance, note.id),
                {
                    relevance: value,
                }
            );

            const updated = response.data?.data || null;

            if (updated) {
                setNotes((prev) =>
                    prev.map((n) =>
                        n.id === note.id
                            ? {
                                ...n,
                                relevance: updated.relevance,
                            }
                            : n
                    )
                );
            }
            setEditingRelevanceId(null);
        } catch (e) {
            console.error(routes.relevance);
            setError(
                __(errors.relevance) ||
                'Error actualizando la relevancia.'
            );
        } finally {
            setSavingRelevanceId(null);
        }
    };

    // Notas fijadas
    const handleTogglePin = async (note) => {
        setSavingPinId(note.id);
        setError(null);

        try {
            const response = await axios.put(
                route(routes.pin, note.id)
            );

            const updated = response.data?.data || null;

            if (updated) {
                setNotes((prev) =>
                    sortNotes(
                        prev.map((n) =>
                            n.id === note.id
                                ? { ...n, is_pinned: updated.is_pinned }
                                : n
                        )
                    )
                );
            }
        } catch (e) {
            console.error(routes.pin);
            setError(
                __(errors.pin) ||
                'Error al fijar o desfijar la nota.'
            );
        } finally {
            setSavingPinId(null);
        }
    };

    //Edición nota:
    const startEditing = (note) => {
        setEditingNoteId(note.id);
        setEditForm({
            title: note.title || '',
            body: note.body || '',
        });
    };

    const cancelEditing = () => {
        setEditingNoteId(null);
        setEditForm({ title: '', body: '' });
    };

    const handleEditChange = (field, value) => {
        setEditForm((prev) => ({
            ...prev,
            [field]: value,
        }));
    };

    const saveEdit = async (note) => {
        if (savingEditId) return;

        setSavingEditId(note.id);
        setError(null);

        try {
            const response = await axios.put(
                route(routes.update, note.id),
                {
                    title: editForm.title,
                    body: editForm.body,
                }
            );

            const updated = response.data?.data || null;

            if (updated) {
                setNotes((prev) =>
                    prev.map((n) =>
                        n.id === note.id
                            ? {
                                ...n,
                                title: updated.title,
                                body: updated.body,
                                created_at: updated.created_at,
                                created_at_formatted: updated.created_at_formatted,
                            }
                            : n
                    )
                );
            }

            cancelEditing();
        } catch (e) {
            console.error(routes.update);
            setError(
                __(errors.update) ||
                'Error actualizando la nota.'
            );
        } finally {
            setSavingEditId(null);
        }
    };

    //Archivar nota:
    const handleArchive = (note) => {
        showConfirm({
            title: __('nota_archivar') || 'Archivar nota',
            text:
                __('nota_archivar_confirm') ||
                'La nota se archivará y dejará de mostrarse aquí, pero no se eliminará.',
            icon: 'warning',
            onConfirm: async () => {
                setSavingArchiveId(note.id);
                setError(null);

                try {
                    await axios.put(
                        route(routes.archive, note.id),
                        { archive: true }
                    );

                    // Como esta vista solo muestra activas, la quitamos del listado
                    setNotes((prev) => prev.filter((n) => n.id !== note.id));

                    if (editingNoteId === note.id) {
                        cancelEditing();
                    }
                    if (editingReminderId === note.id) {
                        setEditingReminderId(null);
                    }
                    if (editingRelevanceId === note.id) {
                        setEditingRelevanceId(null);
                    }
                } catch (e) {
                    console.error(routes.archive);
                    setError(
                        __(errors.archive) ||
                            'Error archivando la nota.'
                    );
                } finally {
                    setSavingArchiveId(null);
                }
            },
        });
    };

    return {
        editingReminderId, setEditingReminderId, savingReminderId, handleReminderChange,
        editingRelevanceId, setEditingRelevanceId, savingRelevanceId, handleRelevanceChange,
        editingNoteId, editForm, savingEditId, startEditing, cancelEditing, handleEditChange, saveEdit,
        savingPinId, handleTogglePin, savingArchiveId, handleArchive, deletingId, handleDelete,
    };
}
