<?php

namespace Tests\Feature;

use App\Jobs\SyncMarketingListToBrevo;
use App\Models\Company;
use App\Models\MarketingCampaign;
use App\Models\MarketingList;
use App\Models\MarketingListUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingCampaignTest extends TestCase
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
        $this->actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
        [$this->company, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->company->id, $this->other->id], ['position' => 'test']);
        $this->actingAs($this->actor)->withSession(['currentCompany' => $this->company->id, 'locale' => 'es']);
    }

    private function makeList(Company $company): MarketingList
    {
        return MarketingList::factory()->create([
            'company_id' => $company->id, 'owner_id' => $this->actor->id, 'status' => 1,
            'created_by' => $this->actor->id, 'updated_by' => $this->actor->id, 'members_count' => 0,
        ]);
    }

    private function campaign(): MarketingCampaign
    {
        $this->post(route('marketing-campaigns.store'), [
            'name' => 'Boletín', 'owner_id' => $this->actor->id, 'status' => 1,
            'company_id' => $this->other->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $campaign = MarketingCampaign::sole();
        $this->assertEquals($this->company->id, $campaign->company_id);

        return $campaign;
    }

    public function test_export_respects_listing_scope_filters_and_current_data(): void
    {
        $campaign = $this->campaign();
        $list = $this->makeList($this->company);
        $this->actor->removeRole('Super Admin');
        foreach (['campaigns', 'lists'] as $key) {
            $this->getJson(route("marketing-{$key}.filtered-data"))->assertForbidden();
        }
        $this->actor->givePermissionTo(Permission::findOrCreate('marketing', 'web'));
        foreach (['campaigns' => $campaign, 'lists' => $list] as $key => $local) {
            $this->getJson(route("marketing-{$key}.filtered-data"))->assertRedirect();
            $this->actor->givePermissionTo(Permission::findOrCreate("marketing-{$key}.index", 'web'));
            $local->forceFill(['name' => 'Prueba'])->save();
            $local->replicate()->forceFill(['company_id' => $this->other->id])->save();
            $url = route("marketing-{$key}.filtered-data", ['name' => 'Prueba']);
            $this->getJson($url)->assertOk()->assertJsonCount(1, $key)->assertJsonPath("{$key}.0.id", $local->id);
            $local->forceFill(['name' => 'Otra'])->save();
            $this->getJson($url)->assertOk()->assertJsonCount(0, $key);
        }
    }

    public function test_campaign_preview_requires_marketing_and_separates_edit_access(): void
    {
        $campaign = $this->campaign();
        $campaign->forceFill([
            'campaign_code' => 'B01', 'campaign_type' => 'Email',
            'start_at' => '2026-03-05', 'finish_at' => '2026-03-20',
        ])->save();
        $before = $campaign->refresh()->getAttributes();
        $url = route('marketing-campaigns.show', $campaign);
        $this->actor->removeRole('Super Admin');
        $this->getJson($url)->assertForbidden();
        $this->actor->givePermissionTo(Permission::findOrCreate('marketing', 'web'));
        $this->getJson($url.'?company_id='.$this->other->id)->assertOk()->assertExactJson(['data' => [
            'id' => $campaign->id, 'name' => 'Boletín', 'code' => 'B01', 'type' => 'Email',
            'start_at' => '05/03/2026', 'finish_at' => '20/03/2026', 'can_edit' => false,
        ]]);
        $this->getJson(route('marketing-campaigns.edit', $campaign))->assertForbidden();
        $this->actor->givePermissionTo(Permission::findOrCreate('marketing-campaigns.edit', 'web'));
        $this->getJson($url)->assertOk()->assertJsonPath('data.can_edit', true);
        $this->get(route('marketing-campaigns.edit', $campaign))->assertOk();
        $this->assertSame($before, $campaign->refresh()->getAttributes());
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson($url)->assertForbidden();
    }

    public function test_campaign_preview_keeps_super_admin_in_the_active_company_and_excludes_deleted_records(): void
    {
        $campaign = $this->campaign();
        $url = route('marketing-campaigns.show', $campaign);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson($url)->assertForbidden();
        $this->withSession(['currentCompany' => $this->company->id]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $campaign->id)
            ->assertJsonPath('data.start_at', '')->assertJsonPath('data.finish_at', '');
        $campaign->delete();
        $this->getJson($url)->assertNotFound();
    }

    public function test_campaign_lifecycle_and_company_switch(): void
    {
        $campaign = $this->campaign();
        $this->get(route('marketing-campaigns.index'))->assertOk()
            ->assertInertia(fn ($view) => $view->where('campaigns.data.0.name', 'Boletín'));
        $this->get(route('marketing-campaigns.edit', $campaign))->assertOk();
        $update = route('marketing-campaigns.update', $campaign);
        $this->put($update, ['name' => 'Revisión', 'owner_id' => $this->actor->id, 'status' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('marketing-campaigns.edit', $campaign));
        $this->assertSame('Revisión', $campaign->refresh()->name);
        $status = route('marketing-campaigns.status');
        $this->postJson($status, ['id' => $campaign->id])->assertOk();
        $this->assertEquals(0, $campaign->refresh()->status);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->postJson($status, ['id' => $campaign->id])->assertNotFound();
        $this->putJson($update, ['name' => 'Otra'])->assertForbidden();
        $destroy = route('marketing-campaigns.destroy', $campaign);
        $this->deleteJson($destroy)->assertForbidden();
        $this->assertSame('Revisión', $campaign->refresh()->name);
        $this->withSession(['currentCompany' => $this->company->id])->delete($destroy)->assertRedirect();
        $this->assertSoftDeleted($campaign);
    }

    public function test_campaign_rejects_foreign_form_references(): void
    {
        $campaign = $this->campaign();
        $owner = User::factory()->create();
        $owner->companies()->attach($this->other->id, ['position' => 'test']);
        $owner->companies()->attach($this->company->id, ['position' => 'anterior', 'deleted_at' => now()]);
        foreach ([route('marketing-campaigns.create'), route('marketing-campaigns.edit', $campaign)] as $url) {
            $this->get($url)->assertOk()->assertInertia(fn ($view) => $view
                ->where('owners', fn ($owners) => !collect($owners)->pluck('id')->contains($owner->id)));
        }
        $foreignCenter = \Illuminate\Support\Facades\DB::table('cost_centers')->insertGetId([
            'company_id' => $this->other->id, 'name' => 'Otro', 'slug' => 'otro',
        ]);
        $payload = ['name' => 'Ajena', 'owner_id' => $owner->id, 'cost_center_id' => $foreignCenter, 'status' => 1];
        $this->postJson(route('marketing-campaigns.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['owner_id', 'cost_center_id']);
        $this->putJson(route('marketing-campaigns.update', $campaign), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['owner_id', 'cost_center_id']);
        $this->assertDatabaseCount('marketing_campaigns', 1);
        $this->assertSame('Boletín', $campaign->refresh()->name);
    }

    public function test_attach_detach_restore_and_filter_campaign_lists(): void
    {
        $campaign = $this->campaign();
        $list = $this->makeList($this->company);
        $foreign = $this->makeList($this->other);
        $search = route('marketing-campaigns.lists.search', $campaign);
        $this->getJson($search)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $list->id);
        $this->postJson(route('marketing-campaigns.lists.attach', [$campaign, $foreign]))->assertForbidden();
        $attach = route('marketing-campaigns.lists.attach', [$campaign, $list]);
        $this->postJson($attach)->assertOk();
        $this->postJson($attach)->assertUnprocessable();
        $this->getJson($search)->assertJsonCount(0, 'data');
        $filtered = route('marketing-campaigns.lists.filtered-data', $campaign);
        $this->getJson($filtered)->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson(route('marketing-campaigns.lists.detach', [$campaign, $list]))->assertOk();
        $this->getJson($filtered)->assertJsonCount(0, 'data');
        $this->postJson($attach)->assertOk();
        $this->assertDatabaseCount('marketing_campaign_lists', 1);
        \App\Models\MarketingCampaignList::create([
            'company_id' => $this->company->id, 'marketing_campaign_id' => $campaign->id,
            'marketing_list_id' => $foreign->id,
        ]);
        $this->getJson($filtered)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $list->id);
    }

    public function test_global_members_consent_duplicates_and_count_after_removal(): void
    {
        $list = $this->makeList($this->company);
        $user = User::factory()->create(['status' => 1, 'accept_emails' => false, 'name' => 'Sintetico']);
        $this->getJson(route('marketing-list-users.search', [$list, 'q' => 'Sintetico']))
            ->assertOk()->assertJsonFragment(['id' => $user->id]);
        $payload = ['marketing_list_id' => $list->id, 'user_id' => $user->id];
        $url = route('marketing-list-users.store');
        $this->postJson($url, $payload)->assertUnprocessable();
        $user->forceFill(['accept_emails' => true])->save();
        $id = $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.members_count', 1)->json('data.id');
        $this->postJson($url, $payload)->assertUnprocessable();
        $this->assertEquals(1, $list->refresh()->members_count);
        $this->delete(route('marketing-list-users.destroy', $id))->assertRedirect();
        $this->assertDatabaseMissing('marketing_list_users', ['id' => $id]);
        $this->assertEquals(0, $list->refresh()->members_count);
    }

    public function test_list_lifecycle_and_foreign_member_sources(): void
    {
        $this->post(route('marketing-lists.store'), ['name' => 'Novedades', 'status' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $list = MarketingList::sole();
        $this->assertEquals($this->company->id, $list->company_id);
        $this->getJson(route('marketing-lists.show', $list))->assertOk()->assertJsonPath('data.name', 'Novedades');
        $this->get(route('marketing-lists.edit', $list))->assertOk();
        $this->put(route('marketing-lists.update', $list), ['name' => 'Noticias', 'status' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Noticias', $list->refresh()->name);
        $this->postJson(route('marketing-lists.status'), ['id' => $list->id])->assertOk();
        $this->assertEquals(0, $list->refresh()->status);
        $foreign = $this->makeList($this->other);
        $this->getJson(route('marketing-lists.show', $foreign))->assertForbidden();
        $this->getJson(route('marketing-lists.members.filtered-data', $foreign))->assertForbidden();
        $this->post(route('marketing-list-users.clone', $list), ['source_list_ids' => [$foreign->id]])
            ->assertRedirect()->assertSessionHas('alert');
        $this->delete(route('marketing-lists.destroy', $list))->assertRedirect();
        $this->assertSoftDeleted($list);
    }

    public function test_existing_write_permissions_are_required(): void
    {
        $user = User::factory()->create(['isAdmin' => true]);
        $user->companies()->attach($this->company->id, ['position' => 'test']);
        $campaign = $this->campaign();
        $list = $this->makeList($this->company);
        $this->actingAs($user);
        $this->postJson(route('marketing-campaigns.store'), ['name' => 'Prueba'])->assertForbidden();
        $this->postJson(route('marketing-campaigns.lists.attach', [$campaign, $list]))->assertForbidden();
        $this->deleteJson(route('marketing-campaigns.destroy', $campaign))->assertForbidden();
        $this->deleteJson(route('marketing-lists.destroy', $list))->assertForbidden();
        $this->assertNotSoftDeleted($campaign);
        $this->assertNotSoftDeleted($list);
    }

    public function test_members_have_one_row_across_company_memberships(): void
    {
        $list = $this->makeList($this->company);
        $this->actor->forceFill(['status' => 1, 'accept_emails' => true])->save();
        MarketingListUser::create(['marketing_list_id' => $list->id, 'user_id' => $this->actor->id, 'status' => 1]);
        $this->get(route('marketing-lists.edit', $list))->assertOk()->assertInertia(fn ($view) => $view
            ->has('rows', 1)->where('users.data.0.company_id', $this->company->id));
        $this->getJson(route('marketing-lists.members.filtered-data', $list))
            ->assertOk()->assertJsonCount(1, 'users')->assertJsonPath('users.0.id', $this->actor->id);
    }

    public function test_pending_export_is_not_queued_twice(): void
    {
        $list = $this->makeList($this->company);
        $url = route('marketing-lists.export-brevo', $list);
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertSame('pending', $list->refresh()->brevo_sync_status);
        Queue::assertPushed(SyncMarketingListToBrevo::class, 1);
        Mail::assertNothingOutgoing();
    }

    public function test_list_serialization_hides_exception_details_but_keeps_internal_diagnostic(): void
    {
        $list = $this->makeList($this->company);
        $list->forceFill(['brevo_sync_status' => 'error', 'brevo_sync_error' => 'synthetic-brevo-detail'])->save();
        $this->getJson(route('marketing-lists.show', $list))->assertOk()
            ->assertJsonPath('data.brevo_sync_status', 'error')->assertJsonMissingPath('data.brevo_sync_error')
            ->assertDontSee('synthetic-brevo-detail');
        $this->get(route('marketing-lists.edit', $list))->assertOk()->assertDontSee('synthetic-brevo-detail')
            ->assertInertia(fn ($page) => $page->where('list.brevo_sync_status', 'error')->missing('list.brevo_sync_error'));
        $this->assertSame('synthetic-brevo-detail', $list->refresh()->brevo_sync_error);
    }

    public function test_legacy_brevo_alert_hides_exception_details_without_dispatching(): void
    {
        $list = $this->makeList($this->company);
        app(\App\Support\CompanyContext::class)->set($this->company->id);
        $service = $this->mock(\App\Services\Brevo\BrevoMarketingService::class);
        $service->shouldReceive('ensureRemoteList')->once()->andThrow(new \RuntimeException('synthetic-brevo-detail'));
        \Illuminate\Support\Facades\Log::spy();
        $response = app(\App\Http\Controllers\Admin\MarketingListController::class)
            ->exportToBrevo_DEPRECATED($list, $service);
        $this->assertTrue($response->isRedirect());
        $this->assertSame(__('error_exportando_lista_brevo'), session('alert'));
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->once()
            ->with('marketing-lists.export.legacy', \Mockery::on(fn ($context) =>
                $context['list_id'] === $list->id && !str_contains(json_encode($context), 'synthetic-brevo-detail')
            ));
        Queue::assertNothingPushed();
    }
}

