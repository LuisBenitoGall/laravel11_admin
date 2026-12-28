<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BusinessArea;
use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\Product;
use App\Models\ProductDoc;
use App\Models\ProductPattern;
use App\Models\User;
use App\Models\Workplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RemainingReadRoutesTest extends TestCase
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
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('navigation');
        Storage::disk('navigation')->makeDirectory('json');
        $this->app->useStoragePath(Storage::disk('navigation')->path(''));
        Role::findOrCreate('Super Admin', 'web');
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        foreach (['products', 'companies', 'crm', 'accounting'] as $slug) {
            $module = Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
            CompanyModule::create(['company_id' => $this->active->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['products', 'companies', 'crm', 'accounting'], 'locale' => 'es',
        ]);
    }

    private function grant(string ...$abilities): void
    {
        foreach ($abilities as $ability) {
            $this->actor->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }
    }

    private function superAdmin(): void
    {
        $this->actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
    }

    private function product(Company $company): Product
    {
        return Product::create([
            'company_id' => $company->id, 'name' => 'Artículo', 'slug' => 'articulo', 'type' => 'p',
            'ref' => 'REF-1', 'status' => true, 'on_sale' => true, 'description' => 'Descripción',
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
    }

    private function pattern(Company $company): ProductPattern
    {
        return ProductPattern::create([
            'company_id' => $company->id, 'name' => 'Patrón', 'slug' => 'patron', 'status' => true,
            'pattern' => json_encode([['type' => 'digits', 'ndigits' => 7]]),
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
    }

    public function test_panel_routes_require_their_permissions(): void
    {
        $pattern = $this->pattern($this->active);
        foreach ([
            'bank-accounts.index', 'bank-accounts.filtered-data', 'bank-accounts.create',
            'business-areas.index', 'business-areas.filtered-data', 'business-areas.create',
            'workplaces.index', 'workplaces.filtered-data', 'workplaces.create',
            'company-sectors.index', 'customers.index', 'customers.create', 'providers.index', 'providers.create',
            'marketing-lists.create', 'products.create', 'product-patterns.index', 'product-patterns.create',
            'crm-contacts.import', 'crm-contacts.import.template', 'crm-contacts.import.sample',
        ] as $route) {
            $this->getJson(route($route))->assertForbidden();
        }
        $this->getJson(route('product-patterns.edit', $pattern))->assertForbidden();
        $this->grant('bank-accounts.index', 'workplaces.index', 'products.create', 'crm-contacts.create');
        $this->withSession(['companyModules' => []]);
        foreach (['bank-accounts.index', 'workplaces.index', 'products.create', 'crm-contacts.import', 'crm-contacts.new'] as $name) {
            $this->get(route($name))->assertRedirect(route('dashboard.index'));
        }
    }

    public function test_scoped_indexes_exports_and_create_forms_after_switch(): void
    {
        $bank = Bank::create(['name' => 'Banco', 'slug' => 'banco', 'status' => 1]);
        $keys = ['bank-accounts' => 'accounts', 'business-areas' => 'businessAreas', 'workplaces' => 'workplaces'];
        foreach ($keys as $route => $key) {
            $this->grant($route.'.index', $route.'.create');
        }
        foreach ([$this->active, $this->other] as $i => $company) {
            $data = ['company_id' => $company->id, 'name' => 'Sede '.$i, 'slug' => 'sede-'.$i, 'status' => 1];
            $ids[$i] = [
                'workplaces' => Workplace::create($data)->id,
                'business-areas' => BusinessArea::create($data)->id,
                'bank-accounts' => BankAccount::saveAccount([
                    'bank_id' => $bank->id, 'country_code' => 'ES', 'entity' => '0000', 'office' => '0000',
                    'dc' => '00', 'digits' => '000000000'.$i, 'status' => 1,
                ], $company->id)->id,
            ];
        }
        foreach ([$this->active, $this->other] as $i => $company) {
            $this->withSession(['currentCompany' => $company->id]);
            foreach ($keys as $route => $key) {
                $id = $ids[$i][$route];
                $this->get(route($route.'.index'))->assertOk()->assertInertia(fn ($page) => $page
                    ->has($key.'.data', 1)->where($key.'.data.0.id', $id));
                $this->getJson(route($route.'.filtered-data'))->assertOk()->assertJsonCount(1, $key)->assertJsonPath($key.'.0.id', $id);
                $this->get(route($route.'.create'))->assertOk()->assertInertia(fn ($page) => $page->has('permissions'));
            }
        }
    }

    public function test_workplace_path_cannot_override_company_even_for_super_admin(): void
    {
        $this->superAdmin();
        foreach (['workplaces.index', 'workplaces.filtered-data', 'workplaces.create'] as $name) {
            $this->getJson(route($name, $this->other->id))->assertForbidden();
            $this->get(route($name, $this->active->id))->assertOk();
        }
    }

    public function test_commercial_directories_and_forms(): void
    {
        $this->grant('customers.index', 'customers.create', 'providers.index', 'providers.create',
            'companies.create', 'marketing-lists.create');
        foreach (['customers' => 'Customer', 'providers' => 'Provider'] as $side => $component) {
            $party = Company::factory()->create(['status' => 1, 'created_by' => $this->actor->id]);
            $ownerKey = $side === 'customers' ? 'provider_id' : 'customer_id';
            $foreignParty = Company::factory()->create(['status' => 1, 'created_by' => $this->actor->id]);
            $partyKey = $side === 'customers' ? 'customer_id' : 'provider_id';
            foreach ([$this->active, $this->other] as $company) {
                \App\Models\CustomerProvider::create([
                    $ownerKey => $company->id, $partyKey => $company->is($this->active) ? $party->id : $foreignParty->id,
                    'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'status' => 1,
                ]);
            }
            $this->get(route($side.'.index'))->assertOk()->assertInertia(fn ($page) => $page
                ->component('Admin/'.$component.'/Index', false)->has('companies.data', 1)->where('companies.data.0.id', $party->id));
            $this->get(route($side.'.create'))->assertOk()->assertInertia(fn ($page) => $page
                ->component('Admin/'.$component.'/Create', false));
        }
        $this->get(route('company-sectors.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Category/Index', false));
        $this->get(route('marketing-lists.create'))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/MarketingList/Create', false));
    }

    public function test_product_pattern_and_product_forms(): void
    {
        $this->grant('module_products', 'product-patterns.index', 'product-patterns.create', 'product-patterns.edit', 'products.create');
        $pattern = $this->pattern($this->active);
        $foreign = $this->pattern($this->other);
        $this->get(route('product-patterns.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('patterns.data', 1)->where('patterns.data.0.id', $pattern->id));
        $this->get(route('product-patterns.create'))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/ProductPattern/Create', false));
        $this->get(route('product-patterns.edit', $pattern))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/ProductPattern/Edit', false));
        $this->get(route('products.create'))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Product/Create', false));
        $this->superAdmin();
        $this->getJson(route('product-patterns.edit', $foreign))->assertForbidden();
    }

    public function test_product_images_require_access_and_support_conditional_requests(): void
    {
        $this->freezeSecond();
        $product = $this->product($this->active);
        $other = $this->product($this->other);
        $url = route('product-docs.show', $product);
        Permission::findOrCreate('products.show', 'web');
        $this->grant('products.index', 'module_products');
        $this->getJson($url)->assertForbidden();
        $this->grant('products.show');
        $this->actor->revokePermissionTo('module_products');
        $this->getJson($url)->assertForbidden();
        $this->grant('module_products');
        $empty = $this->getJson($url)->assertOk()->assertJsonCount(0, 'images');
        foreach ([[$product, 'image'], [$product, 'manual'], [$other, 'image']] as [$owner, $type]) {
            ProductDoc::create(['product_id' => $owner->id, 'doc' => $owner->id.'.jpg', 'type' => $type, 'created_by' => $this->actor->id]);
        }
        $response = $this->getJson($url, ['If-None-Match' => $empty->headers->get('ETag')])->assertOk()->assertJsonCount(1, 'images')->assertJsonPath('images.0.alt', $product->id.'.jpg');
        $this->assertNotEmpty($response->headers->get('ETag'));
        $this->getJson($url, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
        $this->assertNotEmpty($response->headers->get('Last-Modified'));
        $module = Module::whereSlug('products')->firstOrFail();
        $module->update(['status' => 0]);
        $this->getJson($url)->assertForbidden();
        $module->update(['status' => 1]);
        CompanyModule::where('company_id', $this->active->id)->where('module_id', $module->id)->delete();
        $this->getJson($url)->assertForbidden();
        $this->superAdmin();
        $this->getJson(route('product-docs.show', $other))->assertNotFound();
    }

    public function test_new_contacts_use_active_company_and_pending_types(): void
    {
        foreach ([[$this->active, 'clp'], [$this->active, 'cli'], [$this->other, 'newl']] as [$company, $type]) {
            $contact = CrmContact::factory()->create(['company_id' => $company->id, 'contact_type' => $type, 'validated' => null]);
            if ($type === 'clp') {
                $local = $contact;
            }
        }
        CrmContact::factory()->create(['company_id' => $this->active->id, 'contact_type' => 'clp', 'validated' => now()]);
        $this->getJson(route('crm-contacts.new', ['company_id' => $this->other->id]))->assertOk()
            ->assertJsonCount(1, 'contacts')->assertJsonPath('contacts.0.id', $local->id);
    }

    public function test_import_screen_missing_and_present_template_and_generated_workbook(): void
    {
        $this->grant('crm-contacts.create');
        $url = route('crm-contacts.import.template');
        $this->get(route('crm-contacts.import'))->assertOk()->assertInertia(fn ($page) => $page->where('templateUrl', $url));
        $this->get($url)->assertNotFound();
        Storage::disk('local')->put('templates/contactos-import.xls', 'synthetic');
        $template = $this->get($url)->assertOk()->assertDownload('contactos-import.xls');
        $this->assertSame('synthetic', $template->streamedContent());
        $sample = $this->get(route('crm-contacts.import.sample'))->assertOk()->assertDownload('contactos-import-muestra-600.xlsx');
        Storage::disk('local')->put('sample.xlsx', $sample->streamedContent());
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $book = $reader->load(Storage::disk('local')->path('sample.xlsx'));
        $sheet = $book->getActiveSheet();
        $this->assertSame(601, $sheet->getHighestDataRow());
        $this->assertSame('user_email', $sheet->getCell('C1')->getValue());
        $this->assertStringEndsWith('@muestra.test', $sheet->getCell('C601')->getValue());
        $book->disconnectWorksheets();
    }

    public function test_navigation_filters_modules_and_permissions_and_preserves_alert(): void
    {
        $modules = [
            ['slug' => 'products', 'functionalities' => [['slug' => 'products'], ['slug' => 'product-patterns']]],
            ['slug' => 'crm', 'functionalities' => [['slug' => 'crm-contacts']]],
        ];
        file_put_contents(storage_path('json/secondary-menu.json'), json_encode($modules));
        $this->grant('module_products', 'products.index');
        $this->getJson('/secondary-menu')->assertOk()->assertJsonCount(1)
            ->assertJsonCount(1, '0.functionalities')->assertJsonPath('0.functionalities.0.slug', 'products');
        $this->withSession(['currentCompany' => $this->other->id, 'companyModules' => ['crm']]);
        $this->getJson('/secondary-menu')->assertExactJson([]);
        $this->withSession(['alert' => 'Aviso'])->get(route('error.403'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('Errors/Forbidden', false)->where('alert', 'Aviso'));
    }

    private const UNIMPLEMENTED_INDEXES = [
        'budget-patterns.index', 'budgets.index', 'budgets-from-providers.index',
        'deliveries.index', 'effects.index', 'invoices.index', 'vehicles.index',
        'orders.index', 'work-orders.index',
    ];

    public function test_incomplete_indexes_check_each_permission_before_returning_501(): void
    {
        foreach (self::UNIMPLEMENTED_INDEXES as $name) {
            $url = route($name);
            $this->getJson($url)->assertForbidden();
            $this->grant($name);
            $this->getJson($url)->assertStatus(501)
                ->assertExactJson(['message' => __('index_not_implemented')])
                ->assertHeaderContains('Cache-Control', 'no-store');
            $this->get($url)->assertStatus(501)->assertInertia(fn ($page) => $page
                ->component('Errors/NotImplemented')->where('message', __('index_not_implemented')));
        }
    }

    public function test_super_admin_receives_inertia_notice_for_all_incomplete_indexes(): void
    {
        $this->superAdmin();
        $this->withSession(['locale' => 'en']);
        foreach (self::UNIMPLEMENTED_INDEXES as $name) {
            $this->get(route($name), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request()),
            ])->assertStatus(501)->assertHeader('X-Inertia', 'true')
                ->assertJsonPath('component', 'Errors/NotImplemented')
                ->assertJsonPath('props.message', 'This listing is not available yet.');
        }
    }

    public function test_incomplete_accounting_indexes_still_require_the_module(): void
    {
        $this->grant('effects.index', 'invoices.index');
        $this->withSession(['companyModules' => []]);
        foreach (['effects.index', 'invoices.index'] as $name) {
            $this->get(route($name))->assertRedirect(route('dashboard.index'))->assertSessionHas('alert');
        }
    }
}
