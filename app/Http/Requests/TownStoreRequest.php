<?php

namespace App\Http\Requests;
use App\Models\Town;
use App\Rules\UniqueGeographicName;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class TownStoreRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('towns.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        return [
            'province' => ['bail', 'required', 'integer', Rule::exists('provinces', 'id')->withoutTrashed()],
            'name' => [
                'bail', 'required', 'string', 'max:255',
                new UniqueGeographicName(Town::where('province_id', $this->integer('province'))),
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
