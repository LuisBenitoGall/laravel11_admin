import React from 'react';
import { useForm, usePage } from '@inertiajs/react';

//Components:
import Checkbox from '@/Components/Checkbox';
import InfoPopover from '@/Components/InfoPopover';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import SelectInput from '@/Components/SelectInput';

//Hooks:
import { useTranslation } from '@/Hooks/useTranslation';

export default function ProductData({ product, arr_production_status, arr_patterns }) {
    const __ = useTranslation();
    const canUpdate = usePage().props.permissions?.['products.update'];
    const { data, setData, put, processing, errors } = useForm({
        name: product.name ?? '',
        manual_ref: product.manual_ref ?? '',
        production_status: product.production_status ?? '',
        status: Boolean(product.status),
    });

    function handleSubmit(e) {
        e.preventDefault();
        if (canUpdate && !processing) {
            put(route('products.update', product.id), { preserveScroll: true });
        }
    }

    return (
        <div className="col-12 gy-2">
            {/* Formulario */}
            <form onSubmit={handleSubmit}>
                <div className="row gy-3 mb-3"> 
                    {/* Nombre */}
                    <div className="col-md-6">
                        <div>
                            <label htmlFor="name" className="form-label">{ __('nombre') }*</label>
                            <TextInput 
                                className="" 
                                id="name"
                                name="name"
                                type="text"
                                placeholder={__('nombre')} 
                                value={data.name} 
                                onChange={(e) => setData('name', e.target.value)}
                                maxLength={150}
                                required
                            />

                            <InputError message={errors.name} />
                        </div>
                    </div>

                    {/* Tipo de producto */}
                    <div className="col-md-4">
                        <div>
                            <label htmlFor="production_status" className="form-label">{__('producto_tipo')}</label>
                            <SelectInput
                                className="form-select"
                                name="production_status"
                                value={data.production_status}
                                onChange={e => setData('production_status', e.target.value)}
                            >
                                <option value="">{ __('opcion_selec') }</option>
                                {Array.isArray(arr_production_status) && arr_production_status.length > 0 &&
                                    arr_production_status.map(option => (
                                        <option key={option.value} value={option.value}>{option.label}</option>
                                    ))
                                }
                                {arr_production_status && typeof arr_production_status === 'object' && !Array.isArray(arr_production_status) &&
                                    Object.entries(arr_production_status).map(([value, label]) => (
                                        <option key={value} value={value}>{label}</option>
                                    ))
                                }
                            </SelectInput>
                            <InfoPopover code="" />
                            <InputError message={errors.production_status} />
                        </div>
                    </div>

                    {/* Estado */}
                    <div className="col-lg-2 text-center">
                        <div>
                            <label htmlFor="status" className="form-label">{ __('estado') }</label>
                            <div className='pt-1 position-relative'>
                                <Checkbox 
                                    className="xl"
                                    id="status"
                                    name="status"
                                    checked={data.status}
                                    onChange={e => setData('status', e.target.checked)}
                                />
                            </div>
                        </div>    
                    </div>

                    {/* Referencia automática */}
                    <div className="col-md-4">
                        <div>
                            <label htmlFor="pattern_id" className="form-label">{__('ref_automatica')}</label>
                            <SelectInput id="pattern_id" className="form-select" name="pattern_id" disabled>
                                <option value="">{Object.keys(arr_patterns ?? {}).length ? __('opcion_selec') : __('patrones_no_hay')}</option>
                            </SelectInput>
                            <InfoPopover code="" />
                        </div>
                    </div>

                    {/* Referencia manual */}
                    <div className="col-md-4">
                        <div>
                            <label htmlFor="manual_ref" className="form-label">{__('ref_manual')}</label>
                            <TextInput
                                id="manual_ref"
                                name="manual_ref"
                                type="text"
                                placeholder={__('ref_manual')}
                                value={data.manual_ref}
                                onChange={e => setData('manual_ref', e.target.value)}
                                maxLength={150}
                            />
                            <InputError message={errors.manual_ref} />
                        </div>
                    </div>

                    {/* Centro de coste */}
                    <div className="col-md-4">
                        <div>
                            <label htmlFor="cost_center" className="form-label">{__('centro_coste')}</label>
                            <TextInput
                                className=""
                                name="cost_center"
                                type="text"
                                placeholder={__('centro_coste')}
                                id="cost_center"
                                disabled
                            />
                        </div>
                    </div>

                </div>

                <div className='mt-4 text-end'>
                    <PrimaryButton disabled={!canUpdate || processing} className='btn btn-rdn'>
                        {processing ? __('procesando')+'...':__('guardar')}
                    </PrimaryButton>	
                </div>
            </form>   
        </div>
    );
}
