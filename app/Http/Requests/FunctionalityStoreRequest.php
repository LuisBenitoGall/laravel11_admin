<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class FunctionalityStoreRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('modules.edit');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:150',
            'label' => 'required|string|max:150'
        ];
    }

    /**
     * Custom error messages
     */
    public function messages(): array{
        return [
            'module_id.required' => __('campo_requerido'),
            'name.required' => __('nombre_oblig'),
            'name.max' => __('texto_max_error'),
            'label.required' => __('campo_requerido'),
            'label.max' => __('texto_max_error')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
