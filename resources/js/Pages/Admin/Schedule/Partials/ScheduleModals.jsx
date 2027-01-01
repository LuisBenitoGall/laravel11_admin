import ScheduleFormModal from './ScheduleFormModal';
import AuthorizedUsersModal from './AuthorizedUsersModal';
import EventFormModal from './EventFormModal';

export default function ScheduleModals({ modal, schedules, onClose, onSaved }) {
    if (!modal) return null;

    const props = { show: true, onClose, onSaved };
    switch (modal.type) {
        case 'schedule':
            return <ScheduleFormModal {...props} schedule={modal.schedule} />;
        case 'users':
            return <AuthorizedUsersModal {...props} schedule={modal.schedule} />;
        case 'event':
            return (
                <EventFormModal
                    {...props}
                    event={modal.event}
                    interval={modal.interval}
                    scheduleId={modal.scheduleId}
                    schedules={schedules}
                />
            );
        default:
            return null;
    }
}
