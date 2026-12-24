<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CrmContactTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $actor = User::factory()->create(['isAdmin' => true]);
        $actor->givePermissionTo(Permission::findOrCreate('crm-contacts.index', 'web'));
        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm', 'label' => 'crm', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'CRM'], 'status' => 1,
        ]);
        $this->company = Company::factory()->create(['status' => 1, 'created_by' => $actor->id]);
        $actor->companies()->attach($this->company->id, ['position' => 'test']);
        $this->actingAs($actor)->withSession([
            'currentCompany' => $this->company->id,
            'companyModules' => ['crm'],
        ]);
    }

    private function contact(string $name, string $surname): User
    {
        $user = User::factory()->create(compact('name', 'surname') + ['email' => null]);
        CrmContact::factory()->create(['user_id' => $user->id, 'company_id' => $this->company->id]);
        return $user;
    }

    public function test_deleted_contact_disappears_from_an_already_exported_list(): void
    {
        auth()->user()->givePermissionTo(Permission::findOrCreate('crm-contacts.destroy', 'web'));
        $person = $this->contact('Prueba', 'Contacto');
        $contact = CrmContact::where('user_id', $person->id)->sole();
        $url = route('crm-contacts.filtered-data', ['sort_field' => 'created_at']);
        $this->getJson($url)->assertOk()->assertJsonPath('rows.0.id', $person->id);
        $this->deleteJson(route('crm-contacts.destroy', $contact))->assertOk();
        $this->assertSoftDeleted($contact);
        $this->assertNotSoftDeleted($person);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'rows');
    }


    public function test_it_lists_contacts_even_without_email(): void
    {
        $contact = $this->contact('Jose', 'Munoz');
        $this->get(route('crm-contacts.index', ['sort_field' => 'created_at']))
            ->assertOk()->assertInertia(fn ($page) => $page
                ->where('table.rows.data.0.id', $contact->id)
                ->where('table.rows.data.0.name', 'Jose')
                ->where('table.rows.data.0.surname', 'Munoz'));
    }

    public function test_company_parameter_cannot_switch_contact_lists_or_cached_exports(): void
    {
        $local = $this->contact('Local', 'Contact');
        $other = Company::factory()->create(['status' => 1]);
        $foreign = User::factory()->create(['name' => 'Foreign']);
        CrmContact::factory()->create(['user_id' => $foreign->id, 'company_id' => $other->id]);
        $query = ['sort_field' => 'created_at', 'company_id' => $other->id];
        $this->get(route('crm-contacts.index', $query))->assertOk()->assertInertia(fn ($page) => $page
            ->has('table.rows.data', 1)->where('table.rows.data.0.id', $local->id));
        $url = route('crm-contacts.filtered-data', $query);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', $local->id);
        auth()->user()->companies()->attach($other->id, ['position' => 'test']);
        $this->withSession(['currentCompany' => $other->id])->getJson($url)
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', $foreign->id);
    }

    public function test_it_filters_contacts_accent_insensitive(): void
    {
        $contact = $this->contact('José', 'Álvarez');
        $this->contact('Ana', 'Pérez');
        $this->get(route('crm-contacts.index', ['sort_field' => 'created_at', 'full_name' => 'Jose*']))
            ->assertOk()->assertInertia(fn ($page) => $page
                ->has('table.rows.data', 1)
                ->where('table.rows.data.0.id', $contact->id));
    }
}
