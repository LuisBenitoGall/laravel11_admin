<?php

namespace App\Http\Requests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class AccountingAccountUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('accounting-accounts.update');
    }

    protected function prepareForValidation(): void
    {
        // FormData serializa los booleanos del formulario como texto.
        if (in_array($this->input('status'), ['true', 'false'], true)) {
            $this->merge(['status' => $this->input('status') === 'true']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'boolean'],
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
