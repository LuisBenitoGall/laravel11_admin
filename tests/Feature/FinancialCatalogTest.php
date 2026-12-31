<?php

namespace Tests\Feature;

use App\Models\AccountingAccountType;
use App\Models\Bank;
use App\Models\Company;
use App\Models\Currency;
use App\Models\IvaType;
use App\Models\Module;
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

class FinancialCatalogTest extends TestCase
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
        foreach (['accounting', 'settings'] as $slug) {
            Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'users',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['accounting', 'settings'],
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    public function test_manual_bank_identifiers_are_normalized_preserved_and_cleared_independently(): void
    {
        $this->grant('banks.create', 'banks.update');
        $data = ['name' => 'Banco demo', 'swift' => 'demo-es xx', 'lei' => 'abcd-1234 5678-90ab cdef'];
        $this->post(route('banks.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $bank = Bank::sole();
        $url = route('banks.update', $bank);
        $this->assertSame('DEMOESXXXXX', $bank->swift);
        $this->assertSame('ABCD1234567890ABCDEF', $bank->lei);

        $this->post($url, ['_method' => 'PUT'] + $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->put($url, ['name' => $bank->name])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('DEMOESXXXXX', $bank->refresh()->swift);
        $this->assertSame('ABCD1234567890ABCDEF', $bank->lei);

        $this->put($url, ['name' => $bank->name, 'swift' => 'demo es-xx 123', 'lei' => ''])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('DEMOESXX123', $bank->refresh()->swift);
        $this->assertNull($bank->lei);
        $this->putJson($url, ['name' => $bank->name, 'swift' => null])->assertRedirect();
        $this->assertNull($bank->refresh()->swift);
    }

    public function test_invalid_bank_identifiers_reject_the_whole_write(): void
    {
        $this->grant('banks.create', 'banks.update');
        $bank = Bank::create(['name' => 'Original', 'slug' => 'original', 'swift' => 'TESTESXX', 'lei' => str_repeat('A', 20)]);
        $before = $bank->refresh()->getAttributes();
        foreach ([
            ['1234567', str_repeat('A', 19)],
            ['123456789', str_repeat('A', 21)],
            ['TESTESXX1234', 'ABCD.1234567890ABCDE'],
            ['TESTESX!', 'ABCD1234567890ABCDE!'],
            ['---', '- -'],
            [[], 123],
        ] as [$swift, $lei]) {
            $input = ['name' => 'Cambio', 'swift' => $swift, 'lei' => $lei];
            $this->postJson(route('banks.store'), $input)->assertUnprocessable()->assertJsonValidationErrors(['swift', 'lei']);
            $this->putJson(route('banks.update', $bank), $input)->assertUnprocessable()->assertJsonValidationErrors(['swift', 'lei']);
            $this->assertSame(1, Bank::count());
            $this->assertSame($before, $bank->refresh()->getAttributes());
        }
    }

    public function test_normalized_bank_identifiers_remain_reserved_after_soft_delete(): void
    {
        $this->grant('banks.create', 'banks.update');
        $reserved = Bank::create(['name' => 'Reserva', 'slug' => 'reserva', 'swift' => 'TESTESXX', 'lei' => str_repeat('A', 20)]);
        $bank = Bank::create(['name' => 'Original', 'slug' => 'original']);
        $input = ['name' => 'Cambio', 'swift' => 'test-es xx', 'lei' => str_repeat('aaaa-', 4).'aaaa'];
        foreach ([false, true] as $deleted) {
            if ($deleted) {
                $reserved->delete();
            }
            $this->postJson(route('banks.store'), $input)->assertUnprocessable()->assertJsonValidationErrors(['swift', 'lei']);
            $this->post(route('banks.update', $bank), ['_method' => 'PUT'] + $input)
                ->assertRedirect()->assertSessionHasErrors(['swift', 'lei']);
            $this->assertSame('Original', $bank->refresh()->name);
            $this->assertNull($bank->swift);
            $this->assertNull($bank->lei);
            $this->assertSame(2, Bank::withTrashed()->count());
        }
    }

    public static function bankChanges(): array
    {
        return [
            'create' => ['create', ['Serie A', 'Serie B', 'Serie C']],
            'update' => ['update', ['Serie C', 'Serie D']],
            'status' => ['status', ['Serie B', 'Serie C']],
            'delete' => ['delete', ['Serie C']],
        ];
    }

    #[DataProvider('bankChanges')]
    public function test_bank_export_matches_all_filtered_pages_immediately_after_write(string $change, array $names): void
    {
        $this->grant('banks.index', 'banks.create', 'banks.update', 'banks.edit', 'banks.destroy');
        $bank = Bank::create(['name' => 'Serie B', 'slug' => 'serie-b', 'status' => true]);
        Bank::create(['name' => 'Serie C', 'slug' => 'serie-c']);
        Bank::create(['name' => 'Otro', 'slug' => 'otro']);
        $query = ['name' => 'Serie', 'sort_field' => 'name', 'sort_direction' => 'asc', 'per_page' => 1];
        $url = route('banks.filtered-data', $query + ['page' => 1]);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'banks')->assertJsonPath('banks.0.name', 'Serie B');

        match ($change) {
            'create' => $this->post(route('banks.store'), ['name' => 'Serie A'])->assertSessionHasNoErrors()->assertRedirect(),
            'update' => $this->put(route('banks.update', $bank), ['name' => 'Serie D'])->assertSessionHasNoErrors()->assertRedirect(),
            'status' => $this->postJson(route('banks.status'), ['id' => $bank->id])->assertOk()->assertJsonPath('new_status', false),
            'delete' => $this->delete(route('banks.destroy', $bank))->assertRedirect(),
        };

        $listed = [];
        foreach ($names as $offset => $name) {
            $page = $this->get(route('banks.index', $query + ['page' => $offset + 1]))->assertOk();
            $this->assertSame(count($names), $page->inertiaProps('banks.meta.total'));
            $this->assertSame($name, $page->inertiaProps('banks.data.0.name'));
            $listed[] = $page->inertiaProps('banks.data.0');
        }
        $this->assertSame($listed, $this->getJson($url)->assertOk()->json('banks'));
    }

    public function test_bank_export_preserves_access_and_does_not_cache_empty_results(): void
    {
        $url = route('banks.filtered-data', ['name' => 'Nuevo']);
        $this->getJson($url)->assertForbidden();
        $this->grant('banks.index', 'banks.create');
        $this->getJson($url)->assertOk()->assertExactJson(['banks' => []]);
        $this->assertSame(0, Bank::count());
        $this->post(route('banks.store'), ['name' => 'Nuevo'])->assertSessionHasNoErrors()->assertRedirect();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'banks')->assertJsonPath('banks.0.name', 'Nuevo');
        $this->withSession(['companyModules' => []]);
        $this->get($url)->assertRedirect(route('dashboard.index'));
    }

    public function test_bank_import_preserves_every_identity_and_empty_identifiers(): void
    {
        $rows = json_decode(file_get_contents(storage_path('json/banks.json')), true, flags: JSON_THROW_ON_ERROR);
        $expected = [];
        foreach ($rows as $row) {
            $slug = \Illuminate\Support\Str::slug($row['name']);
            $swift = $row['swift'] ?? '';
            $expected[] = [$slug, $swift ? str_pad($swift, 11, 'X') : null, strlen($row['lei'] ?? '') === 20 ? $row['lei'] : null];
        }

        $this->checkInitialImport('banks', Bank::class, 244);
        $actual = Bank::all()->map(fn ($bank) => [$bank->slug, $bank->swift, $bank->lei])->all();
        $this->assertEqualsCanonicalizing($expected, $actual);
    }

    public function test_currency_import_keeps_last_row_per_code_and_disambiguates_names(): void
    {
        $source = json_decode(file_get_contents(storage_path('json/currencies.json')), true, flags: JSON_THROW_ON_ERROR);
        $expected = [];
        foreach ($source as $row) {
            $code = strtoupper(trim($row['AlphabeticCode'] ?? ''));
            $name = trim($row['Currency'] ?? '');
            if ($code && $name) {
                $expected[$code] = $name;
            }
        }

        $this->checkInitialImport('currencies', Currency::class, 299);
        $actual = Currency::all()->keyBy('code');
        $seen = [];
        foreach ($expected as $code => $name) {
            $base = \Illuminate\Support\Str::slug($name);
            $this->assertSame($name, $actual[$code]->name);
            $this->assertSame(isset($seen[$base]) ? $base.'-'.strtolower($code) : $base, $actual[$code]->slug);
            $seen[$base] = true;
        }
    }

    private function checkInitialImport(string $slug, string $model, int $count): void
    {
        $url = route("$slug.index");
        $this->get($url)->assertForbidden();
        $this->assertSame(0, $model::count());
        $this->grant("$slug.index");
        $this->get($url)->assertOk();
        $first = $model::orderBy('id')->get();
        $this->assertCount($count, $first);
        $this->get($url)->assertOk();
        $this->assertSame(0, $model::import());
        $this->assertSame($first->toArray(), $model::orderBy('id')->get()->toArray());
        $export = $this->getJson(route("$slug.filtered-data"))->assertOk()->json($slug);
        $this->assertEqualsCanonicalizing($first->modelKeys(), array_column($export, 'id'));
    }

    public function test_initial_import_skips_deleted_identities_and_reserves_deleted_slugs(): void
    {
        Bank::import();
        Currency::import();
        $banks = Bank::all();
        $deleted = collect([
            $banks->firstWhere('swift', '!=', null),
            $banks->whereNull('swift')->firstWhere('lei', '!=', null),
            $banks->whereNull('swift')->whereNull('lei')->first(),
        ]);
        $currency = Currency::firstOrFail();
        $reserved = Currency::where('id', '!=', $currency->id)->firstOrFail();
        Bank::whereNotIn('id', $deleted->pluck('id'))->forceDelete();
        Currency::where('id', '!=', $currency->id)->forceDelete();
        $currency->update(['slug' => $reserved->slug]);
        Bank::query()->delete();
        Currency::query()->delete();
        $this->assertSame(241, Bank::import());
        $this->assertSame(298, Currency::import());
        $this->assertSame(3, Bank::onlyTrashed()->count());
        foreach ($deleted as $bank) {
            $this->assertFalse(Bank::where('slug', $bank->slug)->exists());
        }
        $this->assertTrue($currency->refresh()->trashed());
        $this->assertFalse(Currency::where('code', $currency->code)->exists());
        $this->assertSame($reserved->slug.'-'.strtolower($reserved->code), Currency::whereCode($reserved->code)->sole()->slug);
    }

    public static function catalogs(): array
    {
        return [
            'banks' => ['banks', Bank::class, 'banks', ['swift' => 'TESTESXX', 'tradename' => 'Prueba']],
            'currencies' => ['currencies', Currency::class, 'currencies', ['code' => 'XTS', 'number' => '963', 'symbol' => 'T']],
            'iva' => ['iva-types', IvaType::class, 'iva_types', ['iva' => '21.00', 'equivalence_surcharge' => '5.20']],
            'accounts' => ['accounting-account-types', AccountingAccountType::class, 'types', ['code' => '430', 'mode' => 'a']],
        ];
    }

    #[DataProvider('catalogs')]
    public function test_shared_catalog_lifecycle(string $slug, string $model, string $key, array $fields): void
    {
        $this->grant("$slug.index", "$slug.create", "$slug.edit", "$slug.update");
        $data = ['name' => 'Muestra', 'status' => 1] + $fields;
        $this->get(route("$slug.create"))->assertOk();
        $this->postJson(route("$slug.store"), ['name' => ''] + $data)->assertJsonValidationErrors('name');
        $this->assertSame(0, $model::count());
        $this->post(route("$slug.store"), $data)->assertRedirect()->assertSessionHasNoErrors();
        $item = $model::sole();
        if ($model === Bank::class) {
            $fields['swift'] = 'TESTESXXXXX';
        }
        $this->assertDatabaseHas($item->getTable(), ['id' => $item->id, 'name' => 'Muestra'] + $fields);
        $this->get(route("$slug.edit", $item))->assertOk();
        $this->putJson(route("$slug.update", $item), ['name' => ''] + $fields)->assertJsonValidationErrors('name');
        $this->assertSame('Muestra', $item->refresh()->name);
        $this->put(route("$slug.update", $item), ['name' => 'Actualizada'] + $data)
            ->assertRedirect(route("$slug.edit", $item))->assertSessionHasNoErrors();
        $this->assertSame('Actualizada', $item->refresh()->name);
        $this->assertDatabaseHas($item->getTable(), ['id' => $item->id] + $fields);

        $this->withSession(['currentCompany' => $this->other->id]);
        $this->get(route("$slug.index"))->assertOk()->assertInertia(fn ($page) => $page
            ->where("$key.data.0.id", $item->id));
        $this->getJson(route("$slug.filtered-data", ['name' => 'Actualizada']))->assertOk()
            ->assertJsonPath("$key.0.id", $item->id);
        $this->getJson(route("$slug.filtered-data", ['name' => 'Ausente']))->assertOk()->assertJsonCount(0, $key);

        if ($model === AccountingAccountType::class) {
            $this->assertSame('0', (string) $item->autoreference);
            return;
        }

        if ($model === Currency::class) {
            $this->postJson(route("$slug.status"), ['id' => $item->id])->assertForbidden();
            $this->grant("$slug.status");
        }
        $this->assertTrue((bool) $item->status);
        $this->postJson(route("$slug.status"), ['id' => $item->id])->assertOk();
        $this->assertFalse((bool) $item->refresh()->status);
        $this->grant("$slug.destroy");
        $this->delete(route("$slug.destroy", $item))->assertRedirect();
        $this->assertSoftDeleted($item);
        $this->postJson(route("$slug.status"), ['id' => $item->id])->assertNotFound();
    }

    #[DataProvider('catalogs')]
    public function test_denied_writes_leave_catalog_unchanged(string $slug, string $model, string $key, array $fields): void
    {
        $seed = in_array($model, [Bank::class, Currency::class], true) ? ['slug' => 'original'] : [];
        $item = $model::forceCreate(['name' => 'Original'] + $fields + $seed)->refresh();
        $before = $item->getAttributes();
        $data = ['name' => 'Cambio'] + $fields;
        $this->postJson(route("$slug.store"), $data)->assertForbidden();
        $this->putJson(route("$slug.update", $item), $data)->assertForbidden();
        if ($model !== AccountingAccountType::class) {
            $this->postJson(route("$slug.status"), ['id' => $item->id])->assertForbidden();
            $this->deleteJson(route("$slug.destroy", $item))->assertForbidden();
        }
        $this->grant("$slug.update");
        $this->withSession(['companyModules' => []])->put(route("$slug.update", $item), $data)
            ->assertRedirect(route('dashboard.index'));
        $this->assertSame($before, $item->refresh()->getAttributes());
        $this->assertSame(1, $model::count());
    }

    public function test_account_selector_returns_only_ordered_children_for_ajax(): void
    {
        $parent = AccountingAccountType::forceCreate(['name' => 'Grupo', 'code' => '4']);
        foreach (['43', '41'] as $code) {
            AccountingAccountType::forceCreate(['name' => 'Hija '.$code, 'code' => $code, 'autoreference' => $parent->id]);
        }
        $url = route('accounting-account-types.select', $parent->id);
        $this->getJson($url)->assertBadRequest();
        $this->getJson($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertJsonCount(2)->assertJsonPath('0.code', '41')->assertJsonPath('1.code', '43');
    }

    public function test_unknown_currency_status_returns_not_found(): void
    {
        $this->grant('currencies.status');
        $this->postJson(route('currencies.status'), ['id' => 99999])->assertNotFound()->assertJsonStructure(['error']);
        $this->assertDatabaseCount('currencies', 0);
    }

    public function test_account_modes_are_optional_and_restricted_to_form_choices(): void
    {
        $this->grant('accounting-account-types.create');
        $url = route('accounting-account-types.store');
        $this->postJson($url, ['code' => '40', 'name' => 'Inválido', 'mode' => 'DR'])
            ->assertUnprocessable()->assertJsonValidationErrors('mode');
        $this->assertDatabaseCount('accounting_account_types', 0);
        foreach (['a', 'p', 'g', '', null] as $i => $mode) {
            $data = ['code' => (string) (41 + $i), 'name' => 'Grupo '.$i];
            if ($mode !== null) {
                $data['mode'] = $mode;
            }
            $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('accounting_account_types', ['code' => $data['code'], 'mode' => $mode ?: null]);
        }
        $this->postJson($url, $data)->assertJsonValidationErrors('code');
        $this->assertDatabaseCount('accounting_account_types', 5);
    }

    public function test_historical_unknown_mode_has_no_label_and_is_preserved(): void
    {
        $this->grant('accounting-account-types.index', 'accounting-account-types.edit');
        $item = AccountingAccountType::forceCreate(['name' => 'Anterior', 'code' => '45', 'mode' => 'DR']);
        $this->get(route('accounting-account-types.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->where('types.data.0.mode', ''));
        $this->getJson(route('accounting-account-types.filtered-data'))->assertOk()->assertJsonPath('types.0.mode', '');
        $this->get(route('accounting-account-types.edit', $item))->assertOk()
            ->assertInertia(fn ($page) => $page->where('mode_name', false));
        $this->assertSame('DR', $item->refresh()->mode);
    }

    public function test_iva_rejects_out_of_range_values_and_excess_precision(): void
    {
        $this->grant('iva-types.create', 'iva-types.update');
        $item = IvaType::forceCreate(['name' => 'General', 'iva' => 21, 'status' => true]);
        foreach (['100.01', '2.123', '-1'] as $rate) {
            $data = ['name' => 'Cambio', 'iva' => $rate];
            $this->postJson(route('iva-types.store'), $data)->assertJsonValidationErrors('iva');
            $this->putJson(route('iva-types.update', $item), $data)->assertJsonValidationErrors('iva');
        }
        $this->assertDatabaseCount('iva_types', 1);
        $this->assertSame(21.0, (float) $item->refresh()->iva);
    }

    public function test_account_selector_hides_exception_details(): void
    {
        $parent = AccountingAccountType::forceCreate(['name' => 'Grupo', 'code' => '4']);
        AccountingAccountType::forceCreate(['name' => 'Hija', 'code' => '41', 'autoreference' => $parent->id]);
        AccountingAccountType::retrieved(static function () {
            throw new \RuntimeException('synthetic-selector-detail');
        });
        \Illuminate\Support\Facades\Log::spy();

        foreach (['es', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->getJson(route('accounting-account-types.select', $parent->id), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertStatus(500)->assertDontSee('synthetic-selector-detail')
                ->assertExactJson(['error' => __('data_error', [], $locale)]);
            $this->assertNotSame('data_error', __('data_error', [], $locale));
        }
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->twice()
            ->with('accounting-account-types.select', \Mockery::on(fn ($context) =>
                $context['exception'] === \RuntimeException::class && $context['file'] === basename(__FILE__)
                && $context['line'] > 0 && !str_contains(json_encode($context), 'synthetic-selector-detail')
            ));
    }
}
