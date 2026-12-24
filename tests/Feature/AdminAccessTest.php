<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\FakesLoginCaptcha;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase, FakesLoginCaptcha;

    private User $actor;
    private Company $first;
    private Company $second;
    private Role $local;
    private Role $other;
    private Permission $permission;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Http::preventStrayRequests();
        $this->actor = User::factory()->create(['isAdmin' => true, 'password' => bcrypt('synthetic-pass')]);
        [$this->first, $this->second] = Company::factory()->count(2)->create([
            'created_by' => $this->actor->id, 'status' => 1,
        ]);
        $this->actor->companies()->attach([$this->first->id, $this->second->id], ['position' => 'test']);
        Module::firstOrCreate(['slug' => 'settings'], [
            'name' => 'settings', 'label' => 'settings', 'color' => '#3788d8',
            'icon' => 'box', 'level' => '2', 'translations' => ['es' => 'Ajustes'], 'status' => 1,
        ]);
        Role::findOrCreate('Super Admin', 'web');
        $this->local = Role::create(['name' => 'Local', 'company_id' => $this->first->id, 'universal' => false]);
        $this->other = Role::create(['name' => 'Other', 'company_id' => $this->second->id, 'universal' => false]);
        $this->permission = Permission::findOrCreate('users.index', 'web');
        foreach (['roles.update', 'roles.index', 'permissions.index', 'users.create'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    private function enter(): void
    {
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->first->id, 'companyModules' => ['settings'],
        ]);
    }

    private function credentials(): array
    {
        return ['email' => $this->actor->email, 'password' => 'synthetic-pass', 'recaptcha_token' => 'synthetic'];
    }

    public function test_strict_login_rejects_a_low_score_with_valid_credentials(): void
    {
        config(['security.strict_auth' => true, 'services.recaptcha.min_score' => 0.5]);
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true, 'action' => 'login', 'score' => 0.1,
        ])]);
        $this->post('/login', $this->credentials())->assertSessionHasErrors('email');
        Http::assertSentCount(1);
        $this->assertGuest();
    }

    public function test_login_throttle_expires_after_five_failures(): void
    {
        $this->freezeTime();
        $this->fakeLoginCaptcha();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['password' => 'incorrect'] + $this->credentials())->assertSessionHasErrors('email');
        }
        $this->post('/login', $this->credentials())->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(59)->seconds();
        $this->post('/login', $this->credentials())->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(1)->seconds();
        $this->post('/login', $this->credentials())->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($this->actor);
    }

    public function test_admin_flag_alone_does_not_grant_user_or_role_management(): void
    {
        $this->enter();
        $this->postJson(route('users.store'), ['email' => 'blocked@example.test'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.test']);
        $this->getJson(route('permissions.filtered-data'))->assertForbidden();
        $this->getJson(route('roles.filtered-data'))->assertForbidden();
        $this->postJson(route('roles.set-permission', $this->local), [
            'permission_id' => $this->permission->id, 'assigned' => true,
        ])->assertForbidden();
        $this->assertFalse($this->local->fresh()->hasPermissionTo($this->permission));
        Notification::assertNothingSent();
    }

    public function test_role_manager_can_assign_and_revoke_local_permissions(): void
    {
        $this->actor->givePermissionTo('roles.update');
        $this->enter();
        foreach ([true, false] as $assigned) {
            $this->post(route('roles.set-permission', $this->local), [
                'permission_id' => $this->permission->id, 'assigned' => $assigned,
            ])->assertRedirect();
            $this->assertSame($assigned, $this->local->fresh()->hasPermissionTo($this->permission));
        }
    }

    public function test_super_admin_must_switch_before_changing_a_company_role(): void
    {
        $this->actor->assignRole('Super Admin');
        $this->enter();
        $url = route('roles.set-permission', $this->other);
        $payload = ['permission_id' => $this->permission->id, 'assigned' => true];
        $this->postJson($url, $payload)->assertForbidden();
        $this->assertFalse($this->other->fresh()->hasPermissionTo($this->permission));
        $this->withSession(['currentCompany' => $this->second->id])->post($url, $payload)->assertRedirect();
        $this->assertTrue($this->other->fresh()->hasPermissionTo($this->permission));
    }

    public function test_role_exports_follow_the_active_company(): void
    {
        $this->actor->givePermissionTo('roles.index');
        $this->enter();
        $url = route('roles.filtered-data');
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'roles')->assertJsonPath('roles.0.id', $this->local->id);
        $this->withSession(['currentCompany' => $this->second->id])->getJson($url)
            ->assertOk()->assertJsonCount(1, 'roles')->assertJsonPath('roles.0.id', $this->other->id);
    }

    public function test_permission_export_does_not_reuse_the_role_export(): void
    {
        $this->actor->givePermissionTo(['roles.index', 'permissions.index']);
        $this->enter();
        $this->getJson(route('roles.filtered-data'))->assertOk()->assertJsonPath('roles.0.name', 'Local');
        $this->getJson(route('permissions.filtered-data'))->assertOk()
            ->assertJsonFragment(['name' => 'users.index'])->assertJsonMissing(['name' => 'Local']);
    }

    public function test_universal_role_is_shared_but_exports_remain_user_specific(): void
    {
        $shared = Role::create(['name' => 'Shared', 'company_id' => null, 'universal' => true]);
        $this->actor->assignRole('Super Admin');
        $this->enter();
        $url = route('roles.filtered-data');
        $this->getJson($url)->assertOk()->assertJsonFragment(['name' => 'Shared'])
            ->assertJsonMissing(['name' => 'Other']);
        $reader = User::factory()->create(['isAdmin' => true]);
        $reader->companies()->attach($this->first->id, ['position' => 'test']);
        $reader->givePermissionTo('roles.index');
        $this->actingAs($reader)->getJson($url)->assertOk()
            ->assertJsonMissing(['name' => 'Shared'])->assertJsonFragment(['name' => 'Local']);
        $this->assertFalse(\App\Support\CompanyResource::outside($shared, $this->first->id));
    }

    public function test_disabled_settings_module_prevents_role_changes(): void
    {
        $this->actor->givePermissionTo('roles.update');
        $this->enter();
        $this->withSession(['companyModules' => []])->post(route('roles.set-permission', $this->local), [
            'permission_id' => $this->permission->id, 'assigned' => true,
        ])->assertRedirect(route('dashboard.index'));
        $this->assertFalse($this->local->fresh()->hasPermissionTo($this->permission));
    }

    private function beginSecondFactor(): \App\Models\UserLoginCode
    {
        $this->fakeLoginCaptcha();
        \App\Models\CompanySetting::updateOrCreate(['company_id' => $this->second->id], ['require_2fa' => true]);
        $this->post('/login', $this->credentials())->assertRedirect(route('login.verify.show'))
            ->assertSessionHas('pending_login.user_id', $this->actor->id);
        $this->assertGuest();
        Notification::assertSentTo($this->actor, \App\Notifications\LoginCodeNotification::class);

        return \App\Models\UserLoginCode::where('user_id', $this->actor->id)->sole();
    }

    public function test_second_factor_is_required_when_one_company_requires_it(): void
    {
        $challenge = $this->beginSecondFactor();
        $url = route('login.verify.store');
        $this->post($url, ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post($url, ['code' => (string) $challenge->code])->assertRedirect(route('dashboard.index'))
            ->assertSessionMissing('pending_login');
        $this->assertAuthenticatedAs($this->actor);
        $this->assertNotNull($challenge->fresh()->used_at);
    }

    public function test_expired_second_factor_does_not_create_a_session(): void
    {
        $challenge = $this->beginSecondFactor();
        $this->travel(11)->minutes();
        $this->post(route('login.verify.store'), ['code' => (string) $challenge->code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertNull($challenge->fresh()->used_at);
    }

    public function test_failed_login_counter_is_specific_to_email_and_ip(): void
    {
        $this->fakeLoginCaptcha();
        $other = User::factory()->create(['isAdmin' => true, 'password' => bcrypt('synthetic-pass')]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['password' => 'incorrect'] + $this->credentials())->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $other->email] + $this->credentials());
        $this->assertAuthenticatedAs($other);
        $this->post('/logout');
        $this->post('/login', $this->credentials())->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->post('/login', $this->credentials());
        $this->assertAuthenticatedAs($this->actor);
    }

    public function test_successful_login_clears_previous_failures(): void
    {
        $this->fakeLoginCaptcha();
        for ($i = 0; $i < 2; $i++) {
            for ($failure = 0; $failure < 4; $failure++) {
                $this->post('/login', ['password' => 'incorrect'] + $this->credentials())
                    ->assertSessionHasErrors('email');
            }
            $this->post('/login', $this->credentials());
            $this->assertAuthenticatedAs($this->actor);
            $this->post('/logout');
            $this->assertGuest();
        }
    }
}
