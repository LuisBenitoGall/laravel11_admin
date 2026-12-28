<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\User;
use App\Models\UserCompany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SharedUserDeletionTest extends TestCase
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

    public function test_shared_member_only_loses_active_membership_and_local_contacts(): void
    {
        $this->grant('users.index', 'users.destroy');
        $user = $this->member($this->active);
        $user->companies()->attach($this->other->id, ['position' => 'other']);
        $local = $this->contact($user, $this->active);
        $foreign = $this->contact($user, $this->other);
        $before = $user->refresh()->getRawOriginal();
        $export = route('users.filtered-data');
        $this->getJson($export)->assertJsonCount(2, 'users');
        $url = route('users.destroy', $user);
        $filters = ['name' => 'Equipo', 'per_page' => 10, 'page' => 2];
        $this->from(route('users.index', $filters))->delete($url, $filters + ['company_id' => $this->other->id])
            ->assertRedirect(route('users.index', $filters))
            ->assertSessionHas('msg', __('empresa_desvinculada_ok'));
        $this->assertSame($before, $user->refresh()->getRawOriginal());
        $this->assertSoftDeleted($local);
        $this->assertNotSoftDeleted($foreign);
        $this->assertSoftDeleted('user_companies', ['user_id' => $user->id, 'company_id' => $this->active->id]);
        $this->assertDatabaseHas('user_companies', [
            'user_id' => $user->id, 'company_id' => $this->other->id, 'deleted_at' => null, 'position' => 'other',
        ]);
        $this->assertFalse(UserCompany::usersByCompany($this->active->id)->contains('id', $user->id));
        $this->getJson($export)->assertJsonCount(1, 'users');
        $this->get(route('users.index'))->assertInertia(fn ($page) => $page->has('users.data', 1));
        $this->deleteJson($url)->assertNotFound();
        $this->withSession(['currentCompany' => $this->other->id])->getJson($export)->assertJsonCount(2, 'users');
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($foreign);
        Notification::assertNothingSent();
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_foreign_contact_alone_protects_the_global_identity(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $foreign = $this->contact($user, $this->other);
        $this->delete(route('users.destroy', $user))->assertRedirect();
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($foreign);
        $this->assertFalse($user->companies()->exists());
    }

    public function test_inactive_company_still_protects_a_live_membership(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $user->companies()->attach($this->other->id, ['position' => 'other']);
        $this->other->update(['status' => 0]);
        $this->delete(route('users.destroy', $user))->assertRedirect();
        $this->assertNotSoftDeleted($user);
        $this->assertDatabaseHas('user_companies', [
            'user_id' => $user->id, 'company_id' => $this->other->id, 'deleted_at' => null,
        ]);
    }

    public function test_historical_relations_do_not_prevent_exclusive_soft_delete(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $user->companies()->attach($this->other->id, ['position' => 'old', 'deleted_at' => now()->subDay()]);
        $old = $this->contact($user, $this->other);
        $old->delete();
        $local = $this->contact($user, $this->active);
        $this->delete(route('users.destroy', $user))->assertRedirect();
        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($local);
        $this->assertSoftDeleted($old);
    }

    public function test_direct_requests_cannot_remove_self_super_admin_or_non_members(): void
    {
        $this->grant('users.destroy');
        $protected = $this->member($this->active);
        $protected->assignRole('Super Admin');
        $outside = $this->member($this->other);
        $contact = $this->contact($outside, $this->active);
        foreach ([false, true] as $admin) {
            if ($admin) {
                $this->actor->assignRole('Super Admin');
            }
            $this->deleteJson(route('users.destroy', $this->actor))->assertForbidden();
            $this->deleteJson(route('users.destroy', $protected))->assertForbidden();
            $this->deleteJson(route('users.destroy', $outside))->assertNotFound();
        }
        foreach ([$this->actor, $protected, $outside, $contact] as $model) {
            $this->assertNotSoftDeleted($model);
        }
    }

    public function test_failure_during_exclusive_deletion_rolls_back_contact_changes(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $contact = $this->contact($user, $this->active);
        User::deleting(function (User $target) use ($user) {
            if ($target->is($user)) {
                throw new \RuntimeException('Synthetic failure');
            }
        });
        $this->deleteJson(route('users.destroy', $user))->assertServerError();
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($contact);
        $this->assertTrue($user->companies()->whereKey($this->active->id)->exists());
    }

    public function test_removed_membership_ends_existing_session_without_switching_company(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $user->forceFill(['isAdmin' => true])->save();
        $user->companies()->attach($this->other->id, ['position' => 'other']);
        $this->delete(route('users.destroy', $user))->assertRedirect();
        $this->actingAs($user)->withSession(['currentCompany' => $this->active->id])
            ->get(route('users.index'))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
        $this->assertNotSoftDeleted($user);
    }

    public function test_user_directory_and_edit_controls_exclude_protected_targets(): void
    {
        $this->grant('users.index', 'users.edit', 'users.destroy');
        $member = $this->member($this->active);
        $protected = $this->member($this->active);
        $protected->assignRole('Super Admin');
        $page = $this->get(route('users.index'))->assertOk();
        $rows = collect($page->viewData('page')['props']['users']['data'])->keyBy('id');
        $this->assertFalse($rows[$this->actor->id]['can_delete_user']);
        $this->assertFalse($rows[$protected->id]['can_delete_user']);
        $this->assertTrue($rows[$member->id]['can_delete_user']);
        $this->get(route('users.edit', $member))->assertInertia(fn ($page) => $page->where('can_delete_user', true));
        $this->get(route('users.edit', $protected))->assertInertia(fn ($page) => $page->where('can_delete_user', false));
    }

    private function crm(): void
    {
        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm', 'label' => 'crm', 'color' => '#3788d8', 'icon' => 'users',
            'level' => '2', 'translations' => ['es' => 'CRM'], 'status' => 1,
        ]);
        $this->grant('crm-contacts.index', 'crm-contacts.destroy', 'leads');
        $this->withSession(['companyModules' => ['crm']]);
    }

    public function test_contact_row_keeps_user_id_and_only_exposes_unambiguous_local_contact(): void
    {
        $this->crm();
        $user = $this->member($this->active);
        $contact = $this->contact($user, $this->active);
        $this->assertNotEquals($user->id, $contact->id);
        $foreign = $this->contact($user, $this->other);
        $index = route('crm-contacts.index', ['sort_field' => 'created_at']);
        $this->get($index)->assertInertia(fn ($page) => $page
            ->where('table.rows.data.0.id', $user->id)->where('table.rows.data.0.crm_contact_id', $contact->id));
        $lead = CrmContact::create([
            'user_id' => $user->id, 'company_id' => $this->active->id, 'contact_type' => 'clp', 'status' => 1,
        ]);
        $this->get($index)->assertInertia(fn ($page) => $page->has('table.rows.data', 1)
            ->where('table.rows.data.0.crm_contact_id', null));
        $this->get(route('crm-leads.index'))->assertInertia(fn ($page) => $page
            ->where('table.rows.data.0.crm_contact_id', $lead->id));
        $this->deleteJson(route('users.destroy', $user))->assertForbidden();
        $this->deleteJson(route('crm-contacts.destroy', $lead))->assertOk();
        $this->assertSoftDeleted($lead);
        $this->assertNotSoftDeleted($contact);
        $this->assertNotSoftDeleted($foreign);
        $this->assertNotSoftDeleted($user);
        $this->get($index)->assertInertia(fn ($page) => $page->where('table.rows.data.0.crm_contact_id', $contact->id));
    }

    public function test_account_unlink_from_directory_preserves_membership_and_returns_to_filters(): void
    {
        $this->crm();
        $user = $this->member($this->other);
        $account = new \App\Models\CrmAccount([
            'company_id' => $this->active->id, 'linked_company_id' => $this->other->id,
            'name' => 'Cuenta', 'status' => 1,
        ]);
        $account->created_by = $account->updated_by = $this->actor->id;
        $account->save();
        $contact = $this->contact($user, $this->active);
        $contact->update(['crm_account_id' => $account->id]);
        $from = route('crm-contacts.index', ['page' => 2]);
        $this->from($from)->withHeaders(['X-Inertia' => 'true'])
            ->delete(route('crm-contacts.destroy', $contact))->assertRedirect($from);
        $this->assertNull($contact->refresh()->crm_account_id);
        $this->assertNotSoftDeleted($contact);
        $this->assertNotSoftDeleted($user);
        $this->assertTrue($user->companies()->whereKey($this->other->id)->exists());
    }

    public function test_commercial_export_stops_showing_a_removed_membership(): void
    {
        $this->grant('users.index', 'users.destroy');
        $user = $this->member($this->active);
        $foreign = $this->contact($user, $this->other);
        \App\Models\CustomerProvider::create([
            'customer_id' => $this->active->id, 'provider_id' => $this->other->id,
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'status' => true,
        ]);
        $url = route('users.contacts-filtered-data', ['email' => $user->email]);
        $this->withSession(['currentCompany' => $this->other->id])->getJson($url)
            ->assertOk()->assertJsonCount(1, 'users');
        $this->withSession(['currentCompany' => $this->active->id])->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));
        $this->withSession(['currentCompany' => $this->other->id])->getJson($url)
            ->assertOk()->assertJsonCount(0, 'users');
        $this->assertNotSoftDeleted($foreign);
    }

    public function test_failed_shared_unlink_preserves_both_memberships_and_contacts(): void
    {
        $this->grant('users.destroy');
        $user = $this->member($this->active);
        $user->companies()->attach($this->other->id, ['position' => 'other']);
        $local = $this->contact($user, $this->active);
        $foreign = $this->contact($user, $this->other);
        $failed = false;
        \Illuminate\Support\Facades\DB::listen(function (\Illuminate\Database\Events\QueryExecuted $event) use (&$failed) {
            if (!$failed && preg_match('/^update ["\x60]?user_companies["\x60]? set .*deleted_at/i', $event->sql)) {
                $failed = true;
                throw new \RuntimeException('Synthetic unlink failure');
            }
        });
        $this->deleteJson(route('users.destroy', $user))->assertServerError();
        $this->assertTrue($failed);
        $this->assertSame(2, $user->companies()->count());
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($local);
        $this->assertNotSoftDeleted($foreign);
    }
}
