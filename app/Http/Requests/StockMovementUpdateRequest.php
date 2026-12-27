<?php

namespace App\Http\Requests;
use Illuminate\Validation\Rule;

class StockMovementUpdateRequest extends StockMovementStoreRequest{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool{
        return $this->user()->can('stock-movements.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array{
        // Obtengo el ID del movimiento desde la ruta {movement}
        $movementId = $this->route('movement');

        return [
            'name' => 'required|string|max:150',
            'acronym' => [
                'required',
                'string',
                'max:3',
                Rule::unique('stock_movements', 'acronym')
                    ->ignore($movementId)        // Ignora el registro actual
                    ->whereNull('deleted_at')    // Solo filas no eliminadas lógicamente
            ]
        ];
    }

}
