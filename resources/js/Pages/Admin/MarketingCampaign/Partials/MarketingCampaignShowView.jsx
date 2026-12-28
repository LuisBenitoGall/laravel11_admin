import React from 'react';
import { useTranslation } from '@/Hooks/useTranslation';

export default function MarketingCampaignShowView({ record: campaign }) {
    const __ = useTranslation();
    const fields = [
        ['codigo', campaign.code],
        ['tipo', campaign.type],
        ['fecha_inicio', campaign.start_at],
        ['fecha_fin', campaign.finish_at],
    ];

    return (
        <div className="contact-show-view">
            <div className="d-flex justify-content-between align-items-start mb-3">
                <h4 className="mb-1">{campaign.name}</h4>
                {campaign.can_edit && (
                    <a
                        href={route('marketing-campaigns.edit', { campaign: campaign.id })}
                        className="btn btn-sm btn-primary"
                    >
                        <i className="la la-edit me-1" />
                        {__('editar')}
                    </a>
                )}
            </div>
            <hr />
            <div className="vertical-scroll">
                <div className="row mb-4">
                    <div className="col-md-9">
                        <h5 className="mb-3">{__('datos_basicos')}</h5>
                        {fields.map(([label, value]) => (
                            <p key={label} className="mb-1">
                                <strong>{__(label)}:</strong> {value || '—'}
                            </p>
                        ))}
                    </div>
                    <div className="col-3 text-end">
                        <div
                            className="rounded-circle bg-secondary d-flex align-items-center justify-content-center float-end"
                            style={{ width: '60px', height: '60px' }}
                        >
                            <i className="la la-campaign text-white" style={{ fontSize: '4rem' }} />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
