<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\Module;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Traits\HasSignStockMovementsTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $active;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Storage::fake('public');
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        $module = Module::firstOrCreate(['slug' => 'stocks'], [
            'name' => 'stocks', 'label' => 'stocks', 'color' => '#3788d8', 'icon' => 'box',
            'level' => '2', 'translations' => ['es' => 'Stock'], 'status' => 1,
        ]);
        foreach ([$this->active, $this->other] as $company) {
            CompanyModule::create(['company_id' => $company->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['stocks'], 'locale' => 'es',
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate("stock-movements.$name", 'web'));
        }
    }

    private function movement(): StockMovement
    {
        return StockMovement::create([
            'name' => 'Entrada', 'slug' => 'entrada', 'acronym' => 'ENT', 'sign' => '+',
            'explanation' => serialize(['es' => 'Entrada general', 'en' => 'Receipt', 'ca' => 'Entrada']),
            'limit' => 25, 'domestic_consumption' => true, 'status' => true,
        ]);
    }

    public function test_permissions_and_module_are_required(): void
    {
        $item = $this->movement()->refresh();
        $before = $item->getAttributes();
        $data = ['name' => 'Salida', 'acronym' => 'SAL', 'sign' => 'r'];
        foreach (['index', 'filtered-data', 'create'] as $action) {
            $this->getJson(route("stock-movements.$action"))->assertForbidden();
        }
        $this->getJson(route('stock-movements.edit', $item))->assertForbidden();
        $this->postJson(route('stock-movements.store'), $data)->assertForbidden();
        $this->putJson(route('stock-movements.update', $item), $data)->assertForbidden();
        $this->postJson(route('stock-movements.status'), ['id' => $item->id])->assertForbidden();
        $this->deleteJson(route('stock-movements.destroy', $item))->assertForbidden();

        $this->grant('index', 'create', 'edit', 'update', 'destroy');
        $this->withSession(['companyModules' => []]);
        $this->get(route('stock-movements.index'))->assertRedirect(route('dashboard.index'));
        $this->post(route('stock-movements.store'), $data)->assertRedirect(route('dashboard.index'));
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->delete(route('stock-movements.destroy', $item))->assertRedirect(route('dashboard.index'));
        $this->assertSame($before, $item->refresh()->getAttributes());
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_status_and_soft_delete_do_not_change_company_products(): void
    {
        $this->grant('edit', 'destroy');
        $products = [];
        foreach ([$this->active, $this->other] as $company) {
            $product = Product::create([
                'company_id' => $company->id, 'name' => 'Artículo', 'slug' => 'articulo', 'type' => 'p',
                'ref' => 'REF-1', 'status' => true, 'stock_management' => true,
                'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            ])->refresh();
            $this->assertTrue($product->stock_management);
            $products[$product->id] = $product->getAttributes();
        }
        $item = $this->movement();
        $url = route('stock-movements.status');
        $this->postJson($url, ['id' => $item->id])->assertOk()->assertJsonPath('new_status', false);
        $this->assertFalse($item->refresh()->status);
        $this->delete(route('stock-movements.destroy', $item))->assertRedirect(route('stock-movements.index'));
        $this->assertSoftDeleted($item);
        $this->postJson($url, ['id' => $item->id])->assertNotFound();
        foreach ($products as $id => $before) {
            $this->assertSame($before, Product::findOrFail($id)->getAttributes());
        }
    }

    public function test_empty_catalog_and_filters_without_matching_rows(): void
    {
        $this->grant('index');
        $this->get(route('stock-movements.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->has('stock_movements.data', 0));
        $item = $this->movement();
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->assertSame($item->id, StockMovement::sole()->id);
        $this->get(route('stock-movements.index', ['acronym' => 'SAL']))->assertOk()
            ->assertInertia(fn ($page) => $page->has('stock_movements.data', 0));
        $this->getJson(route('stock-movements.filtered-data', ['name' => 'Salida']))
            ->assertOk()->assertJsonCount(0, 'stock_movements');
    }

    public function test_pagination_preserves_filtered_rows_and_default_or_explicit_order(): void
    {
        $this->grant('index');
        $this->movement(); // Fuera del filtro.
        $names = [];
        foreach (range(1, 11) as $number) {
            $code = sprintf('S%02d', $number);
            $names[] = $name = "Serie $code";
            StockMovement::create([
                'name' => $name, 'slug' => strtolower($code), 'acronym' => $code,
                'sign' => '+', 'status' => true, 'explanation' => serialize(['es' => $name]),
                'limit' => 25, 'domestic_consumption' => false,
            ]);
        }

        foreach ([[], ['sort_field' => 'acronym', 'sort_direction' => 'asc']] as $sort) {
            $expected = $sort ? $names : array_reverse($names);
            foreach ([1, 2, 1] as $number) {
                $query = $sort + ['name' => 'Serie', 'per_page' => 10, 'page' => $number];
                $response = $this->get(route('stock-movements.index', $query))->assertOk();
                $response->assertInertia(fn ($page) => $page
                    ->component('Admin/StockMovement/Index')
                    ->where('queryParams.name', 'Serie')
                    ->where('stock_movements.meta.current_page', $number)
                    ->where('stock_movements.meta.per_page', 10)
                    ->where('stock_movements.meta.total', 11));
                $this->assertSame(
                    array_slice($expected, ($number - 1) * 10, 10),
                    array_column($response->inertiaProps('stock_movements.data'), 'name')
                );
            }
        }
    }

    public function test_create_form_and_validation(): void
    {
        $this->grant('create');
        $this->get(route('stock-movements.create'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('signs', HasSignStockMovementsTrait::signStockMovements()));
        $this->postJson(route('stock-movements.store'), ['name' => '', 'acronym' => 'LONG', 'sign' => '?'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'acronym', 'sign']);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_unsupported_signs_are_rejected_without_writes(): void
    {
        $this->grant('create');
        foreach (['y', '+', '-', 'T', 'unknown'] as $sign) {
            $this->postJson(route('stock-movements.store'), [
                'name' => 'Prueba', 'acronym' => 'PRB', 'sign' => $sign,
            ])->assertUnprocessable()->assertJsonValidationErrors('sign');
        }
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_catalog_filters_and_current_export_after_writes(): void
    {
        $this->grant('create', 'edit', 'index', 'update', 'destroy');
        $export = route('stock-movements.filtered-data');
        $this->getJson($export)->assertOk()->assertJsonCount(0, 'stock_movements');
        $cases = [
            'ENT' => ['s', '+', 'sumar', 'UMA', false],
            'SAL' => ['r', '-', 'restar', 'est', true],
            'TRA' => ['x', 'T', 'traspaso', 'asp', true],
        ];
        foreach ($cases as $code => [$input, $stored, $label, $part, $status]) {
            $this->post(route('stock-movements.store'), [
                'name' => 'Operación '.$code, 'acronym' => $code, 'sign' => $input,
                'status' => $status, 'explanation_es' => 'Prueba', 'limit' => 80,
                'domestic_consumption' => true, 'basic' => true, 'slug' => 'ignorado',
            ])->assertSessionHasNoErrors()->assertRedirect(route('stock-movements.index'));
            $item = StockMovement::where('acronym', $code)->sole();
            $this->assertSame($stored, $item->sign);
            $this->assertSame('operacion-'.strtolower($code), $item->slug);
            $this->assertSame($status, $item->status);
            $this->assertFalse($item->domestic_consumption);
            $this->assertNull($item->limit);
            $this->assertSame('Prueba', unserialize($item->explanation, ['allowed_classes' => false])['es']);
        }

        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson($export)->assertOk()->assertJsonCount(3, 'stock_movements');
        foreach ($cases as $code => [$input, $stored, $label, $part]) {
            $item = StockMovement::where('acronym', $code)->sole();
            $this->get(route('stock-movements.edit', $item))->assertOk()->assertInertia(fn ($page) => $page
                ->where('movement.sign', $stored)->where('sign', __($label)));
            foreach ([$input, $stored, __($label), $part] as $filter) {
                $this->get(route('stock-movements.index', ['sign' => $filter]))->assertOk()
                    ->assertInertia(fn ($page) => $page->has('stock_movements.data', 1)
                        ->where('stock_movements.data.0.id', $item->id)
                        ->where('stock_movements.data.0.sign', __($label)));
                $this->getJson(route('stock-movements.filtered-data', ['sign' => $filter]))->assertOk()
                    ->assertJsonCount(1, 'stock_movements')->assertJsonPath('stock_movements.0.id', $item->id)
                    ->assertJsonPath('stock_movements.0.sign', __($label));
            }
        }
        $this->getJson(route('stock-movements.filtered-data', ['sign' => 'y']))->assertOk()
            ->assertJsonCount(0, 'stock_movements');
        $this->put(route('stock-movements.update', $item), [
            'name' => 'Cambio', 'acronym' => 'TRA', 'sign' => 's',
        ])->assertSessionHasNoErrors()->assertRedirect(route('stock-movements.edit', $item));
        $this->getJson($export)->assertOk()->assertJsonFragment(['name' => 'Cambio', 'sign' => __('traspaso')]);
        $this->delete(route('stock-movements.destroy', $item))->assertRedirect();
        $this->getJson($export)->assertOk()->assertJsonCount(2, 'stock_movements')->assertJsonMissing(['name' => 'Cambio']);
    }

    public function test_update_renames_and_replaces_the_form_fields_only(): void
    {
        $this->grant('update');
        $item = $this->movement();
        $url = route('stock-movements.update', $item);
        $this->put($url, [
            'name' => 'Recepción local', 'acronym' => 'ent', 'sign' => '-', 'explanation_es' => 'Revisada',
            'domestic_consumption' => false, 'limit' => 99, 'slug' => 'ignorado',
        ])->assertSessionHasNoErrors()->assertRedirect(route('stock-movements.edit', $item));
        $this->assertSame('recepcion-local', $item->refresh()->slug);
        $this->assertSame('ENT', $item->acronym);
        $this->assertSame('+', $item->sign);
        $this->assertTrue($item->domestic_consumption);
        $this->assertSame(25, $item->limit);
        $this->assertFalse($item->status);
        $this->assertSame(['es' => 'Revisada', 'ca' => null, 'en' => null],
            unserialize($item->explanation, ['allowed_classes' => false]));
        $this->put($url, ['name' => 'Recepción local', 'acronym' => 'rec', 'status' => true])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue($item->refresh()->status);
        $this->assertSame('REC', $item->acronym);
    }

    public function test_uppercase_uniqueness_distinguishes_create_from_edit_after_soft_delete(): void
    {
        $this->grant('create', 'update');
        $first = $this->movement();
        $second = StockMovement::create(['name' => 'Salida', 'slug' => 'salida', 'acronym' => 'SAL', 'sign' => '-']);
        $url = route('stock-movements.update', $second);
        $data = ['name' => 'Entrada nueva', 'acronym' => ' ent ', 'sign' => 's'];
        $this->postJson(route('stock-movements.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('acronym');
        $this->putJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('acronym');
        $this->assertSame('SAL', $second->refresh()->acronym);
        $first->delete();
        $this->postJson(route('stock-movements.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('acronym');
        $this->put($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('ENT', $second->refresh()->acronym);
        $this->assertSame('-', $second->sign);
    }
}
