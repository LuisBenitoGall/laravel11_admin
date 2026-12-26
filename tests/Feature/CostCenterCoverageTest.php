<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\CompanySetting;
use App\Models\CostCenter;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\User;
use App\Models\UserCostCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $module = Module::firstOrCreate(['slug' => 'companies'], [
            'name' => 'companies', 'label' => 'companies', 'color' => '#3788d8',
            'icon' => 'box', 'level' => '2', 'translations' => ['es' => 'Empresas'], 'status' => 1,
        ]);
        CompanyModule::create(['company_id' => $this->other->id, 'module_id' => $module->id]);
        CompanySetting::updateOrCreate(['company_id' => $this->other->id], ['require_2fa' => false]);
        Role::findOrCreate('Super Admin', 'web');
        foreach (['index', 'create', 'edit', 'update', 'destroy'] as $action) {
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

    public static function actors(): array
    {
        return ['ordinary' => [false], 'super admin' => [true]];
    }

    #[DataProvider('actors')]
    public function test_direct_routes_and_exports_follow_the_selected_company(bool $super): void
    {
        if ($super) {
            $this->actor->assignRole('Super Admin');
        } else {
            $this->actor->givePermissionTo(['cost-centers.index', 'cost-centers.create',
                'cost-centers.edit', 'cost-centers.update', 'cost-centers.destroy']);
        }
        $local = $this->center($this->company);
        $foreign = $this->center($this->other);
        $this->get(route('cost-centers.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('company.id', $this->company->id)->has('costCenters.data', 1)
            ->where('costCenters.data.0.id', $local->id));
        $this->get(route('cost-centers.create'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('company.id', $this->company->id));
        $export = route('cost-centers.filtered-data');
        $this->getJson($export)->assertOk()->assertJsonCount(1, 'costCenters')
            ->assertJsonPath('costCenters.0.id', $local->id);
        foreach (['index', 'create', 'filtered-data'] as $action) {
            $this->getJson(route('cost-centers.'.$action, $this->other->id))->assertForbidden();
        }
        $this->getJson(route('cost-centers.edit', $foreign))->assertForbidden();
        $this->putJson(route('cost-centers.update', $foreign), ['name' => 'Cambio'])->assertForbidden();
        $this->deleteJson(route('cost-centers.destroy', $foreign))->assertForbidden();
        $this->postJson(route('cost-centers.status'), ['id' => $foreign->id])->assertNotFound();
        $this->assertSame('Inicial', $foreign->refresh()->name);
        $this->assertFalse($foreign->trashed());
        $this->assertTrue((bool) $foreign->status);

        $this->post(route('companies.select'), ['selectedCompany' => $this->other->id])
            ->assertSessionHas('currentCompany', $this->other->id);
        $this->getJson($export)->assertOk()->assertJsonCount(1, 'costCenters')
            ->assertJsonPath('costCenters.0.id', $foreign->id);
        $this->getJson(route('cost-centers.edit', $local))->assertForbidden();
        $this->get(route('cost-centers.edit', $foreign))->assertOk();
        $this->delete(route('cost-centers.destroy', $foreign))->assertRedirect(route('cost-centers.index'));
        $this->assertSoftDeleted($foreign);
        $this->assertNotSoftDeleted($local);
    }

    public function test_contact_filter_and_legend_ignore_mismatched_historical_links(): void
    {
        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm', 'label' => 'crm', 'color' => '#3788d8',
            'icon' => 'users', 'level' => '2', 'translations' => ['es' => 'CRM'], 'status' => 1,
        ]);
        $this->actor->assignRole('Super Admin');
        $this->withSession(['companyModules' => ['companies', 'crm']]);
        $contact = User::factory()->create();
        CrmContact::create(['company_id' => $this->company->id, 'user_id' => $contact->id,
            'contact_type' => 'cli', 'status' => 1]);
        $local = $this->center($this->company);
        $foreign = $this->center($this->other);
        $foreign->update(['name' => 'Centro ajeno']);
        foreach ([$local, $foreign] as $center) {
            UserCostCenter::create(['company_id' => $this->company->id, 'user_id' => $contact->id,
                'cost_center_id' => $center->id]);
        }
        $url = fn ($center) => route('crm-contacts.index', [
            'sort_field' => 'created_at', 'adhoc' => ['cost_center_id' => $center->id],
        ]);
        $this->get($url($local))->assertOk()->assertInertia(fn ($page) => $page
            ->where('table.rows.data.0.id', $contact->id)
            ->where('table.activeFiltersLegend.0.value', $local->name));
        $this->get($url($foreign))->assertOk()->assertInertia(fn ($page) => $page
            ->has('table.rows.data', 0)
            ->where('table.activeFiltersLegend.0.value', (string) $foreign->id));
    }

    #[DataProvider('actors')]
    public function test_user_assignments_are_validated_before_the_profile_is_saved(bool $super): void
    {
        Permission::findOrCreate('users.update', 'web');
        $super ? $this->actor->assignRole('Super Admin') : $this->actor->givePermissionTo('users.update');
        $user = User::factory()->create(['name' => 'Original']);
        $user->companies()->attach($this->company->id, ['position' => 'test']);
        $local = $this->center($this->company);
        $foreign = $this->center($this->other);
        $otherLink = ['company_id' => $this->other->id, 'user_id' => $user->id, 'cost_center_id' => $foreign->id];
        UserCostCenter::create($otherLink);
        $deleted = CostCenter::create(['name' => 'Baja', 'slug' => 'baja', 'code' => '44',
            'company_id' => $this->company->id, 'status' => 1]);
        $deleted->delete();
        $payload = ['name' => 'Nuevo', 'surname' => 'Usuario', 'email' => $user->email,
            'role' => 'Invitados', 'accept_emails' => true];
        $url = route('users.update', $user);
        $this->put($url, $payload + ['cost_centers' => [(string) $local->id]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $link = ['company_id' => $this->company->id, 'user_id' => $user->id, 'cost_center_id' => $local->id];
        $this->assertDatabaseHas('user_cost_centers', $link);
        $payload['name'] = 'No guardar';
        foreach ([$foreign, $deleted] as $invalid) {
            $this->putJson($url, $payload + ['cost_centers' => [$local->id, $invalid->id]])
                ->assertUnprocessable()->assertJsonValidationErrors('cost_centers.1');
            $this->assertSame('Nuevo', $user->refresh()->name);
            $this->assertDatabaseHas('user_cost_centers', $link);
            $this->assertDatabaseMissing('user_cost_centers', ['company_id' => $this->company->id,
                'user_id' => $user->id, 'cost_center_id' => $invalid->id]);
        }
        $this->put($url, $payload + ['cost_centers' => []])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('user_cost_centers', $link);
        $this->assertDatabaseHas('user_cost_centers', $otherLink);
    }

    public function test_a_linked_crm_account_only_accepts_a_local_center(): void
    {
        $this->actor->assignRole('Super Admin');
        $local = $this->center($this->company);
        $foreign = $this->center($this->other);
        $account = new CrmAccount();
        $account->company_id = $this->company->id;
        $account->linked_company_id = $this->other->id;
        $account->name = 'Cuenta';
        $account->normalized_name = 'cuenta';
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();
        $url = route('companies.update', $this->other);
        $data = ['crm_account_id' => $account->id, 'name' => 'Local', 'cost_center_id' => (string) $local->id];
        $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('crm-accounts.edit', $account));
        $this->assertEquals($local->id, $account->refresh()->cost_center_id);
        $data['name'] = 'No guardar';
        $data['cost_center_id'] = $foreign->id;
        $this->putJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('cost_center_id');
        $this->assertEquals($local->id, $account->refresh()->cost_center_id);
        $this->assertSame('Local', $this->other->refresh()->name);
        $local->delete();
        $data['cost_center_id'] = $local->id;
        $this->putJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('cost_center_id');
        $this->assertSame('Local', $this->other->refresh()->name);
    }

    private function center(Company $company): CostCenter
    {
        return CostCenter::create([
            'company_id' => $company->id, 'name' => 'Inicial', 'slug' => 'inicial-'.$company->id,
            'code' => (string) $company->id, 'status' => 1,
        ]);
    }
}
