<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessAdministrationTest extends TestCase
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
        Storage::fake('catalog');
        Storage::disk('catalog')->makeDirectory('json');
        $this->app->useStoragePath(Storage::disk('catalog')->path(''));
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        $module = Module::firstOrCreate(['slug' => 'settings'], [
            'name' => 'settings', 'label' => 'settings', 'color' => '#3788d8', 'icon' => 'box',
            'level' => '2', 'translations' => ['es' => 'Cuenta'], 'status' => 1,
        ]);
        foreach ([$this->active, $this->other] as $company) {
            CompanyModule::create(['company_id' => $company->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companies' => [$this->active, $this->other], 'companyModules' => ['settings'], 'locale' => 'es',
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function role(string $name = 'Local'): Role
    {
        return Company::saveCompanyRole($name, $this->active->id);
    }

    public function test_local_role_creation_validation_and_directory(): void
    {
        $this->grant('roles.create', 'roles.index', 'roles.edit', 'roles.update', 'roles.destroy');
        $this->get(route('roles.create'))->assertOk()->assertInertia(fn ($page) => $page->where('is_superadmin', false));
        $this->post(route('roles.store'), ['name' => 'Ventas', 'universal' => false])->assertRedirect();
        $role = Role::whereName($this->active->id.'/Ventas')->firstOrFail();
        $this->postJson(route('roles.store'), ['name' => 'Ventas'])->assertJsonValidationErrors('name');
        Company::saveCompanyRole('Ventas', $this->other->id);
        Company::saveCompanyRole('General', null, null, true);
        $this->get(route('roles.index'))->assertOk()->assertInertia(fn ($page) => $page->has('roles.data', 1));
        $this->getJson(route('roles.filtered-data'))->assertJsonCount(1, 'roles')->assertJsonPath('roles.0.id', $role->id);
        $this->get(route('roles.edit', $role))->assertOk();
        $this->put(route('roles.update', $role), ['description' => 'Equipo'])->assertRedirect();
        $this->assertSame('Equipo', $role->refresh()->description);
        $this->delete(route('roles.destroy', $role))->assertRedirect();
        $this->assertModelMissing($role);
    }

    private function denied(Role $role): void
    {
        $id = Permission::findOrCreate('demo.index')->id;
        $this->getJson(route('roles.edit', $role))->assertForbidden();
        $this->putJson(route('roles.update', $role), ['description' => 'Cambio'])->assertForbidden();
        $this->postJson(route('roles.set-permission', $role), ['permission_id' => $id, 'assigned' => true])->assertForbidden();
        $this->postJson(route('roles.set-multiple-permissions', $role), ['permissions' => [$id], 'assigned' => true])->assertForbidden();
        $this->deleteJson(route('roles.destroy', $role))->assertForbidden();
        $this->assertNull($role->refresh()->description);
        $this->assertCount(0, $role->permissions);
    }

    public function test_universal_and_foreign_roles_are_not_local_even_with_all_role_permissions(): void
    {
        $this->grant('roles.create', 'roles.edit', 'roles.update', 'roles.destroy');
        $this->postJson(route('roles.store'), ['name' => 'General', 'universal' => true])->assertRedirect(route('error.403'))->assertSessionHas('alert');
        $this->assertDatabaseMissing('roles', ['name' => 'General']);
        $this->denied(Company::saveCompanyRole('General', null, null, true));
        $this->denied(Role::findByName('Super Admin'));
        $this->denied(Company::saveCompanyRole('Otra', $this->other->id));
    }

    public function test_super_admin_manages_global_roles_but_not_foreign_roles(): void
    {
        $this->actor->assignRole('Super Admin');
        $this->denied(Company::saveCompanyRole('Otra', $this->other->id));
        $this->get(route('roles.create'))->assertOk()->assertInertia(fn ($page) => $page->where('is_superadmin', true));
        $this->post(route('roles.store'), ['name' => 'General', 'universal' => true])->assertRedirect();
        $global = Role::whereName('General')->whereNull('company_id')->firstOrFail();
        $this->assertTrue((bool) $global->universal);
        $this->getJson(route('roles.filtered-data'))->assertOk()->assertJsonCount(2, 'roles');
        foreach ([$global, Role::findByName('Super Admin')] as $role) {
            $this->get(route('roles.edit', $role))->assertOk();
            $this->put(route('roles.update', $role), ['description' => 'Equipo'])->assertRedirect();
            $this->assertSame('Equipo', $role->refresh()->description);
        }
        $this->delete(route('roles.destroy', $global))->assertRedirect();
        $this->assertModelMissing($global);
    }

    public function test_role_export_cache_separates_company_and_super_admin_visibility(): void
    {
        $this->grant('roles.index');
        $local = $this->role();
        $other = Company::saveCompanyRole('Otra', $this->other->id);
        Company::saveCompanyRole('General', null, null, true);
        $url = route('roles.filtered-data');
        $this->actor->assignRole('Super Admin');
        $this->getJson($url)->assertJsonCount(3, 'roles');
        $this->actor->removeRole('Super Admin');
        $this->getJson($url)->assertJsonCount(1, 'roles')->assertJsonPath('roles.0.id', $local->id);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson($url)->assertJsonCount(1, 'roles')->assertJsonPath('roles.0.id', $other->id);
    }

    public function test_individual_and_bulk_assignment_preserve_unrelated_permissions(): void
    {
        $this->grant('roles.update');
        $role = $this->role();
        $a = Permission::findOrCreate('demo.index')->id;
        $b = Permission::findOrCreate('demo.edit')->id;
        $single = route('roles.set-permission', $role);
        $bulk = route('roles.set-multiple-permissions', $role);
        $this->post($single, ['permission_id' => $a, 'assigned' => true])->assertRedirect();
        $this->postJson($bulk, ['permissions' => [$b, 99999], 'assigned' => true])->assertUnprocessable();
        $this->assertSame([$a], $role->permissions()->pluck('permissions.id')->all());
        foreach ([true, false] as $assigned) {
            $this->postJson($bulk, ['permissions' => [$b], 'assigned' => $assigned])->assertOk()->assertJsonPath('success', true);
            $this->assertEqualsCanonicalizing($assigned ? [$a, $b] : [$a], $role->permissions()->pluck('permissions.id')->all());
        }
        $this->post($single, ['permission_id' => $a, 'assigned' => false])->assertRedirect();
        $this->assertCount(0, $role->refresh()->permissions);
    }

    private function moduleData(): array
    {
        return ['name' => 'Demo', 'level' => 3, 'label' => 'Demo', 'color' => '#3788d8', 'icon' => 'box', 'status' => true];
    }

    public function test_catalog_permissions_and_settings_module_are_required(): void
    {
        $this->denied($this->role());
        foreach (['roles', 'modules', 'functionalities', 'permissions'] as $prefix) {
            $this->getJson(route($prefix.'.index'))->assertForbidden();
            $this->postJson(route($prefix.'.store'), $this->moduleData())->assertForbidden();
            $this->grant($prefix.'.index');
        }
        $this->assertDatabaseMissing('modules', ['slug' => 'demo']);
        $module = Module::whereSlug('settings')->firstOrFail();
        $this->postJson(route('modules.status'), ['id' => $module->id])->assertForbidden();
        $this->putJson(route('modules.update', $module), $this->moduleData())->assertForbidden();
        $this->deleteJson(route('modules.destroy', $module))->assertForbidden();
        $this->assertTrue((bool) $module->refresh()->status);
        $this->assertSame('settings', $module->slug);
        $this->assertFileDoesNotExist(storage_path('json/secondary-menu.json'));
        $this->withSession(['companyModules' => []]);
        foreach (['roles', 'modules', 'functionalities', 'permissions'] as $prefix) {
            $this->get(route($prefix.'.index'))->assertRedirect(route('dashboard.index'));
        }
    }

    public function test_module_lifecycle_keeps_initial_permission_and_rejects_collisions(): void
    {
        $this->grant('modules.index', 'modules.create', 'modules.edit', 'modules.update', 'modules.destroy');
        $this->get(route('modules.create'))->assertOk();
        $data = $this->moduleData();
        $this->post(route('modules.store'), $data)->assertRedirect();
        $m = Module::whereSlug('demo')->firstOrFail();
        $this->assertStringContainsString('demo', file_get_contents(storage_path('json/secondary-menu.json')));
        $this->postJson(route('modules.store'), ['name' => 'Demo!'] + $data)->assertJsonValidationErrors('name');
        $this->get(route('modules.index'))->assertOk();
        $this->getJson(route('modules.filtered-data'))->assertOk()->assertJsonFragment(['id' => $m->id]);
        $this->get(route('modules.edit', $m))->assertOk();
        $this->putJson(route('modules.update', $m), ['name' => 'Settings'] + $data)->assertJsonValidationErrors('name');
        $this->put(route('modules.update', $m), ['name' => 'Equipo'] + $data)->assertRedirect();
        $this->assertSame('equipo', $m->refresh()->slug);
        $this->assertDatabaseHas('permissions', ['name' => 'module_demo']);
        $this->assertDatabaseMissing('permissions', ['name' => 'module_equipo']);
        $this->postJson(route('modules.status'), ['id' => $m->id])->assertOk();
        $this->assertFalse((bool) $m->refresh()->status);
        $this->delete(route('modules.destroy', $m))->assertRedirect();
        $this->assertSoftDeleted($m);
        $this->postJson(route('modules.status'), ['id' => $m->id])->assertNotFound();
    }

    public function test_module_edit_exposes_the_separate_functionality_delete_permission(): void
    {
        $this->grant('modules.edit', 'functionalities.index');
        $module = Module::whereSlug('settings')->firstOrFail();
        $functionality = \App\Models\Functionality::create([
            'module_id' => $module->id, 'name' => 'Demo', 'slug' => 'demo', 'label' => 'Demo',
        ]);
        $edit = route('modules.edit', [$module, 'functionalities']);
        $delete = route('functionalities.destroy', $functionality);

        $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
            ->where('permissions', fn ($permissions) => $permissions['functionalities.destroy'] === false));
        $this->deleteJson($delete)->assertForbidden();
        $this->assertNotSoftDeleted($functionality);

        $this->grant('functionalities.destroy');
        $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
            ->where('permissions', fn ($permissions) => $permissions['functionalities.destroy'] === true));
        $this->delete($delete)->assertRedirect($edit);
        $this->assertSoftDeleted($functionality);
    }

    public function test_functionality_and_permission_lifecycle_and_missing_targets(): void
    {
        $this->grant('functionalities.create', 'functionalities.index', 'functionalities.edit', 'functionalities.update',
            'functionalities.destroy', 'permissions.create', 'permissions.index', 'permissions.destroy');
        $data = ['module_id' => Module::whereSlug('settings')->firstOrFail()->id, 'name' => 'Demo', 'label' => 'Datos'];
        $this->postJson(route('functionalities.store'), $data)->assertRedirect(route('error.403'))->assertSessionHas('alert');
        $this->assertDatabaseMissing('functionalities', ['slug' => 'demo']);
        $this->grant('modules.edit');
        $this->postJson(route('functionalities.store'), ['module_id' => 99999] + $data)->assertJsonValidationErrors('module_id');
        $this->post(route('functionalities.store'), $data)->assertRedirect();
        $f = \App\Models\Functionality::whereSlug('demo')->firstOrFail();
        $this->assertDatabaseHas('permissions', ['name' => 'demo.index']);
        $this->assertStringContainsString('demo', file_get_contents(storage_path('json/functionalities.json')));
        foreach (['index', 'filtered-data'] as $action) {
            $this->getJson(route('functionalities.'.$action, ['module_id' => $f->module_id]))->assertOk()->assertJsonFragment(['id' => $f->id]);
        }
        $this->get(route('functionalities.edit', $f))->assertOk();
        $this->put(route('functionalities.update', $f), ['label' => 'Nueva'])->assertRedirect();
        $this->assertSame('nueva', $f->refresh()->label);
        $this->get(route('permissions.create'))->assertOk();
        $this->postJson(route('permissions.store'), ['name' => 'Extra', 'functionality' => 99999])->assertJsonValidationErrors('functionality');
        $this->post(route('permissions.store'), ['name' => 'Extra', 'functionality' => $f->id])->assertRedirect();
        $permission = Permission::findByName('demo.extra');
        $this->get(route('permissions.index'))->assertOk();
        $this->getJson(route('permissions.filtered-data'))->assertOk()->assertJsonFragment(['id' => $permission->id]);
        $this->actor->givePermissionTo($permission);
        $this->role()->givePermissionTo($permission);
        $this->delete(route('permissions.destroy', $permission))->assertRedirect();
        $this->assertModelMissing($permission);
        foreach (['role_has_permissions', 'model_has_permissions'] as $table) {
            $this->assertDatabaseMissing($table, ['permission_id' => $permission->id]);
        }
        $this->delete(route('functionalities.destroy', $f))->assertRedirect();
        $this->assertSoftDeleted($f);
        $this->assertDatabaseHas('permissions', ['name' => 'demo.index']);
        $this->postJson(route('permissions.store'), ['name' => 'Extra', 'functionality' => $f->id])->assertJsonValidationErrors('functionality');
    }
}
