<?php

namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class UserUpdatePwdRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()?->is($this->route('user')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'password' => 'required|string|confirmed|min:8|max:14',
            'password_confirmation' => 'required|string|min:8|max:14'
        ];
    }

    public function messages(): array{
        return [
            'password.required' => __('campo_requerido'),
            'password_confirmation.required' => __('campo_requerido'),
        ];
    }

}
