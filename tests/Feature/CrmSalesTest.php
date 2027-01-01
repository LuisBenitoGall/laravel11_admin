<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\CrmOpportunity;
use App\Models\MarketingList;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CrmSalesTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private User $person;
    private Company $company;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Queue::fake();
        Mail::fake();
        $this->actor = User::factory()->create(['isAdmin' => true]);
        $this->person = User::factory()->create(['name' => 'Ana', 'surname' => 'Prueba', 'status' => 1]);
        foreach (['crm', 'marketing'] as $slug) {
            Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'level' => 2, 'color' => '#3788d8',
                'translations' => ['es' => $slug], 'status' => 1,
            ]);
        }
        [$this->company, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->company->id, $this->other->id], ['position' => 'test']);
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->company->id, 'companyModules' => ['crm', 'marketing'],
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function account(Company $company, ?Company $linked = null): CrmAccount
    {
        return CrmAccount::forceCreate([
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            'company_id' => $company->id, 'name' => 'Cuenta '.$company->id,
            'linked_company_id' => $linked?->id, 'status' => 1,
        ]);
    }

    private function opportunity(?CrmAccount $account = null): CrmOpportunity
    {
        $this->grant('crm-opportunities.create');
        $this->post(route('crm-opportunities.store'), [
            'name' => 'Proyecto', 'status' => 1, 'user_id' => $this->person->id, 'observations' => 'Oferta',
            'company_id' => $this->other->id, 'owner_id' => $this->person->id, 'crm_account_id' => $account?->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $record = CrmOpportunity::sole();
        $this->assertEquals($this->company->id, $record->company_id);
        $this->assertEquals($this->actor->id, $record->owner_id);

        return $record;
    }

    public function test_lead_subset_and_account_labels_are_scoped_in_both_lists(): void
    {
        $this->grant('leads', 'crm-contacts.index');
        $linked = Company::factory()->create(['status' => 1, 'created_by' => $this->actor->id]);
        $this->person->companies()->attach($linked->id, ['position' => 'test']);
        $this->account($this->other, $linked);
        $local = $this->account($this->company, $linked);
        CrmContact::factory()->create([
            'user_id' => $this->person->id, 'company_id' => $this->company->id,
            'contact_type' => 'clp', 'position' => 'Ventas',
        ]);
        CrmContact::factory()->create(['company_id' => $this->company->id, 'contact_type' => 'otrc']);
        CrmContact::factory()->create(['company_id' => $this->other->id, 'contact_type' => 'clp']);
        foreach (['crm-leads' => 1, 'crm-contacts' => 2] as $slug => $count) {
            $query = ['leads' => $count === 2 ? 1 : 0, 'company_id' => $this->other->id];
            $this->get(route("$slug.index", $query))->assertOk()->assertInertia(fn ($view) => $view
                ->where('leads', $count === 1)->has('table.rows.data', $count));
            $rows = $this->getJson(route("$slug.filtered-data", $query))->assertOk()
                ->assertJsonCount($count, 'rows')->json('rows');
            $row = collect($rows)->firstWhere('id', $this->person->id);
            $this->assertSame('Ventas', $row['position']);
            $this->assertSame([$local->id], array_column($row['companies'], 'id'));
        }
        $linked->update(['status' => 0]);
        $this->getJson(route('crm-leads.filtered-data'))->assertOk()->assertJsonPath('rows.0.companies', []);
    }

    public function test_lead_export_preserves_its_distinct_access_contract(): void
    {
        CrmContact::factory()->create(['user_id' => $this->person->id, 'company_id' => $this->company->id, 'contact_type' => 'clp']);
        $this->getJson(route('crm-leads.index'))->assertForbidden();
        $this->getJson(route('crm-leads.filtered-data'))->assertOk()->assertJsonPath('rows.0.id', $this->person->id);
    }

    public function test_builder_returns_to_origin_with_filters_and_ignores_foreign_lists(): void
    {
        $this->grant('marketing-lists.create', 'crm-contacts.index', 'leads');
        foreach (['crm-contacts', 'crm-leads'] as $origin) {
            $filters = ['full_name' => 'Ana', 'adhoc' => ['position' => 'Ventas']];
            $response = $this->post(route('marketing-lists.store-from-contacts'), [
                'name' => $origin, 'source' => $origin, 'redirect_filters' => $filters,
            ])->assertSessionHasNoErrors();
            $list = MarketingList::where('name', $origin)->sole();
            $query = $filters + ['marketing_list_id' => $list->id, 'build_marketing_list' => 1];
            $url = route("$origin.index", $query);
            $response->assertRedirect($url);
            $this->get($url)->assertOk()->assertInertia(fn ($view) => $view
                ->where('builderMode', true)->where('builderList.id', $list->id)->where('slug', $origin));
        }
        $this->withSession(['currentCompany' => $this->other->id])->get($url)
            ->assertOk()->assertInertia(fn ($view) => $view->where('builderMode', false)->where('builderList', null));
    }

    public function test_opportunity_rejects_missing_user_and_foreign_or_deleted_accounts(): void
    {
        $this->grant('crm-opportunities.create', 'crm-opportunities.update');
        $foreign = $this->account($this->other);
        $deleted = $this->account($this->company);
        $deleted->delete();
        $payload = ['name' => 'Prueba', 'status' => 1];
        $store = route('crm-opportunities.store');
        $this->postJson($store, $payload + ['user_id' => 999999])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $record = $this->opportunity();
        foreach ([$foreign, $deleted] as $account) {
            $data = $payload + ['user_id' => $this->person->id, 'crm_account_id' => $account->id];
            $this->postJson($store, $data)->assertUnprocessable()->assertJsonValidationErrors('crm_account_id');
            $this->putJson(route('crm-opportunities.update', $record), $data)
                ->assertUnprocessable()->assertJsonValidationErrors('crm_account_id');
        }
        $this->assertNull($record->refresh()->crm_account_id);
        $this->assertDatabaseCount('crm_opportunities', 1);
    }

    public function test_quick_view_needs_index_permission_and_never_uses_another_company_account(): void
    {
        $account = $this->account($this->company);
        $record = $this->opportunity($account);
        $url = route('crm-opportunities.show', $record);
        $this->getJson($url)->assertForbidden();
        $this->grant('crm-opportunities.index');
        $this->getJson($url)->assertOk()->assertJsonPath('data.name', 'Proyecto')
            ->assertJsonPath('data.contact', 'Ana Prueba')->assertJsonPath('data.account', $account->name)
            ->assertJsonPath('data.can_edit', false)->assertDontSee($this->person->email);
        $record->update(['crm_account_id' => $this->account($this->other)->id]);
        $this->grant('crm-opportunities.edit');
        $this->getJson($url)->assertOk()->assertJsonPath('data.account', null)->assertJsonPath('data.can_edit', true);
        $this->withSession(['currentCompany' => $this->other->id])->getJson($url)->assertForbidden();
    }

    public function test_opportunity_filters_export_edit_and_soft_delete(): void
    {
        $this->grant('crm-opportunities.index', 'crm-opportunities.edit', 'crm-opportunities.update', 'crm-opportunities.destroy');
        $account = $this->account($this->company);
        $record = $this->opportunity($account);
        $this->get(route('crm-opportunities.create'))->assertOk();
        $this->get(route('crm-opportunities.edit', $record))->assertOk();
        $filters = ['name' => 'Proy', 'observations' => 'Ofer', 'date_from' => today()->toDateString(),
            'date_to' => today()->toDateString(), 'sort_field' => 'name', 'company_id' => $this->other->id];
        $this->get(route('crm-opportunities.index', $filters))->assertOk()
            ->assertInertia(fn ($view) => $view->where('opportunities.data.0.id', $record->id));
        $export = route('crm-opportunities.filtered-data', $filters);
        $this->getJson($export)->assertOk()->assertJsonPath('users.0.id', $record->id);
        $update = route('crm-opportunities.update', $record);
        $delete = route('crm-opportunities.destroy', $record);
        $this->withSession(['currentCompany' => $this->other->id])->getJson($export)->assertJsonCount(0, 'users');
        $this->putJson($update, ['name' => 'Cambio'])->assertForbidden();
        $this->deleteJson($delete)->assertForbidden();
        $this->withSession(['currentCompany' => $this->company->id])->put($update, [
            'name' => 'Proyecto final', 'status' => 2, 'observations' => 'Oferta',
            'crm_account_id' => $account->id, 'user_id' => $this->actor->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals($this->person->id, $record->refresh()->user_id);
        $this->getJson($export)->assertJsonPath('users.0.name', 'Proyecto final');
        $this->delete($delete)->assertRedirect();
        $this->assertSoftDeleted($record);
        $this->assertNotSoftDeleted($account);
        $this->assertNotSoftDeleted($this->person);
        $this->getJson($export)->assertJsonCount(0, 'users');
    }

    public function test_contacts_and_leads_keep_the_same_filter_legend_and_local_rows(): void
    {
        $this->grant('leads', 'crm-contacts.index');
        foreach ([$this->company, $this->other] as $company) {
            CrmContact::factory()->create([
                'company_id' => $company->id, 'contact_type' => 'clp', 'position' => 'Ventas',
                'user_id' => $company->is($this->company) ? $this->person->id : $this->actor->id,
            ]);
        }
        foreach (['crm-contacts', 'crm-leads'] as $slug) {
            foreach (['es', 'en'] as $locale) {
                $this->withSession(['locale' => $locale]);
                $response = $this->get(route($slug.'.index', [
                    'position' => 'Ventas', 'company_id' => $this->other->id, 'sort_field' => 'created_at',
                ]))->assertOk();
                $this->assertSame([$this->person->id], array_column($response->inertiaProps('table.rows.data'), 'id'));
                $this->assertSame([[
                    'key' => 'header.position', 'scope' => 'header', 'path' => 'position',
                    'label' => __('cargo', [], $locale), 'value' => 'Ventas',
                ]], $response->inertiaProps('table.activeFiltersLegend'));
            }
        }
    }

    public function test_advanced_filters_in_builder_and_export_use_the_active_company(): void
    {
        $this->grant('leads', 'crm-contacts.index');
        $list = MarketingList::factory()->create([
            'company_id' => $this->company->id, 'owner_id' => $this->actor->id,
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        foreach ([$this->person, $this->actor] as $user) {
            foreach ([$this->company, $this->other] as $company) {
                $matches = $company->is($this->company) === $user->is($this->person);
                CrmContact::factory()->create([
                    'user_id' => $user->id, 'company_id' => $company->id, 'contact_type' => 'clp',
                    'business_type' => $matches ? 3 : 1, 'last_year_service' => $matches ? 2025 : 2024,
                ]);
            }
        }
        $options = [];
        foreach (['Zulu', 'Alfa', 'Inactivo', 'Ajeno'] as $i => $name) {
            $center = \App\Models\CostCenter::create([
                'company_id' => $i === 3 ? $this->other->id : $this->company->id,
                'name' => $name, 'slug' => strtolower($name), 'code' => (string) (100 + $i), 'status' => $i !== 2,
            ]);
            if ($i < 2) {
                $options[] = ['value' => $center->id, 'label' => $name];
            }
        }
        $params = [
            'company_id' => $this->other->id, 'marketing_list_id' => $list->id, 'build_marketing_list' => 1,
            'sort_field' => 'created_at', 'adhoc' => ['business_type' => '3', 'last_year_service' => '2025'],
        ];
        foreach (['crm-contacts', 'crm-leads'] as $slug) {
            foreach (['es', 'en'] as $locale) {
                $this->withSession(['locale' => $locale]);
                $response = $this->get(route($slug.'.index', $params))->assertOk();
                $this->assertTrue($response->inertiaProps('builderMode'));
                $this->assertSame($list->id, $response->inertiaProps('builderList.id'));
                $this->assertSame($params['adhoc'], $response->inertiaProps('table.queryParams.adhoc'));
                $this->assertSame([$this->person->id], array_column($response->inertiaProps('table.rows.data'), 'id'));
                $ui = $response->inertiaProps('table.adhocFilters');
                $this->assertSame(['sex', 'nif', 'created_between', 'birthday_between', 'address',
                    'business_type', 'cost_center_id', 'last_year_service', 'location'], array_column($ui, 'key'));
                $this->assertSame(['select', 'text', 'daterange', 'daterange', 'text', 'select',
                    'select', 'year_select', 'location_selects'], array_column($ui, 'type'));
                $this->assertSame(__('sexo', [], $locale), $ui[0]['label']);
                $this->assertSame(['h', 'm', 'o'], array_column($ui[0]['options'], 'value'));
                $this->assertSame(array_reverse($options), $ui[6]['options']);
                $this->assertSame([2000, (int) date('Y')], [$ui[7]['minYear'], $ui[7]['maxYear']]);
                $this->assertSame(['country_id', 'province_id', 'town_id', 'cp'],
                    [$ui[8]['countryKey'], $ui[8]['provinceKey'], $ui[8]['townKey'], $ui[8]['cpKey']]);
            }
            $this->getJson(route($slug.'.filtered-data', $params))->assertOk()
                ->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', $this->person->id);
        }
    }

    public function test_all_pages_match_export_and_choose_the_main_local_relationship_per_scope(): void
    {
        $this->grant('leads', 'crm-contacts.index');
        $local = ['company_id' => $this->company->id, 'contact_type' => 'clp'];
        $ana = ['user_id' => $this->person->id, 'is_main' => 1] + $local;
        $lead = CrmContact::factory()->create(['position' => 'Ventas', 'department' => 'A'] + $ana);
        CrmContact::factory()->create(['contact_type' => 'otrc', 'position' => 'Anterior'] + $ana);
        CrmContact::factory()->create(['contact_type' => 'otrc', 'position' => 'Compras', 'department' => 'B'] + $ana);
        CrmContact::factory()->create(['contact_type' => 'otrc', 'is_main' => 0, 'position' => 'Otro'] + $ana);
        CrmContact::factory()->create(['position' => 'Baja'] + $ana)->delete();
        CrmContact::factory()->create(['company_id' => $this->other->id, 'position' => 'Externo'] + $ana);
        CrmContact::factory()->create(['company_id' => $this->other->id] + $local);
        $bea = User::factory()->create(['name' => 'Bea']);
        $carla = User::factory()->create(['name' => 'Carla']);
        CrmContact::factory()->create(['user_id' => $bea->id] + $local);
        CrmContact::factory()->create(['user_id' => $carla->id, 'contact_type' => 'otrc'] + $local);

        foreach (['crm-contacts' => false, 'crm-leads' => true] as $slug => $leads) {
            $params = ['per_page' => 1, 'sort_field' => 'name', 'sort_direction' => 'desc',
                'company_id' => $this->other->id, 'leads' => (int) !$leads];
            $ids = $leads ? [$bea->id, $this->person->id] : [$carla->id, $bea->id, $this->person->id];
            $rows = $this->getJson(route("$slug.filtered-data", $params))->assertOk()->json('rows');
            $this->assertSame($ids, array_column($rows, 'id'));
            $row = end($rows);
            $this->assertSame($leads ? $lead->id : null, $row['crm_contact_id']);
            $this->assertSame($leads ? 'Ventas' : 'Compras', $row['position']);
            $this->assertSame($leads ? 'A' : 'B', $row['department']);
            foreach ($ids as $i => $id) {
                $this->get(route("$slug.index", ['page' => $i + 1] + $params))->assertOk()
                    ->assertInertia(fn ($view) => $view->has('table.rows.data', 1)
                        ->where('table.rows.data.0.id', $id)
                        ->where('table.rows.data.0.position', $rows[$i]['position'])
                        ->where('table.rows.data.0.department', $rows[$i]['department']));
            }
        }
    }
}
