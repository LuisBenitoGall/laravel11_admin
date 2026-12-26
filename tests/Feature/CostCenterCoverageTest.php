<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CostCenter;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CostCenterCoverageTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $company;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->company, $this->other] = Company::factory()->count(2)->create([
            'created_by' => $this->actor->id, 'status' => 1,
        ]);
        $this->actor->companies()->attach([$this->company->id, $this->other->id], ['position' => 'test']);
        Module::firstOrCreate(['slug' => 'companies'], [
            'name' => 'companies', 'label' => 'companies', 'color' => '#3788d8',
            'icon' => 'box', 'level' => '2', 'translations' => ['es' => 'Empresas'], 'status' => 1,
        ]);
        Role::findOrCreate('Super Admin', 'web');
        foreach (['create', 'edit', 'update'] as $action) {
            Permission::findOrCreate('cost-centers.'.$action, 'web');
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->company->id, 'companyModules' => ['companies'],
        ]);
    }

    public function test_create_edit_and_update_in_the_active_company(): void
    {
        $this->actor->givePermissionTo(['cost-centers.create', 'cost-centers.edit', 'cost-centers.update']);
        $response = $this->post(route('cost-centers.store'), [
            'name' => 'Centro uno', 'code' => '101', 'company_id' => $this->other->id,
        ]);
        $response->assertSessionHasNoErrors();
        $center = CostCenter::where('company_id', $this->company->id)->sole();
        $edit = route('cost-centers.edit', $center);
        $response->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/CostCenter/Edit')
            ->where('costCenter.id', $center->id)
            ->where('company.id', $this->company->id)
        );
        $this->put(route('cost-centers.update', $center), [
            'name' => 'Centro dos', 'code' => '102', 'status' => 0,
        ])->assertSessionHasNoErrors()->assertRedirect($edit);
        $this->assertDatabaseHas('cost_centers', [
            'id' => $center->id, 'company_id' => $this->company->id,
            'name' => 'Centro dos', 'slug' => 'centro-dos', 'code' => '102', 'status' => 0,
        ]);
    }

    public function test_missing_permission_and_invalid_input_preserve_the_center(): void
    {
        $center = $this->center($this->company);
        $url = route('cost-centers.update', $center);
        $this->putJson($url, ['name' => 'Cambio'])->assertForbidden();
        $this->actor->givePermissionTo('cost-centers.update');
        $this->putJson($url, ['name' => '', 'status' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'status']);
        $this->assertSame('Inicial', $center->refresh()->name);
        $this->assertTrue((bool) $center->status);
    }

    public function test_status_is_scoped_to_the_active_company_even_for_super_admin(): void
    {
        $this->actor->assignRole('Super Admin');
        $local = $this->center($this->company);
        $foreign = $this->center($this->other);
        $url = route('cost-centers.status');
        $this->postJson($url, ['id' => $foreign->id])->assertNotFound();
        $this->assertTrue((bool) $foreign->refresh()->status);
        $this->postJson($url, ['id' => $local->id])->assertOk()->assertJsonPath('success', true);
        $this->assertFalse((bool) $local->refresh()->status);
    }

    private function center(Company $company): CostCenter
    {
        return CostCenter::create([
            'company_id' => $company->id, 'name' => 'Inicial', 'slug' => 'inicial-'.$company->id,
            'code' => (string) $company->id, 'status' => 1,
        ]);
    }
}
