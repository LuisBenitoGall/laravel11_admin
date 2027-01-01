import React from 'react';
import NotesPanel from '@/Components/Notes/NotesPanel';

const config = {
    scrollClass: 'user-notes-scroll',
    emptyText: 'No hay notas para este usuario.',
    authorLabel: 'autor',
    author: note => note.owner?.name,
    routes: {
        show: 'user-notes.show',
        destroy: 'user-notes.destroy',
        reminder: 'user-notes.update-reminder',
        relevance: 'user-notes.update-relevance',
        pin: 'user-notes.toggle-pin',
        update: 'user-notes.update',
        archive: 'user-notes.toggle-archive',
    },
    errors: {
        load: 'error_cargando_notas',
        destroy: 'error_eliminando_nota',
        reminder: 'error_actualizando_recordatorio',
        relevance: 'error_actualizando_relevancia',
        pin: 'error_pin_nota',
        update: 'error_actualizando_nota',
        archive: 'error_archivando_nota',
    },
    deleteFallback: 'Error eliminando la nota.',
    reminderFallback: 'Error actualizando recordatorio',
};

export default function UserNotes({ userId, refreshKey }) {
    return <NotesPanel config={config} subjectId={userId} refreshKey={refreshKey} />;
}
