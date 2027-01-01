import { useTranslation } from '@/Hooks/useTranslation';
import {
    google_calendar, google_conectar, google_desconectar, google_desconectar_confirm,
    google_conectado, google_no_conectado, google_status_error, google_disconnect_error,
    google_sync_now, google_sync_incomplete, google_processing, google_last_sync,
    email_google_info, email_google_placeholder, email_autocompletado_gmail, email, cancelar,
} from '../../../../../lang/es.json';

const spanish = {
    google_calendar, google_conectar, google_desconectar, google_desconectar_confirm,
    google_conectado, google_no_conectado, google_status_error, google_disconnect_error,
    google_sync_now, google_sync_incomplete, google_processing, google_last_sync,
    email_google_info, email_google_placeholder, email_autocompletado_gmail, email, cancelar,
};

export function useGoogleCalendarLabels(locale) {
    const translate = useTranslation();
    return locale === 'ca' ? key => spanish[key] : translate;
}
