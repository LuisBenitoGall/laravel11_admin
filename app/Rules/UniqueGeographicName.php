<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class UniqueGeographicName implements ValidationRule
{
    public function __construct(private readonly Builder $scope) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->scope->where('slug', Str::slug($value))->exists()) {
            $fail(__('valor_repetido'));
        }
    }
}
