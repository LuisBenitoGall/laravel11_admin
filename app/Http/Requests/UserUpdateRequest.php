<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class UserUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool {
        return $this->user()->can('users.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array {
        $userId = $this->route('user');

        return [
            'role' => 'required', // puede ser id (numérico) o nombre ej. "Invitados"
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'string',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($userId)        
                    ->whereNull('deleted_at')
            ],
            'nif' => [
                'nullable',
                Rule::unique('users', 'nif')
                    ->ignore($userId)        
                    ->whereNull('deleted_at')
            ],
            'birthday' => ['nullable','date_format:Y-m-d','before:today'],
            'signature' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:1024',
            'last_year_service' => 'nullable|integer|min:2000|max:2100',
            'cost_centers' => ['sometimes', 'array'],
            'cost_centers.*' => ['bail', 'integer', 'distinct', Rule::exists('cost_centers', 'id')
                ->where('company_id', session('currentCompany'))->withoutTrashed()],
        ];
    }

    public function messages(): array{
        return [
            'role.required' => __('role_oblig'),
            'name.required' => __('nombre_oblig'),
            'surname.required' => __('apellido_oblig'),
            'email.email' => __('email_formato_error'),
            //'email.required' => __('email_oblig'),
            'email.unique' => __('email_unico_error'),
            'nif.unique' => __('nif_unico_error')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
