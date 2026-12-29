<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\CompanySetting;
use App\Models\Module;
use App\Models\Product;
use App\Models\ProductPattern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $active;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        foreach (['products', 'companies', 'crm'] as $slug) {
            $module = Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
            CompanyModule::create(['company_id' => $this->active->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['products', 'companies'],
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

    #[\PHPUnit\Framework\Attributes\TestWith(['products.index'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['products.filtered-data'])]
    public function test_product_authorship_queries_are_bounded(string $route): void
    {
        $this->grant('module_products', 'products.index');
        $editor = User::factory()->create();
        $editor->phones()->create(['e164' => '+12025550123']);
        \App\Models\UserImage::create([
            'user_id' => $editor->id, 'image' => 'editor.png', 'public' => true, 'featured' => true,
        ]);
        $this->product($this->other);
        $local = $this->product($this->active);
        $local->update(['updated_by' => $editor->id]);
        $url = route($route, ['ref' => 'REF-', 'per_page' => 10]);
        $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => (new \App\Http\Middleware\HandleInertiaRequests())->version(request())];
        $reads = 0;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$reads) {
            if (preg_match('/\bfrom\s+[\x60"]?(users|user_images|phones)\b/i', $query->sql)) {
                $reads++;
            }
        });

        foreach ([1, 10] as $size) {
            for ($i = 2; $i <= $size; $i++) {
                $local->replicate()->forceFill([
                    'name' => "Item $i", 'slug' => "item-$i", 'ref' => "REF-$i",
                ])->save();
            }
            $reads = 0;
            if ($route === 'products.index') {
                $response = $this->get($url, $headers)->assertOk();
                $response->assertJsonPath('props.table.rows.meta.total', $size);
                $rows = $response->json('props.table.rows.data');
            } else {
                $rows = $this->getJson($url)->assertOk()->json('products');
            }
            self::assertCount($size, $rows);
            self::assertSame($local->id, $rows[0]['id']);
            foreach ($rows as $row) {
                self::assertSame($this->actor->id, $row['created_by']['id']);
                self::assertSame($editor->id, $row['updated_by']['id']);
                self::assertStringEndsWith('/users/editor.png', $row['updated_by']['avatar']);
                self::assertSame(1, $row['updated_by']['phones_count']);
            }
            if ($size === 1) {
                self::assertGreaterThan(0, $reads);
                $baseline = $reads;
            } else {
                self::assertLessThanOrEqual($baseline, $reads);
            }
        }
    }

    public function test_product_creation_export_and_soft_delete_use_active_company(): void
    {
        $this->grant('module_products', 'products.create', 'products.index', 'products.destroy');
        $this->product($this->other);
        $response = $this->post(route('products.store'), [
            'company_id' => $this->other->id, 'name' => 'Local', 'type' => 'p', 'status' => true,
        ]);
        $response->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::where('company_id', $this->active->id)->sole();
        $response->assertRedirect(route('products.edit', $product));
        $url = route('products.filtered-data', ['company_id' => $this->other->id]);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.id', $product->id);
        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
        $this->assertSoftDeleted($product);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'products');
    }

    public function test_products_require_the_module_and_action_permission(): void
    {
        $this->getJson(route('products.filtered-data'))->assertForbidden();
        $this->grant('products.index');
        $this->withSession(['companyModules' => ['companies']])->get(route('products.index'))
            ->assertRedirect(route('dashboard.index'));
    }

    private function pattern(Company $company): ProductPattern
    {
        return ProductPattern::create([
            'company_id' => $company->id, 'name' => 'Patrón', 'slug' => 'patron', 'status' => true,
            'pattern' => json_encode([['type' => 'digits', 'ndigits' => 7]]),
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
    }

    public function test_numeric_preview_filter_never_includes_foreign_patterns(): void
    {
        $this->superAdmin();
        $mine = $this->pattern($this->active);
        $foreign = $this->pattern($this->other);
        $url = route('product-patterns.filtered-data', ['preview' => '7']);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'patterns')->assertJsonPath('patterns.0.id', $mine->id);
        $this->withSession(['currentCompany' => $this->other->id])->getJson($url)
            ->assertOk()->assertJsonCount(1, 'patterns')->assertJsonPath('patterns.0.id', $foreign->id);
    }

    public function test_pattern_changes_respect_the_company_and_are_visible_in_exports(): void
    {
        $this->superAdmin();
        $foreign = $this->pattern($this->other);
        $this->postJson(route('product-patterns.status'), ['id' => $foreign->id])->assertNotFound();
        $this->deleteJson(route('product-patterns.destroy', $foreign))->assertForbidden();
        $this->assertNotSoftDeleted($foreign);
        $this->assertTrue($foreign->fresh()->status);

        $data = ['name' => 'Serie', 'segments' => [['type' => 'digits']], 'ndigits' => 4, 'status' => true];
        $this->post(route('product-patterns.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $pattern = ProductPattern::where('company_id', $this->active->id)->sole();
        $this->assertSame(4, json_decode($pattern->pattern, true)[0]['ndigits']);
        $this->put(route('product-patterns.update', $pattern), ['name' => 'Serie B', 'status' => true])
            ->assertRedirect(route('product-patterns.edit', $pattern));
        $url = route('product-patterns.filtered-data');
        $this->getJson($url)->assertOk()->assertJsonPath('patterns.0.name', 'Serie B');
        $this->delete(route('product-patterns.destroy', $pattern))->assertRedirect(route('product-patterns.index'));
        $this->assertSoftDeleted($pattern);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'patterns');
    }

    private function category(Company $company, string $module = 'companies'): Category
    {
        return Category::create(['company_id' => $company->id, 'module' => $module, 'name' => 'Sector',
            'slug' => 'sector', 'path' => 'sector', 'depth' => 0, 'position' => 1, 'status' => 1]);
    }

    public function test_category_toggle_requires_permission(): void
    {
        $category = $this->category($this->active);
        $url = route('categories.status', 'sectors');
        $this->postJson($url, ['id' => $category->id])->assertForbidden();
        $this->assertTrue((bool) $category->fresh()->status);
        $this->grant('categories.sectors.update');
        $this->postJson($url, ['id' => $category->id])->assertOk()->assertJsonPath('new_status', false);
        $this->assertFalse((bool) $category->fresh()->status);
    }

    public function test_category_toggle_requires_current_company_and_environment(): void
    {
        $this->superAdmin();
        $url = route('categories.status', 'sectors');
        foreach ([$this->category($this->other), $this->category($this->active, 'crm')] as $category) {
            $this->postJson($url, ['id' => $category->id])->assertNotFound();
            $this->assertTrue((bool) $category->fresh()->status);
        }
    }

    private function settings(): array
    {
        return ['company_id' => $this->other->id, 'customers_management' => true, 'providers_management' => true,
            'validate_nif' => false, 'require_2fa' => true, 'public_catalogue' => true, 'accounting_account_digits' => 9,
            'pattern_budgets' => false, 'pattern_sales' => false, 'pattern_purchases' => false,
            'pattern_deliveries' => false, 'pattern_projects' => false, 'pattern_invoices' => false,
            'emails' => ['contacto@example.test', 'contacto@example.test']];
    }

    public function test_denied_settings_write_creates_no_record(): void
    {
        $this->putJson(route('company-settings.update'), $this->settings())->assertForbidden();
        $this->assertDatabaseCount('company_settings', 0);
    }

    public function test_invalid_settings_write_creates_no_record(): void
    {
        $this->grant('company-settings.update');
        $this->putJson(route('company-settings.update'), ['accounting_account_digits' => 0] + $this->settings())
            ->assertUnprocessable()->assertJsonValidationErrors('accounting_account_digits');
        $this->assertDatabaseCount('company_settings', 0);
    }

    public function test_settings_are_saved_and_refreshed_only_for_the_active_company(): void
    {
        $this->grant('company-settings.update', 'company-settings.index');
        $this->put(route('company-settings.update'), $this->settings())
            ->assertSessionHasNoErrors()->assertRedirect(route('company-settings.index'))
            ->assertSessionHas('companySettings', fn ($setting) => $setting?->public_catalogue === true);
        $setting = CompanySetting::sole();
        $this->assertSame($this->active->id, $setting->company_id);
        $this->assertSame(['contacto@example.test'], $setting->emails);
        $this->get(route('company-settings.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->where('setting.company_id', $this->active->id));
    }

    public function test_private_quick_view_needs_index_permission_and_active_company(): void
    {
        $product = $this->product($this->active);
        $foreign = $this->product($this->other);
        $url = route('products.show', $product);
        $this->getJson($url)->assertForbidden();
        $this->grant('products.index');
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $product->id);
        $this->getJson(route('products.show', $foreign))->assertNotFound();
    }

    public function test_update_requires_its_own_permission_and_preserves_unedited_fields(): void
    {
        $product = $this->product($this->active);
        $foreign = $this->product($this->other);
        $url = route('products.update', $product);
        $data = ['name' => 'Renombrado', 'manual_ref' => 'M-42', 'production_status' => '10',
            'status' => false, 'company_id' => $this->other->id, 'description' => 'No cambiar', 'on_sale' => false];
        $this->grant('products.edit', 'products.index');
        $this->putJson($url, $data)->assertForbidden();
        $this->assertSame('Artículo', $product->fresh()->name);
        $this->grant('products.update');
        $this->putJson(route('products.update', $foreign), $data)->assertNotFound();
        $this->assertSame('Artículo', $foreign->fresh()->name);
        $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('products.edit', $product));
        $product->refresh();
        $this->assertSame('Renombrado', $product->name);
        $this->assertSame('renombrado', $product->slug);
        $this->assertSame('M-42', $product->manual_ref);
        $this->assertSame(10, $product->production_status);
        $this->assertFalse($product->status);
        $this->assertTrue($product->on_sale);
        $this->assertSame('Descripción', $product->description);
        $this->assertSame('p', $product->type);
        $this->assertSame('REF-1', $product->ref);
        $this->assertSame($this->active->id, $product->company_id);
    }

    public function test_manual_reference_is_unique_only_within_the_active_company(): void
    {
        $this->superAdmin();
        $product = $this->product($this->active);
        $this->product($this->other)->update(['manual_ref' => 'Libre']);
        Product::create(['company_id' => $this->active->id, 'name' => 'Segundo', 'slug' => 'segundo',
            'manual_ref' => 'Ocupada', 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id]);
        $url = route('products.update', $product);
        $this->putJson($url, ['name' => 'Cambio', 'manual_ref' => 'Ocupada', 'production_status' => 999])
            ->assertUnprocessable()->assertJsonValidationErrors(['manual_ref', 'production_status']);
        $this->assertSame('Artículo', $product->fresh()->name);
        $this->put($url, ['name' => 'Segundo', 'manual_ref' => 'Libre'])->assertSessionHasNoErrors();
        $this->assertSame('Libre', $product->fresh()->manual_ref);
        $this->assertNotSame('segundo', $product->fresh()->slug);
        $this->assertTrue($product->fresh()->status);
    }

    public function test_category_tree_limits_results_to_the_company_and_environment(): void
    {
        $this->grant('categories.sectors.view');
        $local = $this->category($this->active);
        $this->category($this->other);
        $this->category($this->active, 'crm');
        $this->getJson(route('categories.tree', 'sectors'))->assertOk()
            ->assertJsonCount(1, 'nodes')->assertJsonPath('nodes.0.id', $local->id);
    }

    public function test_category_edits_must_use_the_correct_environment(): void
    {
        $this->superAdmin();
        $category = $this->category($this->active, 'crm');
        $this->get(route('categories.edit', ['sectors', $category]))->assertNotFound();
        $this->deleteJson(route('categories.destroy', ['sectors', $category]))->assertNotFound();
        $this->assertNotSoftDeleted($category);
    }

    public function test_category_creation_rename_and_delete_preserve_the_tree(): void
    {
        $this->grant('categories.sectors.create', 'categories.sectors.update', 'categories.sectors.delete');
        $parent = $this->category($this->active);
        $foreign = $this->category($this->other);
        $url = route('categories.store', 'sectors');
        $this->postJson($url, ['name' => 'Hoja', 'parent_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->post($url, ['name' => 'Hoja', 'parent_id' => $parent->id, 'status' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $child = Category::where('parent_id', $parent->id)->sole();
        $this->assertSame('sector/hoja', $child->path);
        $this->put(route('categories.update', ['sectors', $parent]), ['name' => 'Nuevo', 'status' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('nuevo/hoja', $child->fresh()->path);
        $this->delete(route('categories.destroy', ['sectors', $child]))->assertRedirect();
        $this->assertSoftDeleted($child);
        $this->assertNotSoftDeleted($parent);
    }

    public function test_category_edit_and_move_recalculate_only_the_local_branch(): void
    {
        $branch = $this->category($this->active);
        $foreign = $this->category($this->other);
        $root = Category::create([
            'company_id' => $this->active->id, 'module' => 'companies', 'name' => 'Grupo',
            'slug' => 'grupo', 'path' => 'grupo', 'depth' => 0, 'position' => 1, 'status' => 1,
        ]);
        $leaf = fn (Category $parent) => Category::create([
            'company_id' => $parent->company_id, 'module' => 'companies', 'name' => 'Hoja',
            'slug' => 'hoja', 'path' => 'sector/hoja', 'depth' => 1, 'position' => 1,
            'parent_id' => $parent->id, 'status' => 1,
        ]);
        $child = $leaf($branch);
        $otherChild = $leaf($foreign);
        $before = $otherChild->refresh()->getAttributes();
        $edit = route('categories.edit', ['sectors', $branch]);
        $move = route('categories.move', ['sectors', $branch]);
        $payload = ['parent_id' => $root->id, 'position' => 3];

        $this->getJson($edit)->assertForbidden();
        $this->patchJson($move, $payload)->assertForbidden();
        $this->assertNull($branch->refresh()->parent_id);
        $this->grant('categories.sectors.update');
        $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/Category/Upsert')->where('mode', 'edit')
            ->where('environment', 'sectors')->where('category.id', $branch->id));
        $this->patchJson($move, $payload)->assertNoContent();

        $this->assertDatabaseHas('categories', $payload + [
            'id' => $branch->id, 'path' => 'grupo/sector', 'depth' => 1,
        ]);
        $this->assertDatabaseHas('categories', [
            'id' => $child->id, 'parent_id' => $branch->id, 'path' => 'grupo/sector/hoja', 'depth' => 2,
        ]);
        $this->assertSame($before, $otherChild->refresh()->getAttributes());
        $this->assertNull($foreign->refresh()->parent_id);
    }

    public function test_product_edit_reflects_only_active_local_patterns_after_each_status_change(): void
    {
        $product = $this->product($this->active);
        $local = $this->pattern($this->active);
        $foreign = $this->pattern($this->other);
        $before = $foreign->refresh()->getAttributes();
        $edit = route('products.edit', $product);
        $status = route('product-patterns.status');
        $payload = ['id' => $local->id, 'company_id' => $this->other->id];

        $this->getJson($edit)->assertForbidden();
        $this->grant('products.edit');
        $this->postJson($status, $payload)->assertForbidden();
        $this->assertTrue($local->refresh()->status);
        $this->grant('product-patterns.edit');

        foreach ([false, true] as $enabled) {
            $this->postJson($status, $payload)->assertOk()
                ->assertJsonPath('success', true)->assertJsonPath('new_status', $enabled);
            $this->assertSame($enabled, $local->refresh()->status);
            $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
                ->component('Admin/Product/Edit')->where('product.id', $product->id)
                ->where('product.company_id', $this->active->id)
                ->where('patterns', $enabled ? [$local->id => $local->name] : []));
            $this->assertSame($before, $foreign->refresh()->getAttributes());
        }
    }

    public function test_category_move_rejects_cycles_and_foreign_parents(): void
    {
        $this->superAdmin();
        $parent = $this->category($this->active);
        $foreign = $this->category($this->other);
        $child = Category::create(['company_id' => $this->active->id, 'module' => 'companies', 'name' => 'Hoja',
            'slug' => 'hoja', 'path' => 'sector/hoja', 'depth' => 1, 'position' => 1, 'parent_id' => $parent->id]);
        $url = route('categories.move', ['sectors', $parent]);
        $this->patchJson($url, ['parent_id' => $foreign->id])->assertNotFound();
        foreach ([$parent, $child] as $target) {
            $this->patchJson($url, ['parent_id' => $target->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        }
        $this->assertNull($parent->fresh()->parent_id);
        $this->assertSame('sector/hoja', $child->fresh()->path);
    }

    public function test_invalid_pattern_segments_are_rejected_without_writing(): void
    {
        $this->grant('product-patterns.create');
        $url = route('product-patterns.store');
        $this->postJson($url, ['name' => 'Sin segmentos'])->assertUnprocessable()->assertJsonValidationErrors('segments');
        $this->post($url, ['name' => 'Sin dígitos', 'segments' => [['type' => 'text', 'value' => 'REF']]])
            ->assertRedirect(route('product-patterns.create'))->assertSessionHas('alert');
        $this->assertDatabaseCount('product_patterns', 0);
    }
}
