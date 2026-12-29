<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyModule;
use App\Models\CompanySetting;
use App\Models\Module;
use App\Models\User;
use App\Models\UserCompany;
use App\Support\CompanyContext;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanySessionTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private Company $first;
    private Company $second;
    private Company $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->create(['isAdmin' => true]);
        $this->actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
        [$this->first, $this->second, $this->foreign] = Company::factory()->count(3)->create([
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'status' => 1,
        ]);
        $this->actor->companies()->attach([$this->first->id, $this->second->id], ['position' => 'test']);
        foreach (['crm' => $this->first, 'products' => $this->second] as $slug => $company) {
            $module = Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
            CompanyModule::create(['company_id' => $company->id, 'module_id' => $module->id]);
            CompanySetting::updateOrCreate(['company_id' => $company->id], ['require_2fa' => false]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->first->id,
            'companies' => [$this->first, $this->second],
            'companyModules' => ['crm'],
            'companySettings' => CompanySetting::companySettings($this->first->id),
        ]);
    }

    private function revoke(Company $company): void
    {
        UserCompany::where('user_id', $this->actor->id)->where('company_id', $company->id)->delete();
    }

    public function test_company_selection_requires_csrf_protection_and_an_active_link(): void
    {
        // Mantener la validación real de Laravel incluso en el proceso PHPUnit.
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $url = route('companies.select');
        $payload = ['selectedCompany' => $this->second->id];
        $token = $this->app['session']->token();
        foreach ([[], ['X-CSRF-TOKEN' => 'invalid']] as $headers) {
            $this->postJson($url, $payload, $headers)->assertStatus(419)
                ->assertSessionHas('currentCompany', $this->first->id)
                ->assertSessionHas('companyModules', ['crm']);
        }

        $headers = ['X-CSRF-TOKEN' => $token];
        $this->postJson($url, ['selectedCompany' => $this->foreign->id], $headers)
            ->assertForbidden()->assertSessionHas('currentCompany', $this->first->id);
        $this->postJson($url, $payload, $headers)->assertRedirect()
            ->assertSessionHas('currentCompany', $this->second->id)
            ->assertSessionHas('companyModules', ['products'])
            ->assertSessionHas('companySettings', fn ($settings) => $settings->company_id === $this->second->id);
    }

    public function test_only_post_replaces_company_context_modules_and_settings(): void
    {
        $this->post(route('companies.select'), ['selectedCompany' => $this->second->id])
            ->assertRedirect()->assertSessionHas('currentCompany', $this->second->id)
            ->assertSessionHas('companyModules', ['products'])
            ->assertSessionHas('companySettings', fn ($s) => $s->company_id === $this->second->id);
        $this->assertSame($this->second->id, app(CompanyContext::class)->id());
        $this->get(route('companies.select-get', $this->first))
            ->assertStatus(405)->assertHeader('Allow', 'POST')
            ->assertSessionHas('currentCompany', $this->second->id)
            ->assertSessionHas('companyModules', ['products'])
            ->assertSessionHas('companySettings', fn ($s) => $s->company_id === $this->second->id);
        $this->assertSame($this->second->id, app(CompanyContext::class)->id());
    }

    public function test_legacy_selector_still_requires_the_directory_permission(): void
    {
        $this->actor->removeRole('Super Admin');
        $url = route('companies.select-get', $this->second);
        $this->getJson($url)->assertForbidden()->assertSessionHas('currentCompany', $this->first->id);
        $this->actor->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('companies.index', 'web'));
        $this->getJson($url)->assertStatus(405)->assertHeader('Allow', 'POST')
            ->assertSessionHas('currentCompany', $this->first->id);
    }

    public function test_unlinked_or_revoked_target_cannot_replace_valid_session(): void
    {
        $this->revoke($this->second);
        foreach ([$this->foreign, $this->second] as $target) {
            $this->assertRejected($target);
        }
    }

    private function assertRejected(Company $target): void
    {
        $this->postJson(route('companies.select'), ['selectedCompany' => $target->id])->assertForbidden();
        $this->getJson(route('companies.select-get', $target))->assertStatus(405)->assertHeader('Allow', 'POST')
            ->assertSessionHas('currentCompany', $this->first->id)
            ->assertSessionHas('companyModules', ['crm']);
        $this->assertAuthenticatedAs($this->actor);
        $this->assertSame($this->first->id, app(CompanyContext::class)->id());
    }

    public function test_inactive_target_is_rejected_by_both_selectors(): void
    {
        $this->second->update(['status' => 0]);
        $this->assertRejected($this->second);
    }

    public function test_revoked_active_link_ends_session_before_an_export(): void
    {
        $this->revoke($this->first);
        $this->assertSessionEnded('companies.filtered-data');
    }

    public function test_inactive_company_ends_session_even_on_refresh(): void
    {
        $this->first->update(['status' => 0]);
        $this->assertSessionEnded('companies.refresh-session');
    }

    private function assertSessionEnded(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'))
            ->assertSessionHas('status', __('empresa_usuario_no_autorizado'))
            ->assertSessionMissing('currentCompany')->assertSessionMissing('companyModules')
            ->assertSessionMissing('companySettings');
        $this->assertGuest();
        $this->assertNull(app(CompanyContext::class)->id());
        $this->get(route('login'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('status', __('empresa_usuario_no_autorizado')));
    }

    public function test_refresh_reloads_modules_and_settings_from_the_active_company(): void
    {
        $this->withSession(['companyModules' => ['products'],
            'companySettings' => CompanySetting::companySettings($this->second->id)])
            ->get(route('companies.refresh-session'))->assertRedirect(route('dashboard.index'))
            ->assertSessionHas('companyModules', ['crm'])
            ->assertSessionHas('companySettings', fn ($s) => $s->company_id === $this->first->id);
    }

    public function test_export_forgets_a_revoked_secondary_link_immediately(): void
    {
        $url = route('companies.filtered-data');
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'companies');
        $this->revoke($this->second);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'companies')
            ->assertJsonPath('companies.0.id', $this->first->id);
    }

    public function test_export_with_identical_filters_is_scoped_to_the_current_user(): void
    {
        $url = route('companies.filtered-data');
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'companies');
        $other = User::factory()->create(['isAdmin' => true]);
        $other->assignRole('Super Admin');
        $other->companies()->attach($this->first->id, ['position' => 'test']);
        $this->actingAs($other)->getJson($url)->assertOk()->assertJsonCount(1, 'companies')
            ->assertJsonPath('companies.0.id', $this->first->id);
    }

    public function test_revoked_secondary_company_disappears_from_the_selector(): void
    {
        $this->revoke($this->second);
        $this->get(route('dashboard.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->has('sessionData.companies', 1)
                ->where('sessionData.companies.0.id', $this->first->id));
    }

    public function test_initial_refresh_with_one_company_sets_the_complete_context(): void
    {
        $this->revoke($this->second);
        $this->withSession(['currentCompany' => null, 'companySettings' => null, 'companyModules' => []])
            ->get(route('companies.refresh-session'))->assertRedirect(route('dashboard.index'))
            ->assertSessionHas('currentCompany', $this->first->id)
            ->assertSessionHas('companyModules', ['crm'])
            ->assertSessionHas('companySettings', fn ($s) => $s->company_id === $this->first->id);
        $this->assertSame($this->first->id, app(CompanyContext::class)->id());
    }
}
