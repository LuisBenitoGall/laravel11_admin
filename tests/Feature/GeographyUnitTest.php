<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Country;
use App\Models\Module;
use App\Models\Province;
use App\Models\Town;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GeographyUnitTest extends TestCase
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
        Role::findOrCreate('Super Admin', 'web');
        Module::firstOrCreate(['slug' => 'settings'], [
            'name' => 'settings', 'label' => 'settings', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'Ajustes'], 'status' => 1,
        ]);
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['settings'],
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    public static function catalogs(): array
    {
        return [
            'countries' => ['countries', Country::class, 'delete'],
            'provinces' => ['provinces', Province::class, 'destroy'],
            'towns' => ['towns', Town::class, 'destroy'],
            'units' => ['units', Unit::class, 'destroy'],
        ];
    }

    private function fields(string $slug, string $suffix = 'a'): array
    {
        if ($slug === 'countries') {
            return ['code' => '999', 'alfa2' => 'XX', 'alfa3' => 'XXX'];
        }
        if ($slug === 'units') {
            return ['symbol' => 'KG'];
        }
        $country = Country::create(['name' => 'País '.$suffix, 'slug' => 'pais-'.$suffix, 'status' => 1]);
        if ($slug === 'provinces') {
            return ['country' => $country->id];
        }
        $province = Province::create([
            'name' => 'Provincia '.$suffix, 'slug' => 'provincia-'.$suffix, 'country_id' => $country->id, 'status' => 1,
        ]);

        return ['province' => $province->id];
    }

    #[DataProvider('catalogs')]
    public function test_catalog_lifecycle(string $slug, string $model, string $delete): void
    {
        $this->grant("$slug.index", "$slug.create", "$slug.edit", "$slug.update", "$slug.$delete");
        $fields = $this->fields($slug);
        $parent = array_intersect_key($fields, ['country' => true, 'province' => true]);
        $data = ['name' => 'Muestra', 'status' => 1] + $fields;
        $this->get(route("$slug.create", $parent))->assertOk();
        $this->postJson(route("$slug.store"), ['name' => ''] + $data)->assertJsonValidationErrors('name');
        $this->assertSame(0, $model::count());
        $this->post(route("$slug.store"), $data)->assertRedirect()->assertSessionHasNoErrors();
        $item = $model::sole();
        $expected = $parent ? [array_key_first($parent).'_id' => reset($parent)] : $fields;
        $this->assertDatabaseHas($item->getTable(), ['id' => $item->id, 'name' => 'Muestra'] + $expected);
        $this->get(route("$slug.edit", $item))->assertOk();
        $this->putJson(route("$slug.update", $item), ['name' => ''])->assertJsonValidationErrors('name');
        $this->assertSame('Muestra', $item->refresh()->name);
        $this->put(route("$slug.update", $item), ['name' => 'Actualizada'] + $data)
            ->assertRedirect(route("$slug.edit", $item))->assertSessionHasNoErrors();
        $this->assertDatabaseHas($item->getTable(), ['id' => $item->id, 'slug' => 'actualizada'] + $expected);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->get(route("$slug.index", $parent))->assertOk()->assertInertia(fn ($page) => $page
            ->where("$slug.data.0.id", $item->id));
        $this->getJson(route("$slug.filtered-data", $parent + ['name' => 'Actualizada']))->assertOk()
            ->assertJsonPath("$slug.0.id", $item->id);
        $this->getJson(route("$slug.filtered-data", $parent + ['name' => 'Ausente']))->assertOk()->assertJsonCount(0, $slug);
        $this->assertTrue((bool) $item->refresh()->status);
        $this->postJson(route("$slug.status"), ['id' => $item->id])->assertOk();
        $this->assertFalse((bool) $item->refresh()->status);
        $this->delete(route("$slug.$delete", $item))->assertRedirect(route("$slug.index", $parent));
        $this->assertSoftDeleted($item);
        $this->postJson(route("$slug.status"), ['id' => $item->id])->assertNotFound();
    }

    #[DataProvider('catalogs')]
    public function test_access_rules(string $slug, string $model, string $delete): void
    {
        $data = ['name' => 'Original', 'status' => 1] + $this->fields($slug);
        $this->postJson(route("$slug.store"), $data)->assertForbidden();
        $this->grant("$slug.create");
        $this->post(route("$slug.store"), $data)->assertRedirect()->assertSessionHasNoErrors();
        $item = $model::sole();
        $before = $item->getAttributes();
        $this->getJson(route("$slug.edit", $item))->assertForbidden();
        $this->putJson(route("$slug.update", $item), $data)->assertForbidden();
        $this->postJson(route("$slug.status"), ['id' => $item->id])->assertForbidden();
        $this->deleteJson(route("$slug.$delete", $item))->assertForbidden();
        $this->assertSame($before, $item->refresh()->getAttributes());
        $this->grant("$slug.update");
        $response = $this->withSession(['companyModules' => []])
            ->put(route("$slug.update", $item), ['name' => 'Cambio'] + $data);
        if ($model === Unit::class) {
            $response->assertRedirect(route('units.edit', $item));
            $this->assertSame('Cambio', $item->refresh()->name);
        } else {
            $response->assertRedirect(route('dashboard.index'));
            $this->assertSame($before, $item->refresh()->getAttributes());
        }
    }

    public function test_unit_symbol_length_is_checked_on_create_and_update(): void
    {
        $this->grant('units.create', 'units.update');
        $item = Unit::create(['name' => 'Masa', 'slug' => 'masa', 'symbol' => 'kg']);
        $data = ['name' => 'Cambio', 'symbol' => '12345'];
        $this->postJson(route('units.store'), $data)->assertJsonValidationErrors('symbol');
        $this->putJson(route('units.update', $item), $data)->assertJsonValidationErrors('symbol');
        $this->assertDatabaseCount('units', 1);
        $this->assertSame('KG', $item->refresh()->symbol);
    }

    public static function children(): array
    {
        return [
            'provinces' => ['provinces', Province::class, 'country', Country::class],
            'towns' => ['towns', Town::class, 'province', Province::class],
        ];
    }

    #[DataProvider('children')]
    public function test_exports_and_names_are_scoped_to_the_parent(string $slug, string $model, string $key, string $parentModel): void
    {
        $this->grant("$slug.create", "$slug.index", "$slug.update");
        $parents = [$this->fields($slug, 'a'), $this->fields($slug, 'b')];
        foreach ($parents as $parent) {
            $this->post(route("$slug.store"), $parent + ['name' => 'Norte', 'status' => true])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        foreach ($parents as $parent) {
            $owner = $parentModel::findOrFail($parent[$key]);
            $item = $model::where($key.'_id', $owner->id)->sole();
            $this->put(route("$slug.update", $item), ['name' => 'Norte', 'status' => 1])
                ->assertRedirect(route("$slug.edit", $item))->assertSessionHasNoErrors();
            $this->get(route("$slug.index", $parent))->assertOk()->assertInertia(fn ($page) => $page
                ->has("$slug.data", 1)->where("$slug.data.0.id", $item->id));
            $this->getJson(route("$slug.filtered-data", $parent + ['name' => 'Norte']))
                ->assertOk()->assertJsonCount(1, $slug)->assertJsonPath("$slug.0.id", $item->id);
        }
    }

    #[DataProvider('children')]
    public function test_parent_may_be_inactive_but_not_missing_or_deleted(string $slug, string $model, string $key, string $parentModel): void
    {
        $this->grant("$slug.create");
        $parent = $parentModel::findOrFail($this->fields($slug)[$key]);
        $parent->update(['status' => false]);
        $url = route("$slug.store");
        $this->post($url, [$key => $parent->id, 'name' => 'Hija'])->assertRedirect()->assertSessionHasNoErrors();
        $parent->delete();
        foreach ([$parent->id, 99999] as $id) {
            $this->postJson($url, [$key => $id, 'name' => 'Otra'])->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->assertSame(1, $model::count());
    }

    public static function geography(): array
    {
        return array_map(fn ($row) => array_slice($row, 0, 2), array_diff_key(self::catalogs(), ['units' => true]));
    }

    #[DataProvider('geography')]
    public function test_normalized_name_is_unique_on_create_and_edit(string $slug, string $model): void
    {
        $this->grant("$slug.create", "$slug.update");
        $parent = $slug === 'countries' ? [] : $this->fields($slug);
        foreach (['Árbol', 'Sur'] as $name) {
            $this->post(route("$slug.store"), $parent + ['name' => $name, 'status' => 1])->assertSessionHasNoErrors();
        }
        $item = $model::where('slug', 'sur')->sole();
        $url = route("$slug.update", $item);
        $this->put($url, ['name' => 'Sur', 'status' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $duplicate = ['name' => 'arbol', 'status' => 1];
        $this->postJson(route("$slug.store"), $parent + $duplicate)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson($url, $duplicate + ['country' => 99999, 'province' => 99999])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSame('Sur', $item->refresh()->name);
        $this->assertSame(2, $model::count());
    }

    public function test_unit_symbol_is_optional_and_only_cleared_explicitly(): void
    {
        $this->grant('units.create', 'units.update');
        $this->post(route('units.store'), ['name' => 'Masa'])->assertRedirect(route('units.index'));
        $unit = Unit::sole();
        $this->assertSame('', $unit->symbol);
        $url = route('units.update', $unit);
        $this->put($url, ['name' => 'Masa', 'symbol' => 'kg'])->assertRedirect();
        $this->assertSame('KG', $unit->refresh()->symbol);
        $this->put($url, ['name' => 'Peso'])->assertRedirect();
        $this->assertSame('KG', $unit->refresh()->symbol);
        $this->put($url, ['name' => 'Peso', 'symbol' => ''])->assertRedirect();
        $this->assertSame('', $unit->refresh()->symbol);
    }

    public function test_deleted_country_still_reserves_its_unique_slug(): void
    {
        $this->grant('countries.create');
        $country = Country::create(['name' => 'País', 'slug' => 'pais']);
        $country->delete();
        $this->postJson(route('countries.store'), ['name' => 'Pais'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSoftDeleted($country);
        $this->assertDatabaseCount('countries', 1);
    }
}
