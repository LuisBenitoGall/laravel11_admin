<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingAccountUsage;
use App\Models\Company;
use App\Models\CrmAccount;
use App\Models\IvaType;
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

class AccountingOperationsTest extends TestCase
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
        Module::firstOrCreate(['slug' => 'accounting'], [
            'name' => 'accounting', 'label' => 'accounting', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'Contabilidad'], 'status' => 1,
        ]);
        $this->actingAs($this->actor)->withSession(['currentCompany' => $this->active->id, 'companyModules' => ['accounting']]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function account(Company $company, string $code, bool $group = false): AccountingAccount
    {
        return AccountingAccount::saveAccount([
            'manual_code' => $code, 'name' => 'Cuenta '.$code, 'nature' => 'asset',
            'is_group' => $group, 'status' => true,
        ], $company->id);
    }

    public function test_export_respects_listing_scope_filters_and_current_data(): void
    {
        $local = $this->account($this->active, '43001');
        $this->account($this->active, '44002');
        $this->account($this->other, '43001');
        $url = route('accounting-accounts.filtered-data', ['name' => 'Cuenta 43001']);
        $this->getJson($url)->assertForbidden();
        $this->grant('accounting-accounts.index');
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'accounts')->assertJsonPath('accounts.0.id', $local->id);
        $local->update(['name' => 'Nueva']);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'accounts');
    }

    public function test_local_list_parent_options_status_and_soft_delete(): void
    {
        $this->grant('accounting-accounts.index', 'accounting-accounts.create', 'accounting-accounts.edit', 'accounting-accounts.destroy');
        $local = $this->account($this->active, '430', true);
        $foreign = $this->account($this->other, '430', true);
        $this->get(route('accounting-accounts.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('accounts.data', 1)->where('accounts.data.0.id', $local->id));
        $this->get(route('accounting-accounts.create'))->assertOk();
        $this->get(route('accounting-accounts.edit', $local))->assertOk()->assertInertia(fn ($page) => $page
            ->where('account.id', $local->id));
        $this->account($this->active, '43001');
        $this->getJson(route('accounting-accounts.parent-options'))->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.value', $local->id);
        $this->postJson(route('accounting-accounts.status'), ['id' => $local->id])->assertOk();
        $this->assertFalse((bool) $local->refresh()->status);
        $this->getJson(route('accounting-accounts.parent-options'))->assertJsonCount(0);
        $this->delete(route('accounting-accounts.destroy', $local))->assertRedirect(route('accounting-accounts.index'));
        $this->assertSoftDeleted($local);
        $this->assertTrue((bool) $foreign->refresh()->status);
        $this->assertNotSoftDeleted($foreign);
    }

    public function test_permissions_and_company_apply_to_account_operations(): void
    {
        $local = $this->account($this->active, '430');
        $foreign = $this->account($this->other, '431');
        $this->postJson(route('accounting-accounts.store'))->assertForbidden();
        $this->postJson(route('accounting-accounts.store-auto-account'))->assertForbidden();
        $this->postJson(route('accounting-accounts.iva-bulk-generate'))->assertForbidden();
        foreach ([$local, $foreign] as $account) {
            if ($account->is($foreign)) {
                $this->actor->assignRole('Super Admin');
            }
            $before = $account->refresh()->getAttributes();
            $this->getJson(route('accounting-accounts.edit', $account))->assertForbidden();
            $this->putJson(route('accounting-accounts.update', $account), ['name' => 'Cambio'])->assertForbidden();
            $this->deleteJson(route('accounting-accounts.destroy', $account))->assertForbidden();
            $this->postJson(route('accounting-accounts.status'), ['id' => $account->id])
                ->assertStatus($account->is($foreign) ? 404 : 403);
            $this->assertSame($before, $account->refresh()->getAttributes());
        }
    }

    public function test_invalid_parents_do_not_create_accounts(): void
    {
        $this->grant('accounting-accounts.create');
        foreach ([$this->account($this->other, '430', true), $this->account($this->active, '431')] as $parent) {
            $this->post(route('accounting-accounts.store'), [
                'name' => 'Hija', 'nature' => 'asset', 'manual_code' => '43001', 'parent_id' => $parent->id,
            ])->assertSessionHasErrors('parent_id');
        }
        $this->assertDatabaseCount('accounting_accounts', 2);
    }

    public function test_iva_profile_and_repeated_generation_are_local(): void
    {
        $this->grant('accounting-accounts.create', 'accounting-accounts.index');
        $type = IvaType::forceCreate(['name' => 'General', 'iva' => 21, 'status' => true]);
        IvaType::forceCreate(['name' => 'Inactivo', 'iva' => 5, 'status' => false]);
        $data = ['profile' => 'iva', 'name' => 'Soportado', 'iva_type_id' => $type->id, 'side' => 'input', 'code' => '47200001'];
        $foreign = AccountingAccount::createForProfile($this->other->id, $data);
        $this->post(route('accounting-accounts.store-auto-account'), $data + ['company_id' => $this->other->id])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->postJson(route('accounting-accounts.store-auto-account'), $data)->assertJsonValidationErrors('code');
        foreach ([1, 2] as $attempt) {
            $this->post(route('accounting-accounts.iva-bulk-generate'))->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseCount('accounting_accounts', 3);
            $this->assertDatabaseCount('accounting_account_usages', 3);
        }
        foreach (['input', 'output'] as $side) {
            $usage = AccountingAccountUsage::where('company_id', $this->active->id)
                ->where('iva_type_id', $type->id)->where('side', $side)->sole();
            $this->assertEquals($this->active->id, $usage->account->company_id);
        }
        $this->assertDatabaseHas('accounting_account_usages', ['company_id' => $this->other->id, 'account_id' => $foreign->id]);
        // Un vínculo histórico incoherente no debe exponer la cuenta ajena.
        AccountingAccountUsage::where('company_id', $this->active->id)->where('side', 'output')
            ->update(['account_id' => $foreign->id]);
        $this->get(route('accounting-accounts.iva-accounts'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('usages', 1)->where('usages.0.account.company_id', $this->active->id));
    }

    public function test_customer_and_supplier_profiles_require_a_local_crm_account(): void
    {
        $this->actor->assignRole('Super Admin');
        foreach ([$this->other, $this->active] as $company) {
            $crm = CrmAccount::forceCreate([
                'company_id' => $company->id, 'name' => 'Entidad '.$company->id, 'status' => 1,
                'owner_id' => $this->actor->id, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            ]);
            foreach (['customer' => '430010', 'supplier' => '400010'] as $profile => $code) {
                $response = $this->postJson(route('accounting-accounts.store-auto-account'), [
                    'name' => 'Auxiliar', 'profile' => $profile, 'code' => $code, 'entity_id' => $crm->id,
                ]);
                if ($company->is($this->other)) {
                    $response->assertUnprocessable()->assertJsonValidationErrors('entity_id');
                    $this->assertDatabaseCount('accounting_accounts', 0);
                    $this->assertDatabaseCount('accounting_account_usages', 0);
                } else {
                    $response->assertRedirect();
                    $this->assertDatabaseHas('accounting_account_usages', [
                        'company_id' => $this->active->id, 'usage_code' => $profile,
                        'context_type' => CrmAccount::class, 'context_id' => $crm->id,
                    ]);
                }
            }
        }
    }

    public function test_manual_codes_are_unique_within_the_active_company(): void
    {
        $this->grant('accounting-accounts.create');
        $this->account($this->other, '43001');
        $parent = $this->account($this->active, '430', true);
        $data = [
            'manual_code' => '43001', 'name' => 'Hija', 'nature' => 'asset', 'status' => true,
            'company_id' => $this->other->id, 'parent_id' => $parent->id,
        ];
        $response = $this->post(route('accounting-accounts.store'), $data);
        $response->assertRedirect()->assertSessionHasNoErrors();
        $account = AccountingAccount::where('company_id', $this->active->id)->where('code', '43001')->sole();
        $response->assertRedirect(route('accounting-accounts.edit', $account));
        $this->assertEquals($parent->id, $account->parent_id);
        $this->assertEquals(1, $account->level);
        $this->post(route('accounting-accounts.store'), $data)->assertSessionHasErrors('manual_code');
        $this->assertDatabaseCount('accounting_accounts', 3);
    }

    public function test_update_only_accepts_name_and_explicit_status(): void
    {
        $this->grant('accounting-accounts.update');
        $account = $this->account($this->active, '43001');
        $url = route('accounting-accounts.update', $account);
        $this->put($url, ['name' => 'Nueva', 'company_id' => $this->other->id, 'code' => '999'])
            ->assertRedirect(route('accounting-accounts.edit', $account));
        $this->assertSame('Nueva', $account->refresh()->name);
        $this->assertTrue((bool) $account->status);
        $this->assertEquals($this->active->id, $account->company_id);
        $this->assertSame('43001', $account->code);
        foreach (['false', null, 'true'] as $status) {
            $data = ['_method' => 'PUT', 'name' => 'Modificada'];
            if ($status !== null) {
                $data['status'] = $status;
            }
            $this->post($url, $data)->assertRedirect(route('accounting-accounts.edit', $account));
            $this->assertSame($status === 'true', (bool) $account->refresh()->status);
        }
        $this->putJson($url, ['name' => '', 'status' => 'invalid'])->assertJsonValidationErrors(['name', 'status']);
        $this->assertSame('Modificada', $account->refresh()->name);
        $this->assertTrue((bool) $account->status);
    }
}
