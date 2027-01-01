import { useState } from 'react';
import axios from 'axios';
import { useSweetAlert } from '@/Hooks/useSweetAlert';
import { useTranslation } from '@/Hooks/useTranslation';
import { toLocalYmd } from '@/Utils/dateHelpers';
import { sortNotes } from './useCompanyNotes';

export function useCompanyNoteActions(setNotes, setError) {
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
                    await axios.delete(route('company-notes.destroy', note.id));

                    setNotes((prev) => prev.filter((n) => n.id !== note.id));

                    if (editingNoteId === note.id) {
                        cancelEditing();
                    }
                    if (editingReminderId === note.id) {
                        setEditingReminderId(null);
                    }
                } catch (e) {
                    console.error('Error eliminando nota de empresa');
                    setError(
                        __('error_eliminando_nota_empresa') ||
                        'Error eliminando la nota de la empresa.'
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
                route('company-notes.update-reminder', note.id),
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
            console.error('Error actualizando recordatorio de empresa');
            setError(__('error_actualizando_recordatorio_empresa') || 'Error actualizando recordatorio.');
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
                route('company-notes.update-relevance', note.id),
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
            console.error('Error actualizando relevancia nota empresa');
            setError(
                __('error_actualizando_relevancia_empresa') ||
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
                route('company-notes.toggle-pin', note.id)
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
            console.error('Error fijando/desfijando nota empresa');
            setError(
                __('error_pin_nota_empresa') ||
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
                route('company-notes.update', note.id),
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
            console.error('Error actualizando nota empresa');
            setError(
                __('error_actualizando_nota_empresa') ||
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
                        route('company-notes.toggle-archive', note.id),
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
                    console.error('Error archivando nota empresa');
                    setError(
                        __('error_archivando_nota_empresa') ||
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
