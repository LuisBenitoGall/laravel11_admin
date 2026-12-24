<?php

namespace App\Http\Requests;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

use App\Exceptions\CustomAuthorizationException;

class ProductUpdateRequest extends FormRequest{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('products.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:191'],
            'manual_ref' => ['sometimes', 'nullable', 'string', 'max:150',
                Rule::unique('products', 'manual_ref')->where('company_id', $product->company_id)
                    ->whereNull('deleted_at')->ignore($product)],
            'production_status' => ['sometimes', 'nullable', 'integer', Rule::in(array_keys(Product::productionProductStatus()))],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array{
        return [
            'name.required' => __('producto_nombre_oblig'),
        ];
    }

    protected function failedAuthorization() {
        throw new CustomAuthorizationException(__('permiso_carente_aviso'));
    }
}
