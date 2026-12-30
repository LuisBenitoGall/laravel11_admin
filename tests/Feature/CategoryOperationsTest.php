<?php

namespace Tests\Feature;

use App\Models\Categorizable;
use App\Models\Category;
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

class CategoryOperationsTest extends TestCase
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
        $this->actor = User::factory()->create(['isAdmin' => true, 'status' => 1]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        $modules = ['products', 'companies', 'crm', 'users'];
        foreach ($modules as $slug) {
            $module = Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
            CompanyModule::create(['company_id' => $this->active->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession(['currentCompany' => $this->active->id, 'companyModules' => $modules]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function category(string $slug, string $module = 'companies', ?Company $company = null, ?Category $parent = null): Category
    {
        return Category::create([
            'company_id' => ($company ?? $this->active)->id, 'module' => $module,
            'name' => ucfirst($slug), 'slug' => $slug, 'status' => 1, 'position' => 1,
            'parent_id' => $parent?->id, 'depth' => $parent ? 1 : 0,
            'path' => $parent ? $parent->path.'/'.$slug : $slug,
        ]);
    }

    public function test_export_respects_listing_scope_filters_and_current_data(): void
    {
        $this->category('norte', company: $this->other);
        $this->category('norte', 'crm');
        $this->category('sur');
        $url = route('categories.filtered-data', ['sectors', 'q' => 'norte', 'per_page' => 1]);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'categories');
        $this->category('norte');
        $this->category('norte-dos');
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'categories');
    }

    public function test_index_create_and_siblings_are_scoped(): void
    {
        $root = $this->category('grupo');
        $child = $this->category('norte', parent: $root);
        $excluded = $this->category('noroeste', parent: $root);
        $this->category('sur', parent: $root);
        $this->category('norte', 'users');
        $this->category('norte', company: $this->other);
        $this->get(route('categories.index', ['sectors', 'q' => 'norte']))->assertOk()
            ->assertInertia(fn ($page) => $page->where('environment', 'sectors')
                ->has('categories.data', 1)->where('categories.data.0.id', $child->id));
        $this->get(route('categories.create', ['sectors', 'parent_id' => $root->id]))->assertOk()
            ->assertInertia(fn ($page) => $page->where('defaults.parent_id', $root->id));
        $this->getJson(route('categories.siblings', [
            'sectors', 'parent_id' => $root->id, 'exclude' => $excluded->id, 'q' => 'nor',
        ]))->assertOk()->assertJsonCount(1, 'nodes')->assertJsonPath('nodes.0.id', $child->id);
        $this->getJson(route('categories.siblings', ['sectors', 'parent_id' => $this->category('otro', company: $this->other)->id]))
            ->assertJsonCount(0, 'nodes');
    }

    public function test_bulk_checks_permission_but_does_not_change_records(): void
    {
        $local = $this->category('local');
        $url = route('categories.bulk', 'sectors');
        $data = ['ids' => [$local->id], 'action' => 'deactivate'];
        $this->postJson($url, $data)->assertForbidden();
        $this->grant('categories.sectors.manage-bulk');
        $this->postJson($url, $data)->assertNoContent();
        $this->assertTrue((bool) $local->refresh()->status);
    }

    public function test_product_and_project_shortcuts_currently_render_sectors(): void
    {
        $sector = $this->category('sector');
        $this->category('producto', 'products');
        foreach (['product-categories.index', 'project-categories.index'] as $name) {
            $this->getJson(route($name))->assertForbidden();
            $this->grant($name);
            $this->get(route($name))->assertOk()->assertInertia(fn ($page) => $page
                ->where('environment', 'sectors')->has('categories.data', 1)->where('categories.data.0.id', $sector->id));
        }
    }

    public function test_translations_require_permission_company_and_module(): void
    {
        $local = $this->category('local');
        $foreign = $this->category('foreign', company: $this->other);
        $data = ['translations' => ['es' => 'Local']];
        $this->putJson(route('categories.translations.update', ['sectors', $local]), $data)->assertForbidden();
        $this->actor->assignRole('Super Admin');
        $this->putJson(route('categories.translations.update', ['sectors', $foreign]), $data)->assertForbidden();
        $this->putJson(route('categories.translations.update', ['users', $local]), $data)->assertNotFound();
        $this->assertNull($local->refresh()->translations);
        $this->assertNull($foreign->refresh()->translations);
    }

    public function test_component_aliases_are_idempotent_and_company_scoped(): void
    {
        $this->actor->assignRole('Super Admin');
        $category = $this->category('sector');
        $target = ['environment' => 'sectors', 'type' => Company::class, 'id' => $this->active->id];
        $data = $target + ['category_ids' => [$category->id, $category->id]];
        $this->postJson(route('categorizables.assign'), $data)->assertNoContent();
        $this->postJson(route('categorizables.assign'), $data)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 1);
        $this->getJson(route('categorizables.list', $target))->assertOk()
            ->assertJsonPath('category_ids', [$category->id])->assertJsonPath('items.0.breadcrumb', 'sector');
        $this->postJson(route('categorizables.unassign'), $data)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 0);
    }

    public function test_user_assignments_do_not_cross_companies(): void
    {
        $this->actor->assignRole('Super Admin');
        $user = User::factory()->create(['status' => 1]);
        $user->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        $target = ['environment' => 'users', 'type' => User::class, 'id' => $user->id];
        $first = $this->category('primera', 'users');
        $second = $this->category('segunda', 'users', $this->other);
        $this->postJson(route('categorizables.assign'), $target + ['category_id' => $first->id])->assertNoContent();
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson(route('categorizables.list', $target))->assertOk()->assertJsonCount(0, 'category_ids');
        $this->postJson(route('categorizables.assign'), $target + ['category_id' => $second->id])->assertNoContent();
        $this->getJson(route('categorizables.list', $target))->assertOk()
            ->assertJsonPath('category_ids', [$second->id])->assertJsonCount(1, 'items');
        $this->postJson(route('categorizables.unassign'), $target + ['category_id' => $second->id])->assertNoContent();
        $this->assertDatabaseCount('categorizables', 1);
        $this->assertDatabaseHas('categorizables', [
            'company_id' => $this->active->id, 'category_id' => $first->id,
            'categorizable_type' => User::class, 'categorizable_id' => $user->id,
        ]);
    }

    public function test_users_index_keeps_its_sector_fallback_while_tree_uses_users(): void
    {
        $sector = $this->category('sector');
        $user = $this->category('usuario', 'users');
        $this->grant('categories.users.view');
        $this->get(route('categories.index', 'users'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('environment', 'sectors')->has('categories.data', 1)->where('categories.data.0.id', $sector->id));
        $this->getJson(route('categories.tree', 'users'))->assertOk()
            ->assertJsonFragment(['id' => $user->id])->assertJsonMissing(['id' => $sector->id]);
    }

    public function test_translation_array_replaces_the_whole_map_and_can_be_cleared(): void
    {
        $this->grant('categories.sectors.update');
        $category = $this->category('norte');
        $url = route('categories.translations.update', ['sectors', $category]);
        foreach ([['es' => 'Región', 'en' => 'Region'], ['es' => 'Área'], []] as $translations) {
            $this->put($url, ['translations' => $translations, 'name' => 'Otro'])
                ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('msg');
            $this->assertSame($translations, json_decode($category->refresh()->translations, true, flags: JSON_THROW_ON_ERROR));
            $this->assertSame('Norte', $category->name);
        }
    }

    public function test_missing_or_invalid_translations_do_not_clear_existing_text(): void
    {
        $this->grant('categories.sectors.update');
        $category = $this->category('norte');
        $category->update(['translations' => 'Texto anterior']);
        foreach ([[], ['translations' => null], ['translations' => 'texto']] as $payload) {
            $this->putJson(route('categories.translations.update', ['sectors', $category]), $payload)
                ->assertUnprocessable()->assertJsonValidationErrors('translations');
            $this->assertSame('Texto anterior', $category->refresh()->translations);
        }
    }

    public function test_inconsistent_link_never_returns_a_foreign_category(): void
    {
        $foreign = $this->category('ajena', company: $this->other);
        Categorizable::create([
            'company_id' => $this->active->id, 'category_id' => $foreign->id,
            'categorizable_type' => Company::class, 'categorizable_id' => $this->active->id,
        ]);
        $this->getJson(route('categorizables.list', [
            'environment' => 'sectors', 'type' => Company::class, 'id' => $this->active->id,
        ]))->assertOk()->assertExactJson(['category_ids' => [], 'items' => []]);
        $this->assertDatabaseCount('categorizables', 1);
    }

    private function assertTargetAllowed(array $target, Category $category): void
    {
        $payload = $target + ['category_id' => $category->id];
        $this->postJson(route('categorizables.assign'), $payload)->assertNoContent();
        $this->getJson(route('categorizables.list', $target))->assertOk()
            ->assertJsonPath('category_ids', [$category->id]);
        $this->postJson(route('categorizables.unassign'), $payload)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 0);
    }

    public function test_only_current_commercial_links_allow_company_categories(): void
    {
        $category = $this->category('sector');
        $target = ['environment' => 'sectors', 'type' => Company::class, 'id' => $this->other->id];
        $this->assertTrue($this->actor->getAllPermissions()->isEmpty());
        $this->assertTargetDenied($target, $category);
        foreach (['customer_id', 'provider_id'] as $side) {
            $link = \App\Models\CustomerProvider::create([
                'customer_id' => $side === 'customer_id' ? $this->other->id : $this->active->id,
                'provider_id' => $side === 'provider_id' ? $this->other->id : $this->active->id,
                'status' => true, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            ]);
            $this->assertTargetAllowed($target, $category);
            $link->update(['status' => false]);
            $this->assertTargetDenied($target, $category);
            $link->update(['status' => true]);
            $link->delete();
            $this->assertTargetDenied($target, $category);
        }

        $account = new \App\Models\CrmAccount();
        $account->company_id = $this->active->id;
        $account->linked_company_id = $this->other->id;
        $account->name = 'Cuenta local';
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();
        $this->assertTargetAllowed($target, $category);
        $account->update(['status' => 0]);
        $this->assertTargetDenied($target, $category);
        $account->update(['status' => 1]);
        $this->other->update(['status' => 0]);
        $this->assertTargetDenied($target, $category);
        $this->other->update(['status' => 1]);
        $this->other->delete();
        $this->assertTargetDenied($target, $category);
    }

    public function test_users_require_current_membership_or_an_active_local_contact(): void
    {
        $user = User::factory()->create(['status' => 1]);
        $category = $this->category('grupo', 'users');
        $target = ['environment' => 'users', 'type' => User::class, 'id' => $user->id];
        $user->companies()->attach($this->other->id, ['position' => 'test']);
        $this->assertTargetDenied($target, $category);
        $user->companies()->attach($this->active->id, ['position' => 'test']);
        $this->assertTargetAllowed($target, $category);
        \App\Models\UserCompany::where('company_id', $this->active->id)->where('user_id', $user->id)->delete();
        $this->assertTargetDenied($target, $category);

        $contact = \App\Models\CrmContact::factory()->create([
            'company_id' => $this->active->id, 'user_id' => $user->id, 'status' => 1,
        ]);
        $this->assertTargetAllowed($target, $category);
        $contact->update(['status' => 0]);
        $this->assertTargetDenied($target, $category);
        $contact->update(['status' => 1]);
        $user->update(['status' => 0]);
        $this->assertTargetDenied($target, $category);
        $user->update(['status' => 1]);
        $contact->delete();
        $this->assertTargetDenied($target, $category);
    }

    public function test_unknown_types_and_mismatched_environments_are_denied(): void
    {
        $this->actor->assignRole('Super Admin');
        $category = $this->category('sector');
        foreach ([
            ['environment' => 'sectors', 'type' => 'SyntheticTarget', 'id' => 17],
            ['environment' => 'users', 'type' => Company::class, 'id' => $this->active->id],
            ['environment' => 'contacts', 'type' => User::class, 'id' => $this->actor->id],
            ['environment' => 'customers', 'type' => Company::class, 'id' => $this->active->id],
        ] as $target) {
            $this->assertTargetDenied($target, $category);
        }
        $this->assertDatabaseCount('categorizables', 0);
    }

    private function assertTargetDenied(array $target, Category $category): void
    {
        $this->getJson(route('categorizables.list', $target))->assertForbidden();
        foreach (['assign', 'unassign'] as $action) {
            $this->postJson(route('categorizables.'.$action), $target + ['category_id' => $category->id])
                ->assertForbidden();
        }
    }

    public function test_missing_targets_block_the_entire_batch_in_both_directions(): void
    {
        $this->actor->assignRole('Super Admin');
        foreach ([User::class => 'users', Company::class => 'companies'] as $type => $module) {
            $existing = $type === User::class ? $this->actor->id : $this->active->id;
            $missing = $type::withTrashed()->max('id') + 1;
            $category = $this->category('grupo-'.$module, $module);
            $payload = [
                'environment' => $type === User::class ? 'users' : 'sectors',
                'categorizable_type' => $type,
                'categorizable_ids' => [$existing, $missing],
                'category_ids' => [$category->id],
            ];
            $valid = array_replace($payload, ['categorizable_ids' => [$existing]]);
            $this->postJson(route('categorizables.assign'), $payload)->assertForbidden();
            $this->assertDatabaseCount('categorizables', 0);
            $this->postJson(route('categorizables.assign'), $valid)->assertNoContent();
            $this->postJson(route('categorizables.unassign'), $payload)->assertForbidden();
            $this->assertDatabaseCount('categorizables', 1);
            $this->postJson(route('categorizables.unassign'), $valid)->assertNoContent();
            $this->assertDatabaseCount('categorizables', 0);
        }
    }

    public function test_mixed_batches_only_process_active_local_categories_for_the_module(): void
    {
        $users = User::factory()->count(2)->create(['status' => 1])->each(function ($user) {
            $user->companies()->attach($this->active->id, ['position' => 'test']);
        })->modelKeys();
        $valid = $this->category('grupo', 'users');
        $inactive = $this->category('pausa', 'users');
        $wrong = $this->category('sector');
        $foreign = $this->category('ajena', 'users', $this->other);
        $inactive->update(['status' => 0]);
        $target = ['environment' => 'users', 'categorizable_type' => User::class, 'categorizable_ids' => $users];
        $invalid = [$inactive->id, $wrong->id, $foreign->id];
        $this->postJson(route('categorizables.assign'), $target + ['category_ids' => $invalid])->assertUnprocessable();
        $this->assertDatabaseCount('categorizables', 0);
        $data = $target + ['category_ids' => [...$invalid, $valid->id]];
        $this->postJson(route('categorizables.assign'), $data)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 2);
        foreach ($users as $id) {
            $this->assertDatabaseHas('categorizables', [
                'company_id' => $this->active->id, 'category_id' => $valid->id,
                'categorizable_type' => User::class, 'categorizable_id' => $id,
            ]);
        }
        $valid->update(['status' => 0]);
        $this->postJson(route('categorizables.unassign'), $data)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 2);
        $valid->update(['status' => 1]);
        $this->postJson(route('categorizables.unassign'), $data)->assertNoContent();
        $this->assertDatabaseCount('categorizables', 0);
    }
}
