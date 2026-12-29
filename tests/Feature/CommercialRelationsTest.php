<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CustomerProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommercialRelationsTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $active;
    private Company $partner;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->partner, $this->other] = Company::factory()->count(3)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        $this->actingAs($this->actor)->withSession(['currentCompany' => $this->active->id]);
    }

    public static function sides(): array
    {
        return [['customers', 'providers'], ['providers', 'customers']];
    }

    private function grant(string $ability): void
    {
        $this->actor->givePermissionTo(Permission::findOrCreate($ability, 'web'));
    }

    private function pair(string $side): array
    {
        return [
            'customer_id' => $side === 'customers' ? $this->partner->id : $this->active->id,
            'provider_id' => $side === 'customers' ? $this->active->id : $this->partner->id,
        ];
    }

    private function link(string $side): CustomerProvider
    {
        return CustomerProvider::create($this->pair($side) + [
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'status' => true,
        ]);
    }

    #[DataProvider('sides')]
    public function test_create_link_twice_keeps_one_relation(string $side, string $inverse): void
    {
        $this->grant("$side.create");
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('customer-provider.store-by-list'), [
                'side' => $side, 'company_id' => $this->partner->id,
            ])->assertRedirect(route("$side.index"));
        }
        $this->assertSame(1, CustomerProvider::where($this->pair($side))->count());
        $this->assertDatabaseMissing('customer_providers', $this->pair($inverse));
    }

    #[DataProvider('sides')]
    public function test_editor_requires_the_correct_direction_even_for_super_admin(string $side, string $inverse): void
    {
        $this->actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
        $this->link($inverse);
        $url = route("$side.edit", $this->partner);
        $this->get($url)->assertNotFound();
        $relation = $this->link($side);
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('relation.id', $relation->id));
        $relation->delete();
        $this->get($url)->assertNotFound();
    }

    #[DataProvider('sides')]
    public function test_inverse_relation_cannot_be_deleted_through_the_wrong_permission(string $side, string $inverse): void
    {
        $this->grant("$side.destroy");
        $relation = $this->link($inverse);
        $this->deleteJson(route("$side.destroy", $relation))->assertForbidden();
        $this->assertNotSoftDeleted($relation);
    }

    #[DataProvider('sides')]
    public function test_export_and_removal_follow_the_selected_side(string $side, string $inverse): void
    {
        $this->grant("$side.index");
        $this->grant("$side.destroy");
        $relation = $this->link($side);
        $opposite = $this->link($inverse);
        $url = route("$side.filtered-data");
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'companies')
            ->assertJsonPath('companies.0.relation_id', $relation->id);
        $this->withSession(['currentCompany' => $this->other->id])
            ->getJson($url)->assertOk()->assertJsonCount(0, 'companies');
        $this->deleteJson(route("$side.destroy", $relation))->assertForbidden();
        $this->withSession(['currentCompany' => $this->active->id])
            ->delete(route("$side.destroy", $relation))->assertRedirect(route("$side.index"));
        $this->assertSoftDeleted($relation);
        $this->assertNotSoftDeleted($opposite);
        $this->assertNotSoftDeleted($this->partner);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'companies');
    }

    #[DataProvider('sides')]
    public function test_status_changes_only_the_requested_direction(string $side, string $inverse): void
    {
        $this->grant("$side.edit");
        $relation = $this->link($side);
        $opposite = $this->link($inverse);
        $this->postJson(route("$side.status"), ['id' => $this->partner->id, 'status' => 0])
            ->assertOk()->assertJsonPath('new_status', false);
        $this->assertFalse((bool) $relation->fresh()->status);
        $this->assertTrue((bool) $opposite->fresh()->status);
    }

    #[DataProvider('sides')]
    public function test_real_form_saves_only_linked_company(string $side, string $inverse): void
    {
        $this->grant('companies.update');
        $this->grant("$side.update");
        $this->link($side);
        $data = ['_method' => 'PUT', 'name' => 'Ficha de prueba', 'tradename' => 'Comercial',
            'side' => $side, 'crm_account_id' => 'false'];
        $this->post(route('companies.update', $this->partner), $data)
            ->assertRedirect(route("$side.edit", $this->partner));
        $this->assertSame('Ficha de prueba', $this->partner->fresh()->name);
        $this->grant("$inverse.update");
        $this->post(route('companies.update', $this->partner), ['side' => $inverse] + $data)->assertForbidden();
        $this->post(route('companies.update', $this->other), $data)->assertForbidden();
        $this->assertSame($this->other->name, $this->other->fresh()->name);
    }

    public function test_only_local_accounts_accept_contacts_and_duplicate_links_are_ignored(): void
    {
        $this->grant('users.create');
        Role::findOrCreate(config('constants.ROLE_INVITADO_NAME_'), 'web');
        $account = new \App\Models\CrmAccount();
        $account->company_id = $this->other->id;
        $account->linked_company_id = $this->partner->id;
        $account->name = 'Ext';
        $account->normalized_name = 'ext';
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();
        $person = User::factory()->create();
        $payload = ['crm_account_id' => $account->id, 'side' => 'crm-accounts',
            'company_id' => $this->partner->id, 'link_company' => true];
        $url = route('users.store');
        $this->postJson($url, $payload + ['user_id' => $person->id])->assertUnprocessable()
            ->assertJsonValidationErrors('crm_account_id');
        $this->postJson($url, $payload + ['name' => 'Una', 'surname' => 'Persona', 'email' => 'nuevo@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('crm_account_id');
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.test']);
        $this->assertDatabaseMissing('user_companies', ['company_id' => $this->partner->id, 'user_id' => $person->id]);
        $this->assertDatabaseMissing('crm_contacts', ['crm_account_id' => $account->id]);

        $this->withSession(['currentCompany' => $this->other->id]);
        for ($i = 0; $i < 2; $i++) {
            $this->post($url, $payload + ['user_id' => $person->id])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame(1, \App\Models\CrmContact::where('company_id', $this->other->id)
            ->where('crm_account_id', $account->id)->where('user_id', $person->id)->count());
        $this->assertSame(1, $person->companies()->whereKey($this->partner->id)->count());
    }

    public function test_foreign_crm_account_cannot_partially_update_a_company(): void
    {
        $this->grant('companies.update');
        $this->grant('customers.update');
        $this->link('customers');
        $account = new \App\Models\CrmAccount();
        $account->company_id = $this->other->id;
        $account->linked_company_id = $this->partner->id;
        $account->name = 'Cuenta externa';
        $account->normalized_name = 'cuenta-externa';
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();
        $this->putJson(route('companies.update', $this->partner), [
            'name' => 'Cambio', 'tradename' => 'Cambio', 'side' => 'customers', 'crm_account_id' => $account->id,
        ])->assertForbidden();
        $this->assertSame($this->partner->name, $this->partner->fresh()->name);
        $this->assertSame('Cuenta externa', $account->fresh()->name);
    }

    public function test_shared_master_changes_sync_to_its_own_linked_crm_account(): void
    {
        $this->grant('companies.update');
        $account = new \App\Models\CrmAccount();
        $account->company_id = $this->active->id;
        $account->linked_company_id = $this->partner->id;
        $account->name = 'Cuenta inicial';
        $account->normalized_name = 'cuenta-inicial';
        $account->owner_id = $account->created_by = $account->updated_by = $this->actor->id;
        $account->status = 1;
        $account->save();
        $data = ['name' => 'Ficha actualizada', 'tradename' => 'Comercial', 'side' => 'companies',
            'crm_account_id' => $account->id, 'email' => 'crm@example.test'];
        $url = route('companies.update', $this->partner);
        $this->putJson($url, $data)->assertForbidden();
        $this->grant('crm-accounts.update.own');
        foreach ([null, User::factory()->create()->id] as $owner) {
            $account->forceFill(['owner_id' => $owner])->save();
            $this->putJson($url, $data + ['owner_id' => $this->actor->id])->assertForbidden();
            $this->assertSame($this->partner->name, $this->partner->fresh()->name);
            $this->assertSame('Cuenta inicial', $account->fresh()->name);
        }
        $account->forceFill(['owner_id' => $this->actor->id])->save();
        $this->putJson(route('companies.update', $this->other), $data)->assertForbidden();
        $this->assertSame($this->other->name, $this->other->fresh()->name);
        $this->put(route('companies.update', $this->partner), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('crm-accounts.edit', $account->id));
        $this->assertSame('Ficha actualizada', $this->partner->fresh()->name);
        $this->assertSame('Ficha actualizada', $account->fresh()->name);
        $this->assertSame('crm@example.test', $account->fresh()->main_email);

        $this->grant('crm-accounts.update');
        $account->forceFill(['owner_id' => null])->save();
        $data['name'] = 'Actualización general';
        $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($data['name'], $account->fresh()->name);
        $this->assertSame($data['name'], $this->partner->fresh()->name);
    }

    public function test_direct_master_edit_requires_the_active_company(): void
    {
        $this->grant('companies.update');
        $data = ['name' => 'Principal', 'tradename' => 'Prueba', 'side' => 'companies', 'crm_account_id' => 'false'];
        $this->putJson(route('companies.update', $this->other), $data)->assertForbidden();
        $this->put(route('companies.update', $this->active), $data)->assertRedirect(route('companies.edit', $this->active));
        $this->assertSame('Principal', $this->active->fresh()->name);
    }

    #[DataProvider('sides')]
    public function test_create_new_company_with_its_relationship(string $side, string $inverse): void
    {
        $this->grant("$side.create");
        if ($side === 'providers') {
            $this->grant('customers.create');
        }
        DB::table('accounts')->updateOrInsert(['slug' => 'free'], ['name' => 'Free', 'rate' => 0, 'status' => 1]);
        $response = $this->post(route("$side.store"), [
            'name' => 'Empresa nueva', 'tradename' => 'Empresa nueva', 'nif' => 'B12345674', 'side' => $side,
        ]);
        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->partner = Company::where('nif', 'B12345674')->sole();
        $response->assertRedirect(route("$side.edit", $this->partner));
        $this->assertDatabaseHas('customer_providers', $this->pair($side));
        $this->assertDatabaseMissing('customer_providers', $this->pair($inverse));
        $this->assertDatabaseHas('workplaces', ['company_id' => $this->partner->id]);
    }

    #[DataProvider('sides')]
    public function test_both_shared_and_specific_update_permissions_are_required(string $side, string $inverse): void
    {
        $this->link($side);
        $url = route('companies.update', $this->partner);
        $data = ['side' => $side, 'name' => 'Cambio no autorizado', 'tradename' => 'Cambio'];
        $this->grant("$side.update");
        $this->put($url, $data)->assertRedirect(route('error.403'));
        $this->actor->revokePermissionTo("$side.update");
        $this->grant('companies.update');
        $this->grant("$inverse.update");
        $this->put($url, $data)->assertRedirect(route('error.403'));
        $this->assertSame($this->partner->name, $this->partner->fresh()->name);
    }

    public function test_provider_creation_still_requires_customer_creation_permission(): void
    {
        $this->grant('providers.create');
        $this->post(route('providers.store'), [
            'name' => 'Proveedor', 'tradename' => 'Proveedor', 'nif' => 'B12345674',
        ])->assertRedirect(route('error.403'));
        $this->assertDatabaseMissing('companies', ['nif' => 'B12345674']);
    }

    #[DataProvider('sides')]
    public function test_existing_list_link_keeps_its_current_permission_contract(string $side, string $inverse): void
    {
        $this->assertFalse($this->actor->can("$side.create"));
        $this->post(route('customer-provider.store-by-list'), [
            'side' => $side, 'company_id' => $this->partner->id,
        ])->assertRedirect(route("$side.index"));
        $this->assertDatabaseHas('customer_providers', $this->pair($side));
        $this->assertDatabaseMissing('customer_providers', $this->pair($inverse));
    }

    #[DataProvider('sides')]
    public function test_new_contact_requires_the_correct_partner_relationship(string $side, string $inverse): void
    {
        $this->grant('users.create');
        Role::findOrCreate(config('constants.ROLE_INVITADO_NAME_'), 'web');
        $this->link($side);
        $data = ['name' => 'Persona', 'surname' => 'Prueba', 'email' => 'persona@example.test',
            'company_id' => $this->partner->id, 'link_company' => true, 'status' => 1];
        $this->postJson(route('users.store'), ['side' => $inverse] + $data)->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);
        $this->post(route('users.store'), ['side' => $side] + $data)->assertRedirect()->assertSessionHasNoErrors();
        $person = User::where('email', $data['email'])->sole();
        $this->assertDatabaseHas('user_companies', ['user_id' => $person->id, 'company_id' => $this->partner->id]);
        Notification::assertNothingSent();
    }
}
