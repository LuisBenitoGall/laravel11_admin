<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\GoogleCalendarIntegration;
use App\Models\Schedule;
use App\Models\ScheduleEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ScheduleCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private User $member;
    private Company $company;
    private Company $other;
    private Schedule $agenda;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Queue::fake();
        Mail::fake();
        \App\Models\Module::firstOrCreate(['slug' => 'schedule'], [
            'name' => 'schedule', 'label' => 'schedule', 'level' => 2, 'color' => '#3788d8',
            'translations' => serialize(['es' => 'Agenda']), 'status' => 1, 'active' => true,
        ]);
        [$this->actor, $this->member] = User::factory()->count(2)->create(['isAdmin' => true, 'status' => 1]);
        [$this->company, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        foreach ([$this->actor, $this->member] as $user) {
            $user->companies()->attach([$this->company->id, $this->other->id], ['position' => 'test']);
            foreach (['module_schedule', 'schedules.index', 'schedules.create', 'schedules.update',
                'schedules.destroy', 'schedule-events.index', 'schedule-events.create',
                'schedule-events.update', 'schedule-events.destroy'] as $name) {
                $user->givePermissionTo(Permission::findOrCreate($name, 'web'));
            }
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->company->id, 'companyModules' => ['schedule'],
        ]);
        $this->agenda = $this->agenda('own');
    }

    private function agenda(?string $calendar, ?User $owner = null, ?Company $company = null): Schedule
    {
        return Schedule::create([
            'company_id' => ($company ?? $this->company)->id, 'owner_id' => ($owner ?? $this->actor)->id,
            'name' => $calendar ?? 'Local', 'color' => '#3788d8', 'status' => true, 'google_calendar_id' => $calendar,
        ]);
    }

    private function payload(): array
    {
        return ['title' => 'Reunión', 'starts_at' => today()->addDay()->setTime(10, 0), 'ends_at' => today()->addDay()->setTime(10, 30)];
    }

    private function event(Schedule $agenda, ?string $remote = null): ScheduleEvent
    {
        return ScheduleEvent::create($this->payload() + [
            'company_id' => $agenda->company_id, 'schedule_id' => $agenda->id, 'created_by' => $agenda->owner_id,
            'google_event_id' => $remote, 'google_calendar_id' => $remote ? $agenda->google_calendar_id : null,
        ]);
    }

    private function integration(?User $user = null, ?Company $company = null): GoogleCalendarIntegration
    {
        return GoogleCalendarIntegration::create([
            'user_id' => ($user ?? $this->actor)->id, 'company_id' => ($company ?? $this->company)->id,
            'google_email' => 'agenda@example.test', 'access_token' => 'synthetic', 'is_enabled' => true,
            'token_expires_at' => now()->addHour(),
        ]);
    }

    private function remote(string $id): array
    {
        return [
            'id' => $id, 'summary' => 'Remoto', 'updated' => now()->addMinute()->toRfc3339String(),
            'start' => ['dateTime' => today()->addDay()->setTime(11, 0)->toRfc3339String()],
            'end' => ['dateTime' => today()->addDay()->setTime(11, 30)->toRfc3339String()],
        ];
    }

    public function test_schedule_creation_edit_and_deletion_constraints(): void
    {
        $this->post(route('schedules.store'), [
            'name' => 'Trabajo', 'color' => '#123456', 'owner_id' => $this->member->id, 'company_id' => $this->other->id,
        ])->assertRedirect(route('schedules.index'));
        $agenda = Schedule::where('name', 'Trabajo')->sole();
        $this->assertEquals($this->actor->id, $agenda->owner_id);
        $this->assertEquals($this->company->id, $agenda->company_id);
        $this->put(route('schedules.update', $agenda), ['name' => 'Equipo'])->assertRedirect();
        $this->assertSame('Equipo', $agenda->refresh()->name);
        $this->get(route('schedules.index'))->assertOk()->assertInertia(fn ($view) => $view->has('schedules', 2));
        $event = $this->event($agenda);
        $this->deleteJson(route('schedules.destroy', $agenda))->assertForbidden();
        $this->deleteJson(route('schedule-events.destroy', $event))->assertOk();
        $this->delete(route('schedules.destroy', $agenda))->assertRedirect();
        $this->assertSoftDeleted($agenda);
        $this->assertSoftDeleted($event);
    }

    public function test_sharing_roles_and_revocation(): void
    {
        $share = route('schedules.authorized-users.update', $this->agenda);
        $store = route('schedule-events.store', $this->agenda);
        $payload = $this->payload();
        $payload['starts_at'] = $payload['starts_at']->toIso8601String();
        $payload['ends_at'] = $payload['ends_at']->toIso8601String();
        $role = fn ($role) => ['authorized_users' => [['user_id' => $this->member->id, 'role' => $role]]];
        $this->putJson($share, [])->assertUnprocessable();
        $this->putJson($share, $role('owner'))->assertUnprocessable();
        $this->put($share, $role('viewer'))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->member)->postJson($store, $payload)->assertForbidden();
        $this->putJson($share, $role('editor'))->assertForbidden();
        $this->actingAs($this->actor)->put($share, $role('editor'))->assertRedirect();
        $id = $this->actingAs($this->member)->postJson($store, $payload)->assertOk()->json('event.id');
        $url = route('schedule-events.update', $id);
        $this->putJson($url, ['title' => 'Cambio'] + $payload)->assertOk();
        $this->assertSame('Cambio', ScheduleEvent::findOrFail($id)->title);
        $this->actingAs($this->actor)->put($share, ['authorized_users' => []])->assertSessionHasNoErrors();
        $this->actingAs($this->member)->putJson($url, $payload)->assertForbidden();
        $this->deleteJson(route('schedule-events.destroy', $id))->assertForbidden();
    }

    public function test_revoked_company_links_cannot_be_granted_access(): void
    {
        $this->member->companies()->updateExistingPivot($this->company->id, ['deleted_at' => now()]);
        $this->putJson(route('schedules.authorized-users.update', $this->agenda), [
            'authorized_users' => [['user_id' => $this->member->id, 'role' => 'editor']],
        ])->assertUnprocessable()->assertJsonValidationErrors('authorized_users.0.user_id');
        $this->assertDatabaseCount('schedule_user', 0);
    }

    public function test_events_are_filtered_by_visibility_company_range_and_selection(): void
    {
        $own = $this->event($this->agenda);
        $private = $this->event($this->agenda('private', $this->member));
        $foreign = $this->event($this->agenda('other', null, $this->other));
        $this->event($this->agenda)->update(['starts_at' => now()->addMonth(), 'ends_at' => now()->addMonths(2)]);
        $range = ['start' => today()->toDateString(), 'end' => today()->addDays(3)->toDateString()];
        $this->getJson(route('schedule-events.index', $range))->assertExactJson([]);
        $range['schedule_ids'] = [$own->schedule_id, $private->schedule_id, $foreign->schedule_id];
        $this->getJson(route('schedule-events.index', $range))->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $own->id);
        $this->deleteJson(route('schedule-events.destroy', $foreign))->assertForbidden();
        $this->deleteJson(route('schedule-events.destroy', $private))->assertForbidden();
    }

    public function test_connection_and_disconnect_are_scoped_and_idempotent(): void
    {
        $other = $this->integration(null, $this->other);
        $member = $this->integration($this->member);
        $status = route('admin.integrations.google.status');
        $this->getJson($status)->assertOk()->assertJsonPath('connected', false);
        $this->postJson(route('admin.integrations.google.sync'))->assertForbidden();
        $own = $this->integration();
        $this->getJson($status)->assertExactJson(['connected' => true, 'email' => 'agenda@example.test', 'last_synced_at' => null]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson(route('admin.integrations.google.disconnect'))->assertOk();
        }
        $this->assertFalse($own->refresh()->is_enabled);
        $this->assertTrue($other->refresh()->is_enabled);
        $this->assertTrue($member->refresh()->is_enabled);
        Http::assertNothingSent();
    }

    public function test_sync_processes_only_owned_and_editor_calendars(): void
    {
        $integration = $this->integration();
        foreach (['viewer', 'editor'] as $role) {
            $this->agenda($role, $this->member)->authorizedUsers()->attach($this->actor->id, ['role' => $role]);
        }
        $this->agenda(null);
        $this->agenda('foreign', null, $this->other);
        Http::fake(fn () => Http::response(['items' => []]));
        $this->postJson(route('admin.integrations.google.sync'))->assertOk()->assertJsonPath('success', true);
        Http::assertSentCount(2);
        foreach (['own', 'editor'] as $calendar) {
            Http::assertSent(fn ($request) => str_contains($request->url(), "/$calendar/events"));
        }
        $this->assertNotNull($integration->refresh()->last_synced_at);
    }

    public function test_sync_imports_remote_changes_and_exports_local_changes(): void
    {
        $this->integration();
        $new = $this->event($this->agenda);
        $local = $this->event($this->agenda, 'local');
        $remote = $this->event($this->agenda, 'remote');
        $items = [$this->remote('import'), $this->remote('remote'),
            ['updated' => now()->subHour()->toRfc3339String()] + $this->remote('local')];
        Http::fake(fn ($request) => match ($request->method()) {
            'GET' => Http::response(['items' => $items]),
            'POST' => Http::response(['id' => 'created']),
            'PUT' => Http::response([]),
        });
        $this->postJson(route('admin.integrations.google.sync'))->assertOk();
        $this->assertDatabaseHas('schedule_events', [
            'google_event_id' => 'import', 'company_id' => $this->company->id, 'schedule_id' => $this->agenda->id,
        ]);
        $this->assertSame('Remoto', $remote->refresh()->title);
        $this->assertSame('Reunión', $local->refresh()->title);
        $this->assertSame('created', $new->refresh()->google_event_id);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/events/local'));
        Http::assertNotSent(fn ($r) => $r->method() === 'PUT' && !str_ends_with($r->url(), '/events/local'));
    }

    public function test_foreign_identifier_is_skipped_without_losing_valid_imports(): void
    {
        $integration = $this->integration();
        $integration->update(['last_synced_at' => today()->subDay()]);
        $foreign = $this->event($this->agenda('foreign', null, $this->other), 'duplicate');
        $local = $this->event($this->agenda(null), 'another');
        $removed = $this->event($this->agenda, 'removed');
        $removed->delete();
        Http::fake(fn () => Http::response(['items' => [
            $this->remote('duplicate'), $this->remote('another'), $this->remote('removed'), $this->remote('valid'),
        ]]));
        $this->postJson(route('admin.integrations.google.sync'))->assertStatus(409)->assertJsonPath('incomplete', true);
        $this->assertSame('Reunión', $foreign->refresh()->title);
        $this->assertSame('Reunión', $local->refresh()->title);
        $this->assertSoftDeleted($removed);
        $this->assertDatabaseHas('schedule_events', ['google_event_id' => 'valid']);
        $this->assertTrue($integration->refresh()->last_synced_at->equalTo(today()->subDay()));
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_failed_read_never_triggers_a_write_or_false_success(): void
    {
        $integration = $this->integration();
        $this->event($this->agenda);
        Http::fake(fn () => Http::response(['error' => 'synthetic-failure'], 503));
        $this->postJson(route('admin.integrations.google.sync'))->assertStatus(409)
            ->assertJsonPath('incomplete', true)->assertDontSee('synthetic-failure');
        Http::assertSentCount(1);
        $this->assertNull($integration->refresh()->last_synced_at);
    }

    public function test_delete_tolerates_missing_remote_event(): void
    {
        $this->integration();
        $event = $this->event($this->agenda, 'gone');
        Http::fake(fn () => Http::response([], 404));
        $this->deleteJson(route('schedule-events.destroy', $event))->assertOk();
        $this->assertSoftDeleted($event);
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/own/events/gone'));
    }

    private function beginConnection(): void
    {
        config(['services.google.client_id' => 'fake', 'services.google.client_secret' => 'fake']);
        $driver = \Mockery::mock();
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
        $driver->shouldReceive('scopes')->once()->andReturnSelf();
        $driver->shouldReceive('with')->once()->andReturnSelf();
        $driver->shouldReceive('redirect')->once()->andReturn(redirect('/simulated-consent'));
        $this->get(route('admin.integrations.google.connect'))->assertRedirect('/simulated-consent');
    }

    public function test_oauth_return_requires_the_original_active_company(): void
    {
        $this->beginConnection();
        $this->withSession(['currentCompany' => $this->other->id])
            ->get(route('admin.integrations.google.callback'))->assertForbidden();
        $this->assertDatabaseCount('google_calendar_integrations', 0);
        Http::assertNothingSent();
    }

    public function test_oauth_reconnection_does_not_mix_google_accounts(): void
    {
        $integration = $this->integration();
        $integration->update(['google_sub' => 'old', 'refresh_token' => 'synthetic-old']);
        $this->beginConnection();
        $driver = \Mockery::mock();
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
        $account = (new \Laravel\Socialite\Two\User())->map(['id' => 'new', 'email' => 'new@example.test']);
        $account->token = 'synthetic-new';
        $driver->shouldReceive('user')->once()->andReturn($account);
        $this->get(route('admin.integrations.google.callback'))->assertRedirect();
        $this->assertSame('new', $integration->refresh()->google_sub);
        $this->assertNull($integration->refresh_token);
        $this->assertDatabaseCount('google_calendar_integrations', 1);
        Http::assertNothingSent();
    }

    public function test_unlinked_calendar_is_not_contacted_on_deletion(): void
    {
        $this->integration();
        $event = $this->event($this->agenda, 'gone');
        $this->agenda->update(['google_calendar_id' => null]);
        $this->deleteJson(route('schedule-events.destroy', $event))->assertOk();
        $this->assertSoftDeleted($event);
        Http::assertNothingSent();
    }

    public function test_expired_google_authorization_recovers_after_outage_and_reuses_renewal(): void
    {
        $current = $this->integration();
        $other = $this->integration($this->member);
        $current->forceFill(['token_expires_at' => now()->subMinute(), 'refresh_token' => 'synthetic'])->save();
        $client = new \App\Services\GoogleCalendarService($current);
        Http::preventStrayRequests();
        Http::fakeSequence('https://oauth2.googleapis.com/token')
            ->push([], 503)
            ->push(['access_token' => 'renewed', 'expires_in' => 3600]);

        try {
            $client->getValidAccessToken();
            $this->fail('Se esperaba un fallo temporal de renovación');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('503', $error->getMessage());
        }
        $this->assertTrue($current->refresh()->token_expires_at->isPast());
        $this->assertSame('synthetic', $current->access_token);
        $this->assertSame('renewed', $client->getValidAccessToken());
        $this->assertTrue($current->refresh()->token_expires_at->isFuture());
        $this->assertSame('renewed', $client->getValidAccessToken());
        $this->assertSame('synthetic', $other->refresh()->access_token);
        Http::assertSentCount(2);
    }

}

