<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Exceptions\CustomAuthorizationException;

class ModuleStoreRequest extends FormRequest{
    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->has('name')) {
                return;
            }

            $slug = \Illuminate\Support\Str::slug($this->input('name'));
            $module = $this->route('module');
            if ($slug === '' || \App\Models\Module::withTrashed()->where('slug', $slug)
                ->when($module, fn ($query) => $query->whereKeyNot($module->getKey()))->exists()) {
                $validator->errors()->add('name', __('valor_unico_error'));
            }
        }];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('modules.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array {
        return [
            'name' => 'required|string|max:255',
            'level' => 'required|integer',
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('modulo_oblig'),
            'level.required' => __('nivel_oblig')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
