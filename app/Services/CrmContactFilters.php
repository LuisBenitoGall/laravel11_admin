<?php

namespace App\Services;

use App\Concerns\HasBusinessTypes;
use App\Models\CostCenter;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CrmContactFilters
{
    use HasBusinessTypes;

    private const INTEGER = ['nullable', 'integer'];

    public function definitions(string|int $companyId): array
    {
        return [
            'sex' => [
                'rules' => ['nullable'],
                'apply' => static function (Builder $query, $value) {
                    $sex = is_array($value) ? ($value['value'] ?? null) : $value;
                    if ($sex) {
                        $query->where('sex', $sex);
                    }
                },
            ],
            'nif' => [
                'rules' => ['nullable', 'string', 'max:50'],
                'apply' => static function (Builder $query, $value) {
                    $text = trim((string) $value);
                    if ($text !== '') {
                        $query->where('nif', 'like', "%$text%");
                    }
                },
            ],
            'created_between' => $this->dateRange('users.created_at', true),
            'birthday_between' => $this->dateRange('birthday', false),
            'address' => ['rules' => ['nullable', 'string', 'max:255'], 'apply' => $this->address(...)],
            'town_id' => $this->location('addresses', 'town_id'),
            'province_id' => $this->location('addresses.town', 'province_id'),
            'country_id' => $this->location('addresses.town.province', 'country_id'),
            'cp' => ['rules' => ['nullable', 'string', 'max:10'], 'apply' => $this->postcode(...)],
            'business_type' => $this->contactField('business_type', $companyId),
            'cost_center_id' => $this->costCenter($companyId),
            'last_year_service' => $this->contactField('last_year_service', $companyId),
        ];
    }

    private function dateRange(string $column, bool $includeTime): array
    {
        return [
            'rules' => ['nullable', 'array'],
            'apply' => static function (Builder $query, $range) use ($column, $includeTime) {
                $from = $range['from'] ?? null;
                $to = $range['to'] ?? null;
                $start = $includeTime && $from ? "$from 00:00:00" : $from;
                $end = $includeTime && $to ? "$to 23:59:59" : $to;

                if ($from && $to) {
                    $query->whereBetween($column, [$start, $end]);
                } elseif ($from) {
                    $query->where($column, '>=', $start);
                } elseif ($to) {
                    $query->where($column, '<=', $end);
                }
            },
        ];
    }

    private function address(Builder $query, $value): void
    {
        $text = trim((string) $value);
        if ($text !== '') {
            $query->whereHas('addresses', static function ($address) use ($text) {
                $address->where(static function ($fields) use ($text) {
                    $fields->where('address', 'like', "%$text%")
                        ->orWhere('address_extra', 'like', "%$text%");
                });
            });
        }
    }

    private function postcode(Builder $query, $value): void
    {
        $code = trim((string) $value);
        if ($code !== '') {
            $query->whereHas('addresses', static function ($address) use ($code) {
                if (strlen($code) >= 5) {
                    $address->where('cp', $code);
                } else {
                    $address->where('cp', 'like', $code.'%');
                }
            });
        }
    }

    private function location(string $relation, string $column): array
    {
        return $this->integerFilter(static function (Builder $query, $id) use ($relation, $column) {
            $query->whereHas($relation, static fn ($related) => $related->where($column, $id));
        });
    }

    private function contactField(string $column, string|int $companyId): array
    {
        return $this->integerFilter(static function (Builder $query, $value) use ($column, $companyId) {
            $query->whereExists(static function ($contact) use ($column, $value, $companyId) {
                $contact->select(DB::raw(1))
                    ->from('crm_contacts as cc2')
                    ->whereColumn('cc2.user_id', 'users.id')
                    ->where('cc2.company_id', $companyId)
                    ->where("cc2.$column", $value);
            });
        });
    }

    private function costCenter(string|int $companyId): array
    {
        return $this->integerFilter(static function (Builder $query, $id) use ($companyId) {
            $query->whereHas('costCenters', static function ($center) use ($companyId, $id) {
                $center->where('cost_centers.company_id', $companyId)
                    ->where('user_cost_centers.company_id', $companyId)
                    ->where('user_cost_centers.cost_center_id', $id);
            });
        });
    }

    private function integerFilter(Closure $apply): array
    {
        return [
            'rules' => self::INTEGER,
            'apply' => static function (Builder $query, $value) use ($apply) {
                if ($value) {
                    $apply($query, $value);
                }
            },
        ];
    }

    public function controls(string|int $companyId): array
    {
        return [
            $this->select('sex', 'sexo', [
                ['value' => 'h', 'label' => __('hombre')],
                ['value' => 'm', 'label' => __('mujer')],
                ['value' => 'o', 'label' => __('otro')],
            ]),
            ['key' => 'nif', 'label' => __('nif'), 'type' => 'text'],
            ['key' => 'created_between', 'label' => __('alta'), 'type' => 'daterange'],
            ['key' => 'birthday_between', 'label' => __('aniversario'), 'type' => 'daterange'],
            ['key' => 'address', 'label' => __('direccion'), 'type' => 'text'],
            $this->select('business_type', 'tipo_negocio', self::comboOptions()),
            $this->select('cost_center_id', 'centro_coste', $this->centers($companyId))
                + ['colClass' => 'col-12 col-md-6 col-xl-4'],
            [
                'key' => 'last_year_service', 'label' => __('ultimo_servicio_any'), 'type' => 'year_select',
                'minYear' => 2000, 'maxYear' => (int) date('Y'), 'colClass' => 'col-12 col-md-6 col-xl-4',
            ],
            [
                'key' => 'location', 'label' => __('ubicacion'), 'type' => 'location_selects',
                'colClass' => 'col-12', 'countryKey' => 'country_id', 'provinceKey' => 'province_id',
                'townKey' => 'town_id', 'cpKey' => 'cp',
            ],
        ];
    }

    private function select(string $key, string $label, array $options): array
    {
        return [
            'key' => $key, 'label' => __($label), 'type' => 'select',
            'multiple' => false, 'options' => $options,
        ];
    }

    private function centers(string|int $companyId): array
    {
        return CostCenter::query()
            ->where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn ($center) => ['value' => (int) $center->id, 'label' => $center->name])
            ->values()->all();
    }
}
