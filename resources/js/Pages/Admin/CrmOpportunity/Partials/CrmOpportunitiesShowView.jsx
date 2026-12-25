import React from 'react';
import { Link } from '@inertiajs/react';
import { useTranslation } from '@/Hooks/useTranslation';

const statusLabels = {
    1: 'oportunidad_nueva',
    2: 'oportunidad_en_proceso',
    3: 'oportunidad_negociacion',
    4: 'oportunidad_ganada',
    5: 'oportunidad_perdida',
};

export default function CrmOpportunitiesShowView({ record }) {
    const __ = useTranslation();
    const status = statusLabels[record.status];

    return (
        <div className="contact-show-view">
            <div className="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h4 className="mb-1 text-break">{record.name}</h4>
                    <div className="text-muted">{status ? __(status) : record.status}</div>
                </div>
                {record.can_edit && (
                    <Link href={route('crm-opportunities.edit', record.id)} className="btn btn-sm btn-primary">
                        <i className="la la-edit me-1" />
                        {__('editar')}
                    </Link>
                )}
            </div>
            <hr />
            <dl className="vertical-scroll text-break">
                <dt>{__('contacto')}</dt>
                <dd className="mb-3">{record.contact || '—'}</dd>
                <dt>{__('cuenta_crm')}</dt>
                <dd className="mb-3">{record.account || '—'}</dd>
                <dt>{__('observaciones')}</dt>
                <dd style={{ whiteSpace: 'pre-wrap' }}>{record.observations || '—'}</dd>
            </dl>
        </div>
    );
}
