<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class RoleStoreRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('roles.create')
            && (!$this->boolean('universal') || $this->user()->hasRole(config('constants.SUPER_ADMIN_')));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        $prefix = $this->boolean('universal') ? '' : session('currentCompany').'/';
        return [
            'name' => ['bail', 'required', 'string', 'max:'.(255 - strlen($prefix)), function ($attribute, $value, $fail) use ($prefix) {
                if (\Spatie\Permission\Models\Role::where('name', $prefix.$value)->where('guard_name', 'web')->exists()) {
                    $fail(__('role_unico_error'));
                }
            }],
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('campo_requerido'),
            'name.unique' => __('role_unico_error')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
