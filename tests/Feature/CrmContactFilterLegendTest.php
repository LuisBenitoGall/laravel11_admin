<?php

namespace Tests\Feature;

use App\Services\CrmContactFilterLegend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CrmContactFilterLegendTest extends TestCase
{
    use RefreshDatabase;

    private function legend(array $params): array
    {
        $request = Request::create('/', 'GET', $params);
        $request->setLaravelSession(session()->driver());
        return app(CrmContactFilterLegend::class)->build($request);
    }

    public function test_headers_and_advanced_filters_keep_their_order_keys_and_types(): void
    {
        $headers = [
            'full_name' => 'nombre', 'email' => 'email', 'position' => 'cargo',
            'contact_type' => 'contacto_tipo', 'companies' => 'empresa',
            'contact_subtype' => 'contacto_subtipo', 'categories' => 'categoria',
        ];
        $params = array_fill_keys(array_reverse(array_keys($headers)), ' X ');
        $params['adhoc'] = [
            'town_id' => 33, 'province_id' => 22, 'country_id' => 11,
            'last_year_service' => '2025', 'cost_center_id' => '404', 'business_type' => '1',
            'birthday_between' => ['to' => '2000-12-31'],
            'created_between' => ['from' => '2025-01-01', 'to' => '2025-12-31'],
            'cp' => ' 00123 ', 'address' => ' Calle ', 'nif' => ' 0 ', 'sex' => ['value' => ' m '],
        ];
        Cache::put('country_name_11', 'País');
        Cache::put('province_name_22', 'Provincia');
        Cache::put('town_name_33', 'Ciudad');
        foreach (['es', 'en'] as $locale) {
            app()->setLocale($locale);
            $expected = [];
            foreach ($headers as $path => $label) {
                $expected[] = ['key' => "header.$path", 'scope' => 'header', 'path' => $path,
                    'label' => __($label), 'value' => ' X '];
            }
            foreach ([
                'sex' => ['sexo', __('mujer')], 'nif' => ['nif', '0'],
                'address' => ['direccion', 'Calle'], 'cp' => ['cp', '00123'],
                'created_between' => ['alta', '2025-01-01 — 2025-12-31'],
                'birthday_between' => ['aniversario', '— 2000-12-31'],
                'business_type' => ['tipo_negocio', 'Alfombra'],
                'cost_center_id' => ['centro_coste', '404'],
                'last_year_service' => ['ultimo_servicio_any', '2025'],
                'country_id' => ['pais', 'País'], 'province_id' => ['provincia', 'Provincia'],
                'town_id' => ['poblacion', 'Ciudad'],
            ] as $path => [$label, $value]) {
                $expected[] = ['key' => "adhoc.$path", 'scope' => 'adhoc', 'path' => $path,
                    'label' => __($label), 'value' => $value];
            }
            $this->assertSame($expected, $this->legend($params));
        }
    }

    public function test_empty_legacy_and_unknown_values_preserve_the_existing_legend(): void
    {
        $this->assertSame([], $this->legend([]));
        $this->assertSame([], $this->legend(['phones' => '123', 'email' => ' ', 'adhoc' => 'legacy']));
        $this->assertSame([], $this->legend(['adhoc' => [
            'created_between' => ['from' => '', 'to' => ''], 'cp' => ' ', 'business_type' => '0',
        ]]));
        $legend = $this->legend(['adhoc' => [
            'sex' => ' h ', 'created_between' => ['from' => '2026-01-01'],
            'birthday_between' => [], 'business_type' => 999, 'country_id' => 999,
        ]]);
        $this->assertSame([__('hombre'), '2026-01-01 —', '—', '999', '999'], array_column($legend, 'value'));
        $this->assertSame('x', $this->legend(['adhoc' => ['sex' => 'x']])[0]['value']);
    }
}
