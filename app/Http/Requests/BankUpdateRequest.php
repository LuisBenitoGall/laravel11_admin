<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class BankUpdateRequest extends FormRequest{
    use ValidatesBankIdentifiers;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('banks.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        $bankId = $this->route('bank');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('banks', 'name')
                    ->ignore($bankId)        // Ignora el registro actual
                    ->whereNull('deleted_at')    // Solo filas no eliminadas lógicamente
            ],
            'tradename' => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('banks', 'tradename')
                    ->ignore($bankId)        
                    ->whereNull('deleted_at')    
            ],
            ...$this->bankIdentifierRules($bankId),
            'eu_code' => [
                'nullable',
                'string',
                'max:11',
                Rule::unique('banks', 'eu_code')
                    ->ignore($bankId)        
                    ->whereNull('deleted_at')    
            ],
            'supervisor_code' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('banks', 'supervisor_code')
                    ->ignore($bankId)        
                    ->whereNull('deleted_at')    
            ]
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('campo_requerido'),
            'name.unique' => __('valor_unico_error'),
            'name.max' => __('texto_max_error'),
            'tradename.unique' => __('valor_unico_error'),
            'tradename.max' => __('texto_max_error'),
            'lei.unique' => __('valor_unico_error'),
            'swift.size' => __('validation.bank_swift_size'),
            'swift.unique' => __('valor_unico_error'),
            'eu_code.unique' => __('valor_unico_error'),
            'eu_code.max' => __('texto_max_error'),
            'supervisor_code.unique' => __('valor_unico_error'),
            'supervisor_code.max' => __('texto_max_error')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
