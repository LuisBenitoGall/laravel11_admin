<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\CrmContact;
use App\Models\CustomerProvider;
use App\Models\Module;
use App\Models\User;
use App\Models\UserColumnPreference;
use App\Models\UserCompany;
use App\Models\UserImage;
use App\Models\UserPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserOperationsTest extends TestCase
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
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => [],
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function member(Company $company): User
    {
        $user = User::factory()->create(['status' => 1]);
        $user->companies()->attach($company->id, ['position' => 'test']);

        return $user;
    }

    private function contact(User $user, Company $company): CrmContact
    {
        return CrmContact::create([
            'user_id' => $user->id, 'company_id' => $company->id, 'contact_type' => 'cli', 'status' => 1,
        ]);
    }

    public function test_column_preferences_are_personal_across_companies(): void
    {
        $other = $this->member($this->active);
        UserColumnPreference::create(['user_id' => $other->id, 'table' => 'users', 'columns' => ['email']]);
        $url = route('column-preferences.store');
        $this->postJson($url, ['table' => 'users', 'columns' => [1]])->assertJsonValidationErrors('columns.0');
        foreach ([['name'], ['name', 'status']] as $columns) {
            $this->postJson($url, ['table' => 'users', 'columns' => $columns, 'user_id' => $other->id])
                ->assertOk()->assertJsonPath('status', 'ok');
        }
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson(route('column-preferences.index', ['tables' => ['users'], 'user_id' => $other->id]))
            ->assertExactJson(['users' => ['name', 'status']]);
        $this->assertSame(['email'], UserColumnPreference::whereUserId($other->id)->sole()->columns);
        $this->assertDatabaseCount('user_column_preferences', 2);
    }

    public function test_favorites_use_the_session_and_only_the_owner_can_remove_them(): void
    {
        $other = $this->member($this->active);
        $data = ['name' => 'Agenda', 'url' => '/admin/agenda', 'module' => 'agenda'];
        $this->postJson(route('user-preferences.store'), $data + ['user_id' => $other->id, 'company_id' => $this->other->id])
            ->assertOk()->assertJsonPath('ok', true);
        $own = UserPreference::sole();
        $this->assertEquals($this->active->id, $own->company_id);
        $this->assertEquals($this->actor->id, $own->user_id);
        $this->actor->assignRole('Super Admin');
        foreach ([[$other, $this->active], [$this->actor, $this->other]] as [$owner, $company]) {
            $pref = UserPreference::create($data + ['user_id' => $owner->id, 'company_id' => $company->id]);
            $this->getJson(route('user-preferences.destroy', $pref))->assertForbidden();
            $this->assertModelExists($pref);
        }
        $this->get(route('user-preferences.destroy', $own))->assertRedirect(route('dashboard.index'));
        $this->assertModelMissing($own);
        $this->post(route('user-preferences.store'), $data, ['X-Inertia' => 'true'])->assertNoContent();
    }

    public function test_signature_requires_permission_and_ownership(): void
    {
        $other = $this->member($this->active);
        foreach ([$this->actor, $other] as $user) {
            $user->signature = $user->id.'.png';
            $user->save();
            Storage::disk('public')->put('signatures/'.$user->signature, 'test');
        }
        $url = route('users.signature.delete', $this->actor);
        $this->deleteJson($url)->assertForbidden();
        $this->grant('users.edit');
        $this->delete(route('users.signature.delete', $other))->assertSessionHas('alert');
        Storage::disk('public')->assertExists('signatures/'.$other->signature);
        $this->assertNotNull($other->refresh()->signature);
        $this->delete($url)->assertSessionHas('msg');
        Storage::disk('public')->assertMissing('signatures/'.$this->actor->id.'.png');
        $this->assertNull($this->actor->refresh()->signature);
    }

    public function test_password_is_personal_and_requires_edit_and_confirmation(): void
    {
        $url = route('users.pwd-update', $this->actor);
        $value = bin2hex(random_bytes(6));
        $data = ['password' => $value, 'password_confirmation' => $value];
        $this->putJson($url, $data)->assertForbidden();
        $this->grant('users.edit');
        $this->putJson($url, ['password_confirmation' => ''] + $data)->assertJsonValidationErrors('password');
        foreach ([7, 15] as $length) {
            $invalid = str_repeat('x', $length);
            $this->putJson($url, ['password' => $invalid, 'password_confirmation' => $invalid])
                ->assertJsonValidationErrors('password');
        }
        $this->put($url, $data)->assertRedirect(route('users.edit', $this->actor));
        $this->assertTrue(Hash::check($value, $this->actor->refresh()->password));
    }

    public function test_even_super_admin_cannot_set_another_members_password(): void
    {
        $this->actor->assignRole('Super Admin');
        $other = $this->member($this->active);
        $value = bin2hex(random_bytes(6));
        $before = $other->password;
        $this->putJson(route('users.pwd-update', $other), ['password' => $value, 'password_confirmation' => $value])
            ->assertForbidden();
        $this->assertTrue(hash_equals($before, $other->refresh()->password));
    }

    public function test_status_requires_current_membership_and_edit(): void
    {
        $local = $this->member($this->active);
        $foreign = $this->member($this->other);
        $url = route('users.status');
        $this->postJson($url, ['id' => $local->id])->assertForbidden();
        $this->grant('users.edit');
        $this->postJson($url, ['id' => $local->id])->assertOk()->assertJsonPath('success', true);
        $this->assertFalse((bool) $local->refresh()->status);
        $this->actor->assignRole('Super Admin');
        $former = $this->member($this->active);
        UserCompany::where('user_id', $former->id)->where('company_id', $this->active->id)->delete();
        $this->postJson($url, ['id' => $former->id])->assertNotFound();
        $this->assertTrue((bool) $former->refresh()->status);
        $this->postJson($url, ['id' => $foreign->id, 'company_id' => $this->other->id])->assertNotFound();
        $this->assertTrue((bool) $foreign->refresh()->status);
        $this->withSession(['currentCompany' => $this->other->id])->postJson($url, ['id' => $foreign->id])->assertOk();
        $this->assertFalse((bool) $foreign->refresh()->status);
    }

    public function test_local_user_deletion_requires_permission_and_soft_deletes_the_contact(): void
    {
        $user = $this->member($this->active);
        $contact = $this->contact($user, $this->active);
        $url = route('users.destroy', $user);
        $this->deleteJson($url)->assertForbidden();
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($contact);
        $this->grant('users.destroy');
        $this->delete($url)->assertRedirect(route('users.index'));
        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($contact);
    }

    public function test_directory_export_and_global_crm_search(): void
    {
        $local = $this->member($this->active);
        $foreign = $this->member($this->other);
        $foreign->update(['name' => 'ExteriorPrueba']);
        $this->getJson(route('users.index'))->assertForbidden();
        $this->grant('users.index', 'users.create', 'users.edit');
        $this->get(route('users.create'))->assertOk();
        $this->get(route('users.edit', $local))->assertOk();
        $this->get(route('users.index'))->assertOk()->assertInertia(fn ($page) => $page->has('users.data', 2));
        $this->getJson(route('users.index', $this->other))->assertForbidden();
        $this->getJson(route('users.filtered-data', ['company_id' => $this->other->id]))->assertOk()
            ->assertJsonCount(2, 'users')->assertJsonFragment(['id' => $local->id])
            ->assertJsonMissing(['email' => $foreign->email]);
        $this->getJson(route('users.search', ['q' => 'ExteriorPrueba']))->assertJsonCount(0, 'data');
        $this->getJson(route('users.search', ['q' => 'ExteriorPrueba', 'for_crm_link' => 1]))
            ->assertOk()->assertJsonPath('data.0.id', $foreign->id);
    }

    public function test_commercial_contacts_are_limited_to_related_companies(): void
    {
        $this->grant('users.index');
        $contact = $this->member($this->other);
        $this->getJson(route('users.contacts-filtered-data'))->assertOk()->assertJsonCount(0, 'users');
        CustomerProvider::create([
            'customer_id' => $this->other->id, 'provider_id' => $this->active->id,
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'status' => true,
        ]);
        $this->get(route('users.contacts'))->assertOk()->assertInertia(fn ($page) => $page->has('contacts.data', 2));
        $this->getJson(route('users.contacts-filtered-data', ['email' => $contact->email]))
            ->assertOk()->assertJsonCount(1, 'users')->assertJsonPath('users.0.id', $contact->id);
    }

    private function category(Company $company, User $user): Category
    {
        Module::firstOrCreate(['slug' => 'users'], [
            'name' => 'users', 'label' => 'users', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'Usuarios'], 'status' => 1,
        ]);
        $category = Category::create([
            'company_id' => $company->id, 'module' => 'users', 'name' => 'Grupo '.$company->id,
            'slug' => 'grupo', 'path' => 'grupo', 'depth' => 0, 'position' => 1, 'status' => 1,
        ]);
        $user->categories()->attach($category->id, ['company_id' => $company->id]);

        return $category;
    }

    public function test_category_search_requires_a_local_category(): void
    {
        $this->grant('users.index');
        $member = $this->member($this->active);
        $category = $this->category($this->active, $member);
        $other = $this->category($this->other, $this->member($this->other));
        $this->get(route('users.categories'))->assertOk();
        $this->getJson(route('users.categories.search', ['category_id' => $category->id]))
            ->assertOk()->assertJsonPath('users.0.id', $member->id)->assertJsonPath('total', 1);
        $this->getJson(route('users.categories.search', ['category_id' => $other->id]))->assertNotFound();
    }

    public function test_quick_view_uses_session_for_crm_and_keeps_global_memberships(): void
    {
        $this->actor->assignRole('Super Admin');
        $this->contact($this->actor, $this->active);
        $local = $this->category($this->active, $this->actor);
        $foreign = $this->category($this->other, $this->actor);
        $this->getJson(route('users.show', [$this->actor, 'company_id' => $this->other->id]))
            ->assertOk()->assertJsonCount(2, 'data.companies')->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.id', $local->id)
            ->assertJsonPath('data.contact_subtype_id', $local->id)
            ->assertJsonPath('data.contact_type_code', 'cli');
        $this->withSession(['currentCompany' => $this->other->id])
            ->getJson(route('users.show', [$this->actor, 'company_id' => $this->active->id]))
            ->assertOk()->assertJsonPath('data.contact_type_code', null)
            ->assertJsonPath('data.contact_subtype_id', $foreign->id)
            ->assertJsonCount(1, 'data.categories')->assertJsonPath('data.categories.0.id', $foreign->id);
    }

    public function test_global_gallery_handles_namesakes_and_featured_images_independently(): void
    {
        $user = $this->member($this->other);
        $existing = UserImage::create(['user_id' => $this->actor->id, 'image' => 'original.png', 'featured' => true, 'public' => true]);
        $url = route('user-images.store');
        $this->postJson($url)->assertStatus(400);
        $this->postJson($url, ['entity_id' => $user->id])->assertUnprocessable();
        $this->postJson($url, [
            'entity_id' => $user->id, 'file' => UploadedFile::fake()->create('large.png', 3073, 'image/png'),
        ])->assertUnprocessable();
        $images = [];
        foreach ([1, 2] as $i) {
            $images[] = $this->postJson($url, [
                'entity_id' => $user->id, 'file' => UploadedFile::fake()->create('foto.png', 1, 'image/png'),
            ])->assertCreated()->assertJsonPath('user_id', $user->id)->json();
        }
        [$first, $second] = $images;
        $this->assertNotSame($first['image'], $second['image']);
        Storage::disk('public')->assertExists(['users/'.$first['image'], 'users/'.$second['image']]);
        foreach ([$first['id'], $second['image']] as $identifier) {
            $this->postJson(route('user-images.set-featured'), ['image' => $identifier])
                ->assertOk()->assertJsonCount(2, 'images');
        }
        $this->assertFalse(UserImage::findOrFail($first['id'])->featured);
        $this->assertTrue(UserImage::findOrFail($second['id'])->featured);
        $this->assertTrue($existing->refresh()->featured);
        $this->deleteJson(route('user-images.delete', $first['image']))->assertOk();
        Storage::disk('public')->assertMissing('users/'.$first['image']);
        Storage::disk('public')->assertExists('users/'.$second['image']);
        $this->deleteJson(route('user-images.delete', $second['id']))->assertOk();
        $this->deleteJson(route('user-images.delete', $second['id']))->assertNotFound();
        $this->assertDatabaseCount('user_images', 1);
    }

    private function editAccount(Company $company, string $name): \App\Models\CrmAccount
    {
        return \App\Models\CrmAccount::forceCreate([
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
            'company_id' => $company->id, 'name' => $name, 'status' => 1,
        ]);
    }

    public function test_edit_hides_foreign_default_account_even_for_super_admin_without_repairing_data(): void
    {
        $this->actor->assignRole('Super Admin');
        $user = $this->member($this->active);
        $foreign = $this->editAccount($this->other, 'Externa');
        $contact = $this->contact($user, $this->active);
        $contact->update(['crm_account_id' => $foreign->id]);

        $this->get(route('users.edit', $user))->assertOk()->assertInertia(fn ($page) => $page
            ->where('crm_contact.id', $contact->id)->where('crm_account', null)
            ->where('crm_contact.crm_account_id', null));
        $this->assertSame($foreign->id, $contact->refresh()->crm_account_id);
    }

    public function test_edit_requested_account_needs_a_local_link_to_this_user(): void
    {
        $this->grant('users.edit');
        $user = $this->member($this->active);
        $default = $this->editAccount($this->active, 'Base');
        $requested = $this->editAccount($this->active, 'Solicitud');
        $this->contact($user, $this->active)->update(['crm_account_id' => $default->id]);
        $this->contact($user, $this->other)->update(['crm_account_id' => $requested->id]);
        $url = route('users.edit', [$user, 'from_account' => $requested->id]);
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('crm_account.id', $default->id));

        $this->contact($user, $this->active)->update(['crm_account_id' => $requested->id]);
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->where('crm_account.id', $requested->id)->where('crm_account.company_id', $this->active->id));
    }

    public function test_edit_uses_authenticated_profile_and_preserves_global_memberships_and_local_data(): void
    {
        $url = route('users.edit', $this->actor);
        $this->get($url)->assertForbidden();
        $this->grant('users.edit');
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('Admin/User/Edit')
            ->where('profile', true)->where('can_delete_user', false)->where('slug', 'users')
            ->where('company_context.type', 'company')->has('user_companies', 2)
            ->where('pivot.company_id', $this->active->id)->where('crm_contact', null)
            ->has('user.formatted_created_at')->has('user.formatted_updated_at')
            ->has('roles')->has('user_roles')->has('permissions')->has('images')->has('addresses'));

        $user = $this->member($this->other);
        $this->contact($user, $this->other);
        $local = $this->contact($user, $this->active);
        $this->category($this->other, $user);
        $category = $this->category($this->active, $user);
        $this->get(route('users.edit', [$user, true]))->assertOk()->assertInertia(fn ($page) => $page
            ->where('profile', false)->where('can_delete_user', false)->where('pivot', null)
            ->where('slug', 'crm-contacts')->where('module', 'crm')->where('crm_contact.id', $local->id)
            ->where('company_context.type', 'contact')->where('company.id', $this->active->id)
            ->has('contact_subtypes', 1)->where('contact_subtypes.0.id', $category->id)
            ->where('contact_subtype_id.category_id', $category->id)->has('user_companies', 1));
    }
}
