<?php

namespace App\Http\Requests;

use App\Models\Bank;
use Illuminate\Validation\Rule;

trait ValidatesBankIdentifiers
{
    protected function prepareForValidation(): void
    {
        foreach (['swift', 'lei'] as $field) {
            $raw = $this->input($field);
            if (!is_string($raw)) {
                continue;
            }

            $value = strtoupper(str_replace([' ', '-'], '', $raw));
            // No convertir una entrada de solo guiones en un borrado.
            if ($value === '') {
                continue;
            }

            if ($field === 'swift' && strlen($value) === 8) {
                $value .= 'XXX';
            }
            $this->merge([$field => $value]);
        }
    }

    private function bankIdentifierRules(?Bank $bank = null): array
    {
        // Ambos índices únicos incluyen los bancos dados de baja.
        return [
            'swift' => ['bail', 'nullable', 'string', 'alpha_num:ascii', 'size:11', Rule::unique('banks', 'swift')->ignore($bank)],
            'lei' => ['bail', 'nullable', 'string', 'alpha_num:ascii', 'size:20', Rule::unique('banks', 'lei')->ignore($bank)],
        ];
    }
}
