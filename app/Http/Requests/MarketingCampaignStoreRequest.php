<?php

namespace App\Http\Requests;
use Illuminate\Validation\Rule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class MarketingCampaignStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('marketing-campaigns.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'owner_id' => ['nullable', 'integer', Rule::exists('user_companies', 'user_id')
                ->where('company_id', session('currentCompany'))->withoutTrashed()],
            'cost_center_id' => ['nullable', 'integer', Rule::exists('cost_centers', 'id')
                ->where('company_id', session('currentCompany'))->withoutTrashed()],
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('campo_requerido'),
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
