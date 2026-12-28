<?php

namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class CrmAccountUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('update', $this->route('account'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            // 'name' => 'required|string|max:255',
            // 'tradename' => 'required|string|max:255'
        ];
    }

    public function messages(): array{
        return [
            // 'name.required' => __('empresa_nombre_oblig'),
            // 'tradename.required' => __('empresa_nombre_comercial_oblig')
        ];
    }
}
