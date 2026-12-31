<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CrmContactFilters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CrmContactFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function definitions(): array
    {
        return app(CrmContactFilters::class)->definitions(17);
    }

    private function filteredUsers(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $request = Request::create('/', 'GET', ['adhoc' => $filters]);

        return User::query()->applyAdhocFilters($request, $this->definitions());
    }

    public function test_filter_rules_and_bindings(): void
    {
        $integer = ['nullable', 'integer'];
        $this->assertSame([
            'sex' => ['nullable'],
            'nif' => ['nullable', 'string', 'max:50'],
            'created_between' => ['nullable', 'array'],
            'birthday_between' => ['nullable', 'array'],
            'address' => ['nullable', 'string', 'max:255'],
            'town_id' => $integer, 'province_id' => $integer, 'country_id' => $integer,
            'cp' => ['nullable', 'string', 'max:10'],
            'business_type' => $integer, 'cost_center_id' => $integer, 'last_year_service' => $integer,
        ], array_map(fn ($filter) => $filter['rules'], $this->definitions()));

        $query = $this->filteredUsers([
            'sex' => ['value' => 'm'], 'nif' => ' ABC ',
            'created_between' => ['from' => '2025-03-01', 'to' => '2025-03-31'],
            'birthday_between' => ['from' => '1990-01-01', 'to' => '1991-01-01'],
            'address' => ' Calle ', 'town_id' => 21, 'province_id' => 22, 'country_id' => 23,
            'cp' => ' 012 ', 'business_type' => 3, 'cost_center_id' => 24, 'last_year_service' => 2025,
            'unknown' => 'ignored',
        ]);
        $this->assertSame([
            'm', '%ABC%', '2025-03-01 00:00:00', '2025-03-31 23:59:59', '1990-01-01', '1991-01-01',
            '%Calle%', '%Calle%', 21, 22, 23, '012%', 17, 3, 17, 17, 24, 17, 2025,
        ], $query->getBindings());
    }

    public function test_partial_ranges_and_postcode_boundaries(): void
    {
        foreach ([
            ['created_between', 'from', '>=', ' 00:00:00'],
            ['created_between', 'to', '<=', ' 23:59:59'],
            ['birthday_between', 'from', '>=', ''],
            ['birthday_between', 'to', '<=', ''],
        ] as [$field, $side, $operator, $suffix]) {
            $query = $this->filteredUsers([$field => [$side => '2025-01-01']]);
            $this->assertStringContainsString($operator, $query->toSql());
            $this->assertSame(['2025-01-01'.$suffix], $query->getBindings());
        }
        $this->assertSame(['h'], $this->filteredUsers(['sex' => 'h'])->getBindings());
        $this->assertSame(['0123%'], $this->filteredUsers(['cp' => '0123'])->getBindings());
        $this->assertSame(['01234'], $this->filteredUsers(['cp' => '01234'])->getBindings());
        $this->assertSame([], $this->filteredUsers(['address' => ' ', 'sex' => [], 'unknown' => 1])->getBindings());
    }

    public function test_invalid_parameters_keep_their_validation_paths(): void
    {
        $invalid = ['nif' => str_repeat('a', 51), 'cp' => '12345678901', 'country_id' => 'x', 'birthday_between' => 'bad'];
        try {
            $this->filteredUsers($invalid);
            $this->fail('Se esperaba un error de validación');
        } catch (ValidationException $error) {
            $this->assertEqualsCanonicalizing(
                ['adhoc.nif', 'adhoc.cp', 'adhoc.country_id', 'adhoc.birthday_between'],
                array_keys($error->errors())
            );
        }
    }
}
