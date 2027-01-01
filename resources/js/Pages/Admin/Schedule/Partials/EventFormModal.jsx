import React, { useState } from 'react';
import { addDays, addHours, format, startOfDay } from 'date-fns';
import { useForm } from '@inertiajs/react';
import ReusableModal from '@/Components/modals/ModalTemplate';
import TextInput from '@/Components/TextInput';
import Textarea from '@/Components/Textarea';
import SelectInput from '@/Components/SelectInput';
import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import DatePicker from 'react-datepicker';
import 'react-datepicker/dist/react-datepicker.css';
import { useTranslation } from '@/Hooks/useTranslation';
import axios from 'axios';

export default function EventFormModal({ show, onClose, event, interval, scheduleId, schedules, onSaved }) {
    const __ = useTranslation();
    const isEditing = !!event;

    const [selectedScheduleId, setSelectedScheduleId] = useState(scheduleId || null);
    const [startsAt, setStartsAt] = useState(interval.start);
    const [endsAt, setEndsAt] = useState(() => {
        if (!interval.end) return interval.allDay ? interval.start : addHours(interval.start, 1);
        // FullCalendar utiliza un fin exclusivo. El formulario muestra el último día incluido.
        return interval.allDay ? addDays(interval.end, -1) : interval.end;
    });
    const [allDay, setAllDay] = useState(interval.allDay);
    const [localErrors, setLocalErrors] = useState({});

    const { data, setData, processing, errors } = useForm({
        title: event?.title || '',
        description: event?.description || '',
        location: event?.location || '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();

        setLocalErrors({});

        if (!selectedScheduleId) {
            alert(__('agenda_selec'));
            return;
        }

        // Validación frontend de coherencia fecha/hora e intervalo mínimo de 15 minutos
        if (!startsAt || !endsAt) {
            setLocalErrors({ ends_at: __('fecha_invalida') });
            return;
        }

        const startTime = (allDay ? startOfDay(startsAt) : startsAt).getTime();
        const endTime = (allDay ? startOfDay(endsAt) : endsAt).getTime();

        if (endTime < startTime) {
            setLocalErrors({
                ends_at: __('fecha_fin_debe_ser_posterior') || 'La fecha/hora de fin no puede ser anterior a la de inicio.',
            });
            return;
        }

        if (!allDay) {
            const minMs = 15 * 60 * 1000;
            if ((endTime - startTime) < minMs) {
                setLocalErrors({
                    ends_at: __('evento_duracion_minima_15') || 'La hora de fin debe ser al menos 15 minutos posterior a la de inicio.',
                });
                return;
            }
        }

        // Los eventos se guardan vía axios porque el backend devuelve JSON
        const url = isEditing
            ? `/admin/schedule-events/${event.id}`
            : `/admin/schedules/${selectedScheduleId}/events`;

        const method = isEditing ? 'put' : 'post';

        axios[method](url, {
            ...data,
            schedule_id: selectedScheduleId,
            all_day: allDay,
            starts_at: allDay ? format(startsAt, 'yyyy-MM-dd') : startsAt.toISOString(),
            ends_at: allDay ? format(addDays(endsAt, 1), 'yyyy-MM-dd') : endsAt.toISOString(),
        })
            .then(() => {
                onSaved();
            })
            .catch((error) => {
                console.error('Error saving event');
                // Los errores de validación se mostrarán vía FlashMessage del backend
            });
    };

    return (
        <ReusableModal
            show={show}
            onClose={onClose}
            title={isEditing ? __('evento_editar') : __('evento_nuevo')}
            onConfirm={handleSubmit}
            confirmText={processing ? __('guardando') : __('guardar')}
            cancelText={__('cancelar')}
            confirmDisabled={processing || !selectedScheduleId}
            confirmLoading={processing}
            dialogClassName="modal-lg"
        >
            <form onSubmit={handleSubmit}>
                {!isEditing && (
                    <div className="mb-3">
                        <label className="form-label">{__('agenda')} *</label>
                        <SelectInput
                            value={selectedScheduleId || ''}
                            onChange={(e) => setSelectedScheduleId(parseInt(e.target.value))}
                            required
                        >
                            <option value="">{__('agenda_selec')}</option>
                            {schedules.map((schedule) => (
                                <option key={schedule.id} value={schedule.id}>
                                    {schedule.name}
                                </option>
                            ))}
                        </SelectInput>
                        <InputError message={errors.schedule_id} />
                    </div>
                )}

                <div className="mb-3">
                    <label className="form-label">{__('titulo')} *</label>
                    <TextInput
                        name="title"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        required
                        isFocused
                    />
                    <InputError message={errors.title} />
                </div>

                <div className="mb-3">
                    <label className="form-label">{__('descripcion')}</label>
                    <Textarea
                        name="description"
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                    />
                    <InputError message={errors.description} />
                </div>

                <div className="mb-3">
                    <label className="form-label">{__('ubicacion')}</label>
                    <TextInput
                        name="location"
                        value={data.location}
                        onChange={(e) => setData('location', e.target.value)}
                    />
                    <InputError message={errors.location} />
                </div>

                <div className="mb-3">
                    <div className="form-check">
                        <Checkbox
                            checked={allDay}
                            onChange={(e) => setAllDay(e.target.checked)}
                        />
                        <label className="form-check-label ms-2">
                            {__('todo_dia')}
                        </label>
                    </div>
                </div>

                <div className="row">
                    <div className="col-md-6 mb-3">
                        <label className="form-label">{__('inicio')} *</label>
                        <DatePicker
                            selected={startsAt}
                            onChange={(date) => setStartsAt(date)}
                            showTimeSelect={!allDay}
                            timeFormat="HH:mm"
                            timeIntervals={15}
                            dateFormat={allDay ? 'yyyy-MM-dd' : 'yyyy-MM-dd HH:mm'}
                            className="form-control"
                            required
                        />
                        <InputError message={errors.starts_at} />
                    </div>

                    <div className="col-md-6 mb-3">
                        <label className="form-label">{__('fin')} *</label>
                        <DatePicker
                            selected={endsAt}
                            onChange={(date) => setEndsAt(date)}
                            showTimeSelect={!allDay}
                            timeFormat="HH:mm"
                            timeIntervals={15}
                            dateFormat={allDay ? 'yyyy-MM-dd' : 'yyyy-MM-dd HH:mm'}
                            minDate={allDay && startsAt ? startOfDay(startsAt) : startsAt}
                            className="form-control"
                            required
                        />
                        <InputError message={localErrors.ends_at || errors.ends_at} />
                    </div>
                </div>
            </form>
        </ReusableModal>
    );
}
