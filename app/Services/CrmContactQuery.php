<?php

namespace App\Services;

use App\Models\User;
use App\Support\Filters\WildcardPattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CrmContactQuery
{
    public function __construct(private readonly CrmContactFilters $filters)
    {
    }

    public function build(Request $request, int $companyId, bool $leads): Builder
    {
        $query = $this->groupedUsers($companyId, $leads);
        $this->filterNames($query, $request);
        $this->filterColumns($query, $request, $companyId);
        $this->filterCreationDate($query, $request);
        $query->applyAdhocFilters($request, $this->filters->definitions($companyId));

        return $this->sort($query, $request);
    }

    private function groupedUsers(int $companyId, bool $leads): Builder
    {
        $query = User::query()
            ->from('users')
            ->join('crm_contacts as cc', function ($j) use ($companyId, $leads) {
                $j->on('cc.user_id', '=', 'users.id')
                  ->where('cc.company_id', '=', $companyId)
                  ->whereNull('cc.deleted_at');

                if ($leads) {
                    $j->where('cc.contact_type', '=', 'clp');
                }
            })
            ->whereNull('users.deleted_at')
            ->with(['avatar', 'phones', 'categories', 'companies', 'emails']);


        // Cargo y departamento proceden de una misma relación local.
        $query->select([
            'users.id',
            'users.name',
            'users.surname',
            'users.email',
            'users.status',
            'users.created_at',

            // De momento sin lógica de empresa distinta / cuenta CRM:
            DB::raw('NULL as edit_company_id'),
            DB::raw('NULL as edit_crm_account_id'),

            // El ID de usuario sigue identificando la fila y la selección de marketing.
            DB::raw('CASE WHEN COUNT(DISTINCT cc.id) = 1 THEN MIN(cc.id) END as crm_contact_id'),
            DB::raw('MAX(cc.contact_type) as contact_type'),
            // Fecha de alta del contacto CRM (p. ej. clientes potenciales / leads)
            DB::raw('MIN(cc.created_at) as crm_contact_created_at'),
        ])
        ->selectSub($this->mainCrmContactSubquery('position', $companyId, $leads), 'position')
        ->selectSub($this->mainCrmContactSubquery('department', $companyId, $leads), 'department')
        ->groupBy(
            'users.id',
            'users.name',
            'users.surname',
            'users.email',
            'users.status',
            'users.created_at',
        );

        return $query;
    }

    private function mainCrmContactSubquery(string $column, int $companyId, bool $leads): \Closure
    {
        return function ($q) use ($column, $companyId, $leads) {
            $q->select("cc_main.$column")
                ->from('crm_contacts as cc_main')
                ->whereColumn('cc_main.user_id', 'users.id')
                ->where('cc_main.company_id', $companyId)
                ->whereNull('cc_main.deleted_at');

            if ($leads) {
                $q->where('cc_main.contact_type', '=', 'clp');
            }

            $q->orderByDesc('cc_main.is_main')
              ->orderByDesc('cc_main.id')
              ->limit(1);
        };
    }

    private function filterNames(Builder $query, Request $request): void
    {
        // full_name: filtro de la columna "Nombre"
        // En DB no existe full_name, así que buscamos por name + surname
        $fullNameFilter = $request->input('full_name');
        $fullNameFilter = is_string($fullNameFilter) ? trim($fullNameFilter) : '';

        if ($fullNameFilter !== '' && DB::connection()->getDriverName() === 'sqlite') {
            // SQLite no incorpora la comparación sin acentos de MySQL.
            DB::connection()->getPdo()->sqliteCreateFunction(
                'crm_ascii', static fn (string $value): string => Str::ascii($value), 1
            );
            $query->whereRaw(
                "crm_ascii(trim(coalesce(users.name, '')) || ' ' || trim(coalesce(users.surname, ''))) LIKE ? ESCAPE '\'",
                [WildcardPattern::toLike(Str::ascii($fullNameFilter))]
            );
        } elseif ($fullNameFilter !== '') {
            $query->whereRaw("
                CONCAT(
                    TRIM(COALESCE(users.name, '')),
                    ' ',
                    TRIM(COALESCE(users.surname, ''))
                ) LIKE ?
            ", [WildcardPattern::toLike($fullNameFilter)]);
        }

        // companies: filtro de la columna "Empresa"
        // Buscamos por companies.name o companies.tradename
        $companiesFilter = $request->input('companies');
        $companiesFilter = is_string($companiesFilter) ? trim($companiesFilter) : '';

        if ($companiesFilter !== '') {
            $like = WildcardPattern::toLike($companiesFilter);
            $query->whereHas('companies', function ($sub) use ($like) {
                $sub->where(function ($qq) use ($like) {
                    $qq->where('companies.name', 'like', $like)
                       ->orWhere('companies.tradename', 'like', $like);
                });
            });
        }
    }

    private function filterColumns(Builder $query, Request $request, int $companyId): void
    {
        $filters = [
            'email' => function ($q, $v) {
                $v = trim((string) $v);
                if ($v === '') {
                    return;
                }
                $q->where('users.email', 'like', WildcardPattern::toLike($v));
            },

            // Sólo posición de contacto (crm_contacts)
            'position' => function ($q, $v) {
                $v = trim((string) $v);
                if ($v === '') {
                    return;
                }

                $q->where('cc.position', 'like', WildcardPattern::toLike($v));
            },

            'contact_type' => function ($q, $v) {
                if ($v === null || $v === '') {
                    return;
                }
                $q->where('cc.contact_type', $v);
            },

            // Subtipo de contacto: por categoría concreta (id)
            'contact_subtype' => function ($q, $v) use ($companyId) {
                if (!$v) {
                    return;
                }

                $q->whereHas('categories', function ($sub) use ($v, $companyId) {
                    $sub->when($companyId !== 'all', function ($qq) use ($companyId) {
                            $qq->where('categories.company_id', $companyId);
                        })
                        ->where('categories.id', $v);
                });
            },

            // Texto libre sobre nombre de categorías (si lo usas)
            'categories' => function ($q, $v) use ($companyId) {
                $v = trim((string) $v);
                if ($v === '') {
                    return;
                }

                $q->whereHas('categories', function ($sub) use ($companyId, $v) {
                    $sub->when($companyId !== 'all', function ($qq) use ($companyId) {
                            $qq->where('categories.company_id', $companyId);
                        })
                        ->where('categories.module', 'users')
                        ->where('categories.name', 'like', WildcardPattern::toLike($v));
                });
            },

            // Filtro por teléfono (columna "Teléfonos" en la tabla)
            'phones' => function ($q, $v) {
                $v = trim((string) $v);
                if ($v === '') {
                    return;
                }
                $q->whereHas('phones', function ($sub) use ($v) {
                    $sub->where('e164', 'like', WildcardPattern::toLike($v));
                });
            },

            // Filtro por otros emails (columna "Otros emails")
            'other_emails' => function ($q, $v) {
                $v = trim((string) $v);
                if ($v === '') {
                    return;
                }
                $q->whereHas('emails', function ($sub) use ($v) {
                    $sub->where('email', 'like', WildcardPattern::toLike($v));
                });
            },
        ];

        foreach ($filters as $key => $callback) {
            if ($request->filled($key)) {
                $callback($query, $request->input($key));
            }
        }
    }

    private function filterCreationDate(Builder $query, Request $request): void
    {
        $from = $request->input('date_from');
        $to   = $request->input('date_to');

        if ($from && $to) {
            $query->whereBetween('users.created_at', ["$from 00:00:00", "$to 23:59:59"]);
        } elseif ($from) {
            $query->where('users.created_at', '>=', "$from 00:00:00");
        } elseif ($to) {
            $query->where('users.created_at', '<=', "$to 23:59:59");
        }
    }

    private function sort(Builder $query, Request $request): Builder
    {
        $sortField     = $request->input('sort_field', 'full_name');
        $sortDirection = strtoupper($request->input('sort_direction', 'ASC'));
        if (!in_array($sortDirection, ['ASC', 'DESC'], true)) {
            $sortDirection = 'ASC';
        }
        $allowedSortFields = ['full_name', 'name', 'surname', 'email', 'created_at'];

        if (!in_array($sortField, $allowedSortFields, true)) {
            $sortField = 'full_name';
        }

        if ($sortField === 'full_name') {
            // Orden coherente con el valor mostrado por UserResource:
            // full_name = name + ' ' + surname (nombre primero, apellido después)
            return $query->orderByRaw(
                "CONCAT(TRIM(COALESCE(users.name, '')), ' ', TRIM(COALESCE(users.surname, ''))) {$sortDirection}"
            );
        }

        if ($sortField === 'created_at') {
            return $query->orderBy('users.created_at', $sortDirection);
        }

        return $query->orderBy("users.$sortField", $sortDirection);
    }
}
