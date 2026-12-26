<?php

namespace App\Http\Requests;
use App\Models\Province;
use App\Rules\UniqueGeographicName;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class ProvinceUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('provinces.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'name' => [
                'bail', 'required', 'string', 'max:255',
                new UniqueGeographicName(Province::where('country_id', $this->route('province')->country_id)
                    ->whereKeyNot($this->route('province')->getKey())),
            ],
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('nombre_oblig')
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
