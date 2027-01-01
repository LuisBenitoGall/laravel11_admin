import React from 'react';
import NotesPanel from '@/Components/Notes/NotesPanel';

const config = {
    scrollClass: 'company-notes-scroll',
    emptyText: 'No hay notas para esta empresa.',
    authorLabel: 'Autor',
    author: (note, __) => note.user?.name
        || note.owner?.name
        || note.user_name
        || (note.user_id ? `ID: ${note.user_id}` : __('desconocido') || 'Desconocido'),
    routes: {
        show: 'company-notes.show',
        destroy: 'company-notes.destroy',
        reminder: 'company-notes.update-reminder',
        relevance: 'company-notes.update-relevance',
        pin: 'company-notes.toggle-pin',
        update: 'company-notes.update',
        archive: 'company-notes.toggle-archive',
    },
    errors: {
        load: 'error_cargando_notas_empresa',
        destroy: 'error_eliminando_nota_empresa',
        reminder: 'error_actualizando_recordatorio_empresa',
        relevance: 'error_actualizando_relevancia_empresa',
        pin: 'error_pin_nota_empresa',
        update: 'error_actualizando_nota_empresa',
        archive: 'error_archivando_nota_empresa',
    },
    deleteFallback: 'Error eliminando la nota de la empresa.',
    reminderFallback: 'Error actualizando recordatorio.',
};

export default function CompanyNotes({ companyId, refreshKey }) {
    return <NotesPanel config={config} subjectId={companyId} refreshKey={refreshKey} />;
}
