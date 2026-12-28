<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Requests\StockMovementStoreRequest;
use App\Models\Account;
use App\Models\Categorizable;
use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyAccount;
use App\Models\CompanyModule;
use App\Models\Module;
use App\Models\CrmAccount;
use App\Models\User;
use App\Models\Workplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyAdministrationTest extends TestCase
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
        $module = Module::firstOrCreate(['slug' => 'account'], [
            'name' => 'account', 'label' => 'account', 'color' => '#3788d8', 'icon' => 'box',
            'level' => '2', 'translations' => ['es' => 'Cuenta'], 'status' => 1,
        ]);
        foreach ([$this->active, $this->other] as $company) {
            CompanyModule::create(['company_id' => $company->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companies' => [$this->active, $this->other], 'companyModules' => ['account'], 'locale' => 'es',
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function plan(string $slug = 'free'): Account
    {
        return Account::create([
            'name' => ucfirst($slug), 'slug' => $slug, 'description' => 'Plan', 'rate' => 12.50,
            'duration' => 30, 'status' => true,
        ]);
    }

    private function subscription(Company $company, Account $plan): CompanyAccount
    {
        return CompanyAccount::create([
            'company_id' => $company->id, 'account_id' => $plan->id, 'status' => 1,
            'start_date' => now()->subDay(), 'end_date' => now()->addMonth(), 'price' => $plan->rate,
        ]);
    }

    private function module(string $slug, int $level = 3, bool $enabled = true): Module
    {
        return Module::firstOrCreate(['slug' => $slug], [
            'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
            'level' => $level, 'translations' => ['es' => $slug], 'status' => $enabled,
        ]);
    }

    public function test_global_plan_lifecycle_requires_permissions_and_module(): void
    {
        $data = ['name' => 'Inicial', 'description' => 'Plan', 'rate' => 15, 'duration' => 30, 'status' => true];
        $this->postJson(route('accounts.store'), $data)->assertForbidden();
        $this->grant('accounts.index', 'accounts.create', 'accounts.edit', 'accounts.update', 'accounts.destroy');
        $this->get(route('accounts.create'))->assertOk();
        $this->postJson(route('accounts.store'), ['name' => '', 'rate' => 'x'])->assertJsonValidationErrors(['name', 'rate']);
        $this->post(route('accounts.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $plan = Account::sole();
        $this->assertSame('15.00', $plan->rate);
        $this->get(route('accounts.edit', $plan))->assertOk();
        $this->put(route('accounts.update', $plan), ['name' => 'Nuevo', 'rate' => 20] + $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('accounts.edit', $plan));
        $this->assertSame('nuevo', $plan->refresh()->slug);
        $this->assertSame('20.00', $plan->rate);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->get(route('accounts.index'))->assertOk()->assertInertia(fn ($page) => $page->where('accounts.data.0.id', $plan->id));
        $this->getJson(route('accounts.filtered-data', ['name' => 'Nuevo']))->assertOk()->assertJsonPath('accounts.0.id', $plan->id);
        $this->postJson(route('accounts.status'), ['id' => $plan->id])->assertOk();
        $this->assertFalse($plan->refresh()->status);
        $this->withSession(['companyModules' => []])->delete(route('accounts.destroy', $plan))->assertRedirect(route('dashboard.index'));
        $this->assertNotSoftDeleted($plan);
        $this->withSession(['companyModules' => ['account']])->delete(route('accounts.destroy', $plan))->assertRedirect(route('accounts.index'));
        $this->assertSoftDeleted($plan);
        $this->postJson(route('accounts.status'), ['id' => $plan->id])->assertNotFound();
    }

    public function test_company_accounts_are_scoped_in_index_and_cached_export(): void
    {
        $plan = $this->plan();
        $local = $this->subscription($this->active, $plan);
        $other = $this->subscription($this->other, $plan);
        $this->getJson(route('company-accounts.index'))->assertForbidden();
        $this->grant('company-accounts.index', 'company-accounts.create');
        $this->get(route('company-accounts.create'))->assertOk();
        foreach ([$local, $other] as $entry) {
            $this->withSession(['currentCompany' => $entry->company_id]);
            $this->get(route('company-accounts.index'))->assertOk()->assertInertia(fn ($page) => $page
                ->has('accounts.data', 1)->where('accounts.data.0.id', $entry->id));
            $this->getJson(route('company-accounts.filtered-data', ['name' => 'Free']))
                ->assertOk()->assertJsonCount(1, 'companies')->assertJsonPath('companies.0.id', $entry->id);
        }
    }

    public function test_company_directory_only_lists_memberships(): void
    {
        Company::factory()->create(['status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id]);
        $this->getJson(route('companies.index'))->assertForbidden();
        $this->grant('companies.index', 'companies.show', 'companies.edit', 'companies.create');
        $this->get(route('companies.index'))->assertOk()->assertInertia(fn ($page) => $page->has('companies.data', 2));
        $this->getJson(route('companies.filtered-data'))->assertOk()->assertJsonCount(2, 'companies');
        $this->getJson(route('companies.show', $this->active))->assertOk()->assertJsonPath('data.id', $this->active->id);
        $this->get(route('companies.edit', $this->active))->assertOk();
        $this->get(route('companies.create'))->assertOk();
    }

    public function test_sector_search_uses_local_categories_and_assignments(): void
    {
        $this->module('companies');
        $this->grant('companies.index');
        $this->get(route('companies.sectors'))->assertOk();
        foreach ([$this->active, $this->other] as $company) {
            $category = Category::create([
                'company_id' => $company->id, 'module' => 'companies', 'name' => 'Sector', 'slug' => 'sector', 'path' => 'sector',
            ]);
            Categorizable::create([
                'company_id' => $company->id, 'category_id' => $category->id,
                'categorizable_type' => Company::class, 'categorizable_id' => $company->id,
            ]);
            $response = $this->getJson(route('companies.sectors.search', ['category_id' => $category->id]));
            if ($company->is($this->active)) {
                $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('companies.0.id', $company->id);
            } else {
                $response->assertNotFound();
            }
        }
    }

    public function test_module_toggle_requires_index_permission_before_any_activation_or_removal(): void
    {
        $optional = $this->module('opcional');
        $linked = $this->module('vinculado');
        CompanyModule::create(['company_id' => $this->active->id, 'module_id' => $linked->id]);
        $this->withSession(['companyModules' => ['account', 'vinculado']]);
        $before = CompanyModule::withTrashed()->orderBy('id')->get()->toArray();

        foreach ([$optional, $linked] as $module) {
            $this->postJson(route('company-modules.toggle', $module->id), ['company_id' => $this->other->id])
                ->assertForbidden()->assertSessionHas('companyModules', ['account', 'vinculado']);
            $this->assertSame($before, CompanyModule::withTrashed()->orderBy('id')->get()->toArray());
        }
    }

    public function test_authorized_direct_toggle_keeps_support_for_modules_outside_the_listing(): void
    {
        $this->grant('company-modules.index');
        $hidden = [$this->module('inactivo', 3, false), $this->module('interno', 2)];
        $this->get(route('company-modules.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('modules', 0));

        foreach ($hidden as $module) {
            foreach ([true, false] as $enabled) {
                $this->post(route('company-modules.toggle', $module->id))
                    ->assertRedirect(route('company-modules.index'))
                    ->assertSessionHas('companyModules', fn ($slugs) => in_array($module->slug, $slugs, true) === $enabled);
                $this->assertSame($enabled, CompanyModule::where('company_id', $this->active->id)
                    ->where('module_id', $module->id)->exists());
            }
        }
    }

    public function test_optional_module_changes_refresh_only_the_active_company_session(): void
    {
        $module = $this->module('opcional');
        $this->module('oculto', 3, false);
        CompanyModule::create(['company_id' => $this->other->id, 'module_id' => $module->id]);
        $this->getJson(route('company-modules.index'))->assertForbidden();
        $this->grant('company-modules.index');
        $this->get(route('company-modules.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('modules', 1)->where('modules.0.id', $module->id));
        $url = route('company-modules.toggle', $module->id);
        foreach ([true, false] as $enabled) {
            $this->post($url, ['company_id' => $this->other->id])->assertRedirect(route('company-modules.index'))
                ->assertSessionHas('companyModules', fn ($slugs) => in_array('opcional', $slugs, true) === $enabled);
            $this->assertSame($enabled, CompanyModule::where('company_id', $this->active->id)->where('module_id', $module->id)->exists());
            $this->assertTrue(CompanyModule::where('company_id', $this->other->id)->where('module_id', $module->id)->exists());
        }
    }

    private function crmAccount(Company $owner, Company $linked): CrmAccount
    {
        return CrmAccount::forceCreate([
            'company_id' => $owner->id, 'linked_company_id' => $linked->id, 'name' => 'Ficha '.$owner->id,
            'owner_id' => $this->actor->id, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            'status' => 1,
        ]);
    }

    public function test_sector_search_excludes_foreign_crm_accounts_even_with_a_local_link(): void
    {
        $this->actor->assignRole('Super Admin');
        $this->module('companies');
        $sector = Category::create([
            'company_id' => $this->active->id, 'module' => 'companies', 'name' => 'Sector', 'slug' => 'sector', 'path' => 'sector',
        ]);
        $local = $this->crmAccount($this->active, $this->other);
        $foreign = $this->crmAccount($this->other, $this->active);
        foreach ([$local, $foreign] as $account) {
            Categorizable::create([
                'company_id' => $this->active->id, 'category_id' => $sector->id,
                'categorizable_type' => CrmAccount::class, 'categorizable_id' => $account->id,
            ]);
        }
        $this->getJson(route('companies.sectors.search', ['category_id' => $sector->id]))
            ->assertOk()->assertJsonCount(1, 'crm')->assertJsonPath('crm.0.id', $local->id);
    }

    public function test_company_actions_require_route_permissions(): void
    {
        $company = $this->active->refresh();
        $before = $company->getAttributes();
        $this->postJson(route('companies.store'), [])->assertForbidden();
        $this->postJson(route('companies.status'), ['id' => $company->id])->assertForbidden();
        $this->deleteJson(route('companies.logo.delete', $company))->assertForbidden();
        $this->deleteJson(route('companies.destroy', $company))->assertForbidden();
        $this->assertSame($before, $company->refresh()->getAttributes());
    }

    public function test_directory_filter_uses_company_creation_date_not_membership_date(): void
    {
        $this->grant('companies.index');
        $this->other->forceFill(['created_at' => now()->subMonth()])->save();
        $filters = ['date_from' => now()->subDay()->toDateString(), 'date_to' => now()->toDateString()];
        $this->get(route('companies.index', $filters))->assertOk()->assertInertia(fn ($page) => $page
            ->has('companies.data', 1)->where('companies.data.0.id', $this->active->id));
        $this->getJson(route('companies.filtered-data', $filters))->assertOk()
            ->assertJsonCount(1, 'companies')->assertJsonPath('companies.0.id', $this->active->id);
    }

    public function test_global_plan_operations_require_their_specific_permissions(): void
    {
        $plan = $this->plan()->refresh();
        $before = $plan->getAttributes();
        $this->getJson(route('accounts.index'))->assertForbidden();
        $this->getJson(route('accounts.edit', $plan))->assertForbidden();
        $this->putJson(route('accounts.update', $plan), ['name' => 'Cambio'])->assertForbidden();
        $this->postJson(route('accounts.status'), ['id' => $plan->id])->assertForbidden();
        $this->deleteJson(route('accounts.destroy', $plan))->assertForbidden();
        $this->assertSame($before, $plan->refresh()->getAttributes());
    }

    private function companyData(): array
    {
        return ['name' => 'Empresa sintética', 'tradename' => 'Prueba', 'nif' => 'B12345674'];
    }

    public function test_create_permission_covers_form_and_atomic_registration_with_default_plan(): void
    {
        $plan = $this->plan();
        $this->grant('companies.create');
        $this->get(route('companies.create'))->assertOk();
        $response = $this->post(route('companies.store'), $this->companyData() + [
            'auto_link' => true, 'logo' => UploadedFile::fake()->image('empresa.png'),
        ]);
        $response->assertRedirect()->assertSessionHasNoErrors();
        $company = Company::where('nif', 'B12345674')->sole();
        $response->assertRedirect(route('companies.edit', $company))->assertSessionHas('companies',
            fn ($companies) => collect($companies)->contains('id', $company->id));
        $entry = CompanyAccount::where('company_id', $company->id)->sole();
        $this->assertEquals($plan->id, $entry->account_id);
        $this->assertSame('12.50', $entry->price);
        $this->assertTrue((bool) Workplace::where('company_id', $company->id)->sole()->featured);
        Storage::disk('public')->assertExists('companies/'.$company->logo);
        $this->assertDatabaseHas('user_companies', ['user_id' => $this->actor->id, 'company_id' => $company->id]);
    }

    public function test_plan_must_be_available_before_writing_and_explicit_price_is_zero(): void
    {
        $this->grant('companies.create');
        $url = route('companies.store');
        $inactive = $this->plan('free');
        $inactive->update(['status' => false]);
        $deleted = $this->plan('antiguo');
        $deleted->delete();
        foreach ([[], ['account_id' => $inactive->id], ['account_id' => $deleted->id], ['account_id' => 99999]] as $input) {
            $this->postJson($url, $this->companyData() + $input)->assertUnprocessable()->assertJsonValidationErrors('account_id');
        }
        $this->assertDatabaseCount('companies', 2);
        $this->assertDatabaseCount('workplaces', 0);
        $this->assertDatabaseCount('company_accounts', 0);
        $plan = $this->plan('especial');
        $this->post($url, $this->companyData() + ['account_id' => $plan->id])->assertRedirect()->assertSessionHasNoErrors();
        $entry = CompanyAccount::sole();
        $this->assertEquals($plan->id, $entry->account_id);
        $this->assertSame('0.00', $entry->price);
        $this->assertDatabaseMissing('user_companies', ['company_id' => $entry->company_id]);
    }

    public function test_late_registration_failure_rolls_back_rows_session_and_logo(): void
    {
        $this->grant('companies.create');
        $this->plan();
        $failed = false;
        Company::updating(function (Company $company) use (&$failed) {
            if ($company->isDirty('logo')) {
                $failed = true;
                throw new \RuntimeException('Fallo simulado');
            }
        });
        $this->post(route('companies.store'), $this->companyData() + [
            'auto_link' => true, 'logo' => UploadedFile::fake()->image('empresa.png'),
        ])->assertServerError()->assertSessionHas('companies', fn ($companies) => count($companies) === 2);
        $this->assertTrue($failed);
        $this->assertDatabaseCount('companies', 2);
        $this->assertDatabaseCount('user_companies', 2);
        $this->assertDatabaseCount('workplaces', 0);
        $this->assertDatabaseCount('company_accounts', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('companies'));
    }

    public function test_only_current_company_allows_logo_deletion_status_and_removal_even_for_super_admin(): void
    {
        $this->actor->assignRole('Super Admin');
        $this->crmAccount($this->active, $this->other);
        foreach ([$this->active, $this->other] as $company) {
            $company->update(['logo' => $company->id.'.png']);
            Storage::disk('public')->put('companies/'.$company->logo, 'test');
        }
        $this->deleteJson(route('companies.logo.delete', $this->other))->assertForbidden();
        $this->deleteJson(route('companies.destroy', $this->other))->assertForbidden();
        $this->postJson(route('companies.status'), ['id' => $this->other->id])->assertNotFound();
        $this->assertNotSoftDeleted($this->other);
        $this->assertTrue($this->other->refresh()->status);
        Storage::disk('public')->assertExists('companies/'.$this->other->logo);
        $this->delete(route('companies.logo.delete', $this->active))->assertSessionHas('msg');
        Storage::disk('public')->assertMissing('companies/'.$this->active->id.'.png');
        $this->assertNull($this->active->refresh()->logo);
        $this->postJson(route('companies.status'), ['id' => $this->active->id])->assertOk()->assertJsonPath('new_status', false);
        $this->get(route('companies.index'))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_active_company_deletion_removes_logo_and_ends_the_session_on_next_request(): void
    {
        $this->grant('companies.destroy', 'companies.index');
        $this->active->update(['logo' => 'local.png']);
        Storage::disk('public')->put('companies/local.png', 'test');
        $this->delete(route('companies.destroy', $this->active))->assertRedirect(route('companies.index'));
        $this->assertSoftDeleted($this->active);
        $this->assertNotSoftDeleted($this->other);
        Storage::disk('public')->assertMissing('companies/local.png');
        $this->get(route('companies.index'))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_cancellation_keeps_history_and_initial_end_date(): void
    {
        $plan = $this->plan();
        $entry = $this->subscription($this->active, $plan);
        $foreign = $this->subscription($this->other, $plan);
        $url = route('company-accounts.destroy', $entry);
        $this->deleteJson($url)->assertForbidden();
        $this->grant('company-accounts.destroy');
        $this->delete($url.'?page=2')->assertRedirect(route('company-accounts.index', ['page' => 2]))->assertSessionHas('msg');
        $this->assertSame(2, $entry->refresh()->status);
        $this->assertSame(today()->toDateString(), $entry->end_date->toDateString());
        $before = $entry->getAttributes();
        $this->travel(2)->days();
        $this->delete($url)->assertRedirect();
        $this->assertSame($before, $entry->refresh()->getAttributes());
        $this->actor->assignRole('Super Admin');
        $this->deleteJson(route('company-accounts.destroy', $foreign))->assertForbidden();
        $this->assertSame(1, $foreign->refresh()->status);
        $this->assertDatabaseCount('company_accounts', 2);
    }

    public function test_deleted_plan_keeps_its_name_slug_and_subscription_history(): void
    {
        $this->grant('accounts.create', 'accounts.update', 'accounts.destroy', 'company-accounts.index');
        $plan = $this->plan('especial');
        $other = $this->plan('otro');
        $this->subscription($this->active, $plan);
        $this->delete(route('accounts.destroy', $plan))->assertRedirect();
        foreach (['Especial', 'Especial!'] as $name) {
            $this->postJson(route('accounts.store'), ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->putJson(route('accounts.update', $other), ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->get(route('company-accounts.index'))->assertOk()->assertInertia(fn ($page) => $page->where('accounts.data.0.name', 'Especial'));
        $this->getJson(route('company-accounts.filtered-data'))->assertOk()->assertJsonPath('companies.0.name', 'Especial');
        $this->assertSame('Otro', $other->refresh()->name);
    }
}
