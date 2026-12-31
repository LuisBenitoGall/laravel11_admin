<?php

namespace App\Services;

use App\Concerns\HasBusinessTypes;
use App\Models\CostCenter;
use App\Models\Country;
use App\Models\Province;
use App\Models\Town;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class CrmContactFilterLegend
{
    use HasBusinessTypes;

    private const HEADERS = [
        'full_name' => 'nombre',
        'email' => 'email',
        'position' => 'cargo',
        'contact_type' => 'contacto_tipo',
        'companies' => 'empresa',
        'contact_subtype' => 'contacto_subtipo',
        'categories' => 'categoria',
    ];

    public function build(Request $request): array
    {
        $legend = [];
        foreach (self::HEADERS as $path => $label) {
            if ($request->filled($path)) {
                $legend[] = $this->entry($path, $label, $request->input($path), 'header');
            }
        }

        $filters = $request->input('adhoc', []);
        if (!is_array($filters)) {
            return $legend;
        }

        return [
            ...$legend,
            ...$this->personalDetails($filters),
            ...$this->ranges($filters),
            ...$this->businessDetails($filters, $request),
            ...$this->locations($filters),
        ];
    }

    private function entry(string $path, string $label, mixed $value, string $scope = 'adhoc'): array
    {
        return [
            'key' => "$scope.$path",
            'scope' => $scope,
            'path' => $path,
            'label' => __($label),
            'value' => $value,
        ];
    }

    private function personalDetails(array $filters): array
    {
        $entries = [];
        $sex = $filters['sex'] ?? null;
        if (is_array($sex)) {
            $sex = $sex['value'] ?? null;
        }
        $sex = is_string($sex) ? trim($sex) : $sex;
        if ($sex) {
            $labels = ['m' => __('mujer'), 'h' => __('hombre'), 'o' => __('otro')];
            $entries[] = $this->entry('sex', 'sexo', $labels[$sex] ?? $sex);
        }

        foreach (['nif' => 'nif', 'address' => 'direccion', 'cp' => 'cp'] as $path => $label) {
            $value = trim((string) ($filters[$path] ?? ''));
            if ($value !== '') {
                $entries[] = $this->entry($path, $label, $value);
            }
        }

        return $entries;
    }

    private function ranges(array $filters): array
    {
        $entries = [];
        foreach (['created_between' => 'alta', 'birthday_between' => 'aniversario'] as $path => $label) {
            $range = $filters[$path] ?? null;
            if (!is_array($range)) {
                continue;
            }

            // La leyenda histórica distingue extremos ausentes de dos cadenas vacías.
            $from = isset($range['from']) ? trim((string) $range['from']) : null;
            $to = isset($range['to']) ? trim((string) $range['to']) : null;
            if ($from !== '' || $to !== '') {
                $entries[] = $this->entry($path, $label, trim(($from ?: '').' — '.($to ?: '')));
            }
        }

        return $entries;
    }

    private function businessDetails(array $filters, Request $request): array
    {
        $entries = [];
        $type = $this->number($filters['business_type'] ?? null);
        if ($type) {
            $entries[] = $this->entry('business_type', 'tipo_negocio', self::typesOf((string) $type) ?? (string) $type);
        }

        $center = $this->number($filters['cost_center_id'] ?? null);
        if ($center) {
            $name = CostCenter::forCompany($request->session()->get('currentCompany'))
                ->whereKey($center)->value('name');
            $entries[] = $this->entry('cost_center_id', 'centro_coste', $name ?? (string) $center);
        }

        $year = $this->number($filters['last_year_service'] ?? null);
        if ($year) {
            $entries[] = $this->entry('last_year_service', 'ultimo_servicio_any', (string) $year);
        }

        return $entries;
    }

    private function locations(array $filters): array
    {
        $entries = [];
        foreach ([
            'country' => [Country::class, 'pais'],
            'province' => [Province::class, 'provincia'],
            'town' => [Town::class, 'poblacion'],
        ] as $key => [$model, $label]) {
            $path = $key.'_id';
            $id = $this->number($filters[$path] ?? null);
            if ($id) {
                $name = Cache::remember("{$key}_name_$id", now()->addDays(7),
                    static fn () => $model::whereKey($id)->value('name')
                );
                $entries[] = $this->entry($path, $label, $name ?? (string) $id);
            }
        }

        return $entries;
    }

    private function number(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
