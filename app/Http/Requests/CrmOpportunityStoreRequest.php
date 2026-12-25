<?php

namespace App\Http\Requests;
use Illuminate\Validation\Rule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class CrmOpportunityStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('crm-opportunities.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'name' => 'required|string|max:255',
            'crm_account_id' => ['nullable', 'integer', Rule::exists('crm_accounts', 'id')
                ->where('company_id', session('currentCompany'))->withoutTrashed()],
            'status' => ['nullable', 'integer'],
            'observations' => ['nullable', 'string'],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->withoutTrashed()],
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('campo_requerido'),
            'user_id.required' => __('campo_requerido'),
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
