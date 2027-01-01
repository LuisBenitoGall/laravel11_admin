import Checkbox from '@/Components/Checkbox';
import { useTranslation } from '@/Hooks/useTranslation';

export default function ScheduleSidebar({
    schedules, userId, permissions, selectedScheduleIds, toggleSchedule,
    onEdit, onManageUsers, onDelete,
}) {
    const __ = useTranslation();

    return (
        <div className="col-md-3">
            <div className="card">
                <div className="card-header d-flex justify-content-between align-items-center" style={{ height: '41.85px' }}>
                    <h5 className="mb-0">{__('agendas')}</h5>
                </div>

                <div className="card-body">
                    {schedules.length === 0 ? (
                        <p className="text-muted">{__('agendas_0')}</p>
                    ) : (
                        <div className="list-group">
                            {schedules.map((schedule) => (
                                <div key={schedule.id} className="list-group-item">
                                    <div className="d-flex align-items-center mb-2">
                                        <Checkbox
                                            checked={selectedScheduleIds.includes(schedule.id)}
                                            onChange={() => toggleSchedule(schedule.id)}
                                            className="me-2"
                                            size="lg"
                                        />
                                        <div
                                            className="me-2 mt-1"
                                            style={{
                                                width: '16px',
                                                height: '16px',
                                                backgroundColor: schedule.color || '#3788d8',
                                                borderRadius: '50%',
                                            }}
                                        />
                                        <span className="flex-grow-1">{schedule.name}</span>
                                    </div>

                                    {/* Controles en línea: editar, usuarios, eliminar */}
                                    {(schedule.can?.update ||
                                      (schedule.can?.manageAuthorizedUsers) ||
                                      (permissions?.['schedules.destroy'] && schedule.owner_id === userId)) && (
                                        <div className="d-flex gap-1 mt-2">
                                            {schedule.can?.update && (
                                                <button
                                                    className="btn btn-sm btn-outline-primary"
                                                    onClick={() => onEdit(schedule)}
                                                    title={__('editar')}
                                                >
                                                    <i className="la la-edit"></i>
                                                </button>
                                            )}
                                            {schedule.can?.manageAuthorizedUsers && (
                                                <button
                                                    className="btn btn-sm btn-outline-secondary"
                                                    onClick={() => onManageUsers(schedule)}
                                                    title={__('usuarios_autorizados')}
                                                >
                                                    <i className="la la-users"></i>
                                                </button>
                                            )}
                                            {permissions?.['schedules.destroy'] &&
                                             schedule.owner_id === userId && (
                                                <button
                                                    className="btn btn-sm btn-outline-danger"
                                                    onClick={() => onDelete(schedule)}
                                                    title={__('eliminar')}
                                                >
                                                    <i className="la la-trash"></i>
                                                </button>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {selectedScheduleIds.length === 0 && (
                <div className="alert alert-info mt-3 mx-0">
                    <i className="la la-info-circle"></i> {__('agenda_selec_texto')}
                </div>
            )}
        </div>
    );
}
