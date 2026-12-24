<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Module;
use App\Models\Product;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductCompanyContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_must_switch_company_before_managing_products(): void
    {
        $actor = User::factory()->create(['isAdmin' => true]);
        $actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
        [$a, $b] = Company::factory()->count(2)->create(['created_by' => $actor->id, 'status' => 1]);
        $actor->companies()->attach([$a->id, $b->id], ['position' => 'test']);
        Module::firstOrCreate(['slug' => 'products'], [
            'name' => 'products', 'label' => 'products', 'color' => '#3788d8',
            'icon' => 'box', 'level' => '2', 'translations' => ['es' => 'Productos'], 'status' => 1,
        ]);
        $product = Product::create([
            'company_id' => $b->id, 'name' => 'Product B', 'slug' => 'product-b',
            'created_by' => $actor->id, 'updated_by' => $actor->id, 'status' => false,
        ]);

        $this->actingAs($actor)->withSession(['currentCompany' => $a->id]);
        $this->getJson(route('products.show', $product))->assertNotFound()->assertDontSee('Product B');
        $this->getJson(route('products.edit', $product))->assertNotFound();
        $this->postJson(route('products.status'), ['id' => $product->id])->assertNotFound();
        $this->deleteJson(route('products.destroy', $product))->assertNotFound();
        $this->assertNotSoftDeleted($product);
        self::assertFalse($product->fresh()->status);
        self::assertFalse($actor->can('update', $product));
        self::assertFalse($actor->can('delete', $product));

        $this->withSession(['currentCompany' => $b->id])
            ->postJson(route('products.status'), ['id' => $product->id])->assertOk();
        self::assertTrue($product->fresh()->status);
        self::assertTrue($actor->can('update', $product));
        self::assertTrue($actor->can('viewAny', Product::class));
    }

    public function test_public_catalog_requires_an_active_product_for_sale_and_a_public_company(): void
    {
        $owner = new Company();
        $owner->catalog_public = true;
        $product = new Product(['company_id' => 2, 'status' => true, 'on_sale' => true]);
        $product->setRelation('company', $owner);
        app(CompanyContext::class)->set(1);
        $gate = \Illuminate\Support\Facades\Gate::forUser(null);
        self::assertTrue($gate->allows('view', $product));
        $product->on_sale = false;
        self::assertFalse($gate->allows('view', $product));
        $product->on_sale = true;
        $owner->catalog_public = false;
        self::assertFalse($gate->allows('view', $product));
    }
}
