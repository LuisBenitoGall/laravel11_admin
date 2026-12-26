<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class CompanyUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        $user = $this->user();

        return $user->can('companies.update') && match ($this->input('side')) {
            'customers' => $user->can('customers.update'),
            'providers' => $user->can('providers.update'),
            default => true,
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'crm_account_id' => 'nullable|integer|min:1',
            'cost_center_id' => [
                Rule::excludeIf(!$this->filled('crm_account_id')),
                'bail', 'nullable', 'integer',
                Rule::exists('cost_centers', 'id')->where('company_id', session('currentCompany'))->withoutTrashed(),
            ],
            'name' => 'required|string|max:255',
            'tradename' => 'nullable|string|max:255',
            'nif' => 'nullable|string|max:15',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:1024'
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('empresa_nombre_oblig'),
            'tradename.required' => __('empresa_nombre_comercial_oblig'),
            'nif.required' => __('nif_oblig'),
            'logo.max' => __('imagen_peso_max_error'),
            'logo.mime' => __('imagen_formato_error')
        ];
    }

    protected function prepareForValidation(): void
    {
        // FormData serializa el booleano false como texto en la ficha sin cuenta CRM.
        if (in_array($this->input('crm_account_id'), [false, 'false'], true)) {
            $this->merge(['crm_account_id' => null]);
        }
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
