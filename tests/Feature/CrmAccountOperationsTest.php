<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\CustomerProvider;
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

class CrmAccountOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $active;
    private Company $other;
    private Company $partner;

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
        [$this->active, $this->other, $this->partner] = Company::factory()->count(3)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm', 'label' => 'crm', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'CRM'], 'status' => 1,
        ]);
        $this->actingAs($this->actor)->withSession(['currentCompany' => $this->active->id, 'companyModules' => ['crm']]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function account(Company $company, ?Company $partner = null): CrmAccount
    {
        $account = new CrmAccount();
        $account->company_id = $company->id;
        $account->linked_company_id = $partner?->id;
        $account->name = 'Cuenta '.($partner?->id ?? 'nueva');
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();

        return $account;
    }

    private function contact(Company $company, CrmAccount $account): CrmContact
    {
        return CrmContact::create([
            'user_id' => User::factory()->create()->id, 'contact_type' => 'cli', 'status' => 1,
            'company_id' => $company->id, 'crm_account_id' => $account->id,
        ]);
    }

    public function test_create_reuses_the_master_by_tax_id_and_scopes_the_account(): void
    {
        $this->grant('crm-accounts.create');
        $this->partner->forceFill(['nif' => 'B12345674'])->save();
        $this->get(route('crm-accounts.create'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/CrmAccount/Create'));
        $this->postJson(route('crm-accounts.store'), [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $data = ['name' => 'Ficha CRM', 'nif' => $this->partner->nif, 'company_id' => $this->other->id];
        $response = $this->post(route('crm-accounts.store'), $data);
        $response->assertRedirect()->assertSessionHasNoErrors();
        $account = CrmAccount::sole();
        $response->assertRedirect(route('crm-accounts.edit', $account));
        $this->assertEquals($this->actor->id, $account->owner_id);
        $this->assertEquals($this->active->id, $account->company_id);
        $this->assertEquals($this->partner->id, $account->linked_company_id);
        $this->assertSame(1, Company::where('nif', $this->partner->nif)->count());
    }

    public function test_list_export_and_quick_view_follow_the_active_company(): void
    {
        $this->grant('crm-accounts.index', 'crm-accounts.show');
        $local = $this->account($this->active, $this->partner);
        $foreign = $this->account($this->other, $this->partner);
        foreach ([$local, $foreign] as $account) {
            $this->withSession(['currentCompany' => $account->company_id]);
            $this->get(route('crm-accounts.index'))->assertOk()->assertInertia(fn ($page) => $page
                ->component('Admin/CrmAccount/Index')->has('accounts.data', 1)
                ->where('accounts.data.0.id', $account->id));
            $this->getJson(route('crm-accounts.filtered-data'))->assertOk()
                ->assertJsonCount(1, 'accounts')->assertJsonPath('accounts.0.id', $account->id);
            $this->getJson(route('crm-accounts.show', $account))->assertOk()->assertJsonPath('data.id', $account->id);
        }
    }

    public function test_edit_and_export_only_include_contacts_of_the_same_account_and_company(): void
    {
        $this->grant('crm-accounts.edit');
        $account = $this->account($this->active, $this->partner);
        $contact = $this->contact($this->active, $account);
        $this->contact($this->other, $account);
        $this->contact($this->active, $this->account($this->active));
        $this->get(route('crm-accounts.edit', $account))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/Company/Edit')->where('crm_account.id', $account->id)
            ->has('rows', 1)->where('rows.0.id', $contact->id)->where('users.meta.total', 1));
        $this->getJson(route('crm-accounts.users.filtered-data', $account))->assertOk()
            ->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', $contact->id);
    }

    public function test_edit_creates_a_missing_master_and_restores_the_same_master_after_soft_delete(): void
    {
        $this->grant('crm-accounts.edit');
        $account = $this->account($this->active);
        $url = route('crm-accounts.edit', $account);
        $this->get($url)->assertOk();
        $company = Company::findOrFail($account->refresh()->linked_company_id);
        $this->assertSame($account->name, $company->name);
        $count = Company::withTrashed()->count();
        $company->delete();
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('company.id', $company->id));
        $this->assertNotSoftDeleted($company);
        $this->assertSame($count, Company::withTrashed()->count());
    }

    public function test_update_status_and_delete_preserve_the_master_and_unlink_only_local_contacts(): void
    {
        $this->grant('crm-accounts.update', 'crm-accounts.edit', 'crm-accounts.destroy');
        $account = $this->account($this->active, $this->partner);
        $local = $this->contact($this->active, $account);
        $foreign = $this->contact($this->other, $account);
        $this->put(route('crm-accounts.update', $account), [
            'website' => 'https://crm.example.test', 'billing_city' => 'Madrid',
            'company_id' => $this->other->id, 'linked_company_id' => $this->active->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('crm-accounts.edit', $account));
        $this->assertSame('Madrid', $account->refresh()->billing_city);
        $this->assertEquals($this->active->id, $account->company_id);
        $this->assertEquals($this->partner->id, $account->linked_company_id);
        $this->postJson(route('crm-accounts.status'), ['id' => $account->id])->assertOk()->assertJsonPath('success', true);
        $this->assertFalse((bool) $account->refresh()->status);
        $this->delete(route('crm-accounts.destroy', $account))->assertRedirect(route('crm-accounts.index'));
        $this->assertSoftDeleted($account);
        $this->assertNotSoftDeleted($this->partner);
        $this->assertNotSoftDeleted($local);
        $this->assertNull($local->refresh()->crm_account_id);
        $this->assertEquals($account->id, $foreign->refresh()->crm_account_id);
    }

    public function test_permissions_and_company_context_prevent_unrelated_writes(): void
    {
        $account = $this->account($this->active, $this->partner);
        $foreign = $this->account($this->other);
        foreach ([$account, $foreign] as $target) {
            if ($target->is($foreign)) {
                $this->actor->assignRole('Super Admin');
            }
            $before = $target->refresh()->getAttributes();
            foreach (['show', 'edit', 'users.filtered-data'] as $action) {
                $this->getJson(route('crm-accounts.'.$action, $target))->assertForbidden();
            }
            $this->putJson(route('crm-accounts.update', $target), ['billing_city' => 'Cambio'])->assertForbidden();
            $this->deleteJson(route('crm-accounts.destroy', $target))->assertForbidden();
            $this->postJson(route('crm-accounts.status'), ['id' => $target->id])
                ->assertStatus($target->is($foreign) ? 404 : 403);
            $this->assertSame($before, $target->refresh()->getAttributes());
        }
    }

    public static function ownership(): array
    {
        return [
            'titular' => ['self', false, true],
            'otro titular' => ['other', false, false],
            'sin titular' => ['none', false, false],
            'general con otro titular' => ['other', true, true],
            'general sin titular' => ['none', true, true],
        ];
    }

    #[DataProvider('ownership')]
    public function test_account_actions_follow_persisted_ownership(string $owner, bool $general, bool $allowed): void
    {
        $suffix = $general ? '' : '.own';
        $this->grant('crm-accounts.index', 'crm-accounts.edit', 'crm-accounts.update'.$suffix, 'crm-accounts.destroy'.$suffix);
        $account = $this->account($this->active, $this->partner);
        $account->owner_id = match ($owner) {
            'self' => $this->actor->id,
            'other' => User::factory()->create()->id,
            default => null,
        };
        $account->save();
        $contact = $this->contact($this->active, $account);
        $before = $account->refresh()->getAttributes();
        $this->get(route('crm-accounts.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('accounts.data.0.can_delete', $allowed));
        $this->get(route('crm-accounts.edit', $account))->assertOk()->assertInertia(fn ($page) => $page
            ->where('can_update_account', $allowed)->where('can_delete_account', $allowed));

        $response = $this->putJson(route('crm-accounts.update', $account), [
            'billing_city' => 'Madrid', 'owner_id' => $this->actor->id,
        ]);
        if (!$allowed) {
            $response->assertForbidden();
            $this->deleteJson(route('crm-accounts.destroy', $account))->assertForbidden();
            $this->assertSame($before, $account->refresh()->getAttributes());
            $this->assertEquals($account->id, $contact->refresh()->crm_account_id);
            return;
        }

        $response->assertRedirect(route('crm-accounts.edit', $account));
        $this->assertSame('Madrid', $account->refresh()->billing_city);
        $this->assertSame($before['owner_id'], $account->owner_id);
        $this->delete(route('crm-accounts.destroy', $account))->assertRedirect(route('crm-accounts.index'));
        $this->assertSoftDeleted($account);
        $this->assertNull($contact->refresh()->crm_account_id);
    }

    public function test_own_does_not_allow_edit_side_effects_contacts_or_status(): void
    {
        $this->grant('crm-accounts.update.own', 'crm-accounts.destroy.own', 'crm-accounts.edit.own');
        $missing = $this->account($this->active);
        $linked = $this->account($this->active, $this->partner);
        $this->partner->delete();
        $count = Company::withTrashed()->count();
        foreach ([$missing, $linked] as $account) {
            $before = $account->refresh()->getAttributes();
            $this->getJson(route('crm-accounts.edit', $account))->assertForbidden();
            $this->getJson(route('crm-accounts.users.filtered-data', $account))->assertForbidden();
            $this->postJson(route('crm-accounts.status'), ['id' => $account->id])->assertForbidden();
            $this->assertSame($before, $account->refresh()->getAttributes());
        }
        $this->assertSame($count, Company::withTrashed()->count());
        $this->assertSoftDeleted($this->partner);
    }

    public function test_edit_alone_does_not_authorize_mutations_and_super_admin_stays_local(): void
    {
        $this->grant('crm-accounts.edit');
        $local = $this->account($this->active, $this->partner);
        $foreign = $this->account($this->other);
        foreach (['update', 'delete'] as $ability) {
            $this->assertFalse($this->actor->can($ability, $local));
        }
        $this->putJson(route('crm-accounts.update', $local))->assertForbidden();
        $this->deleteJson(route('crm-accounts.destroy', $local))->assertForbidden();
        $this->actor->assignRole('Super Admin');
        foreach (['update', 'delete'] as $ability) {
            $this->assertTrue($this->actor->can($ability, $local));
            $this->assertFalse($this->actor->can($ability, $foreign));
        }
    }

    public static function directions(): array
    {
        return ['cliente' => [true, false], 'proveedor' => [false, true], 'ambos' => [true, true]];
    }

    #[DataProvider('directions')]
    public function test_conversion_creates_each_requested_direction_only_once(bool $customer, bool $provider): void
    {
        $account = $this->account($this->active, $this->partner);
        $data = ['crm_account_id' => (string) $account->id, 'as_customer' => $customer, 'as_provider' => $provider];
        foreach ([$data, array_filter($data)] as $payload) {
            $this->post(route('crm-accounts.convert', $account), $payload)
                ->assertSessionHasNoErrors()->assertRedirect(route('companies.edit', $this->partner));
        }
        $this->assertSame((int) $customer, CustomerProvider::where('provider_id', $this->active->id)
            ->where('customer_id', $this->partner->id)->count());
        $this->assertSame((int) $provider, CustomerProvider::where('customer_id', $this->active->id)
            ->where('provider_id', $this->partner->id)->count());
    }

    public function test_conversion_requires_the_same_local_account_and_at_least_one_direction(): void
    {
        $this->actor->assignRole('Super Admin');
        $account = $this->account($this->active, $this->partner);
        $another = $this->account($this->active, $this->other);
        $foreign = $this->account($this->other, $this->partner);
        $url = route('crm-accounts.convert', $account);
        $flags = ['as_customer' => true, 'as_provider' => true];
        $this->post($url, ['crm_account_id' => $account->id, 'as_customer' => false, 'as_provider' => false])
            ->assertSessionHasErrors('as_customer');
        foreach ([$another->id, $foreign->id, null] as $id) {
            $this->postJson($url, $flags + ['crm_account_id' => $id])->assertUnprocessable()
                ->assertJsonValidationErrors('crm_account_id');
        }
        $this->postJson(route('crm-accounts.convert', $foreign), $flags + ['crm_account_id' => $foreign->id])
            ->assertNotFound();
        $this->assertSame(0, CustomerProvider::count());
    }
}
