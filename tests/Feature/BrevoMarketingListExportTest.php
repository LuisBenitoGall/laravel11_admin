<?php

namespace Tests\Feature;

use App\Jobs\SyncMarketingListToBrevo;
use App\Models\Company;
use App\Models\MarketingList;
use App\Models\MarketingListUser;
use App\Models\User;
use App\Services\Brevo\BrevoMarketingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Verifica que la exportación a Brevo:
 *  - Crea una lista nueva cuando no existe (brevo_list_id = null).
 *  - Actualiza (PUT) la lista cuando ya existe (brevo_list_id != null).
 *  - Re-crea la lista si fue eliminada en Brevo (404 en el PUT).
 *  - Sincroniza miembros correctamente (altas y bajas).
 */
class BrevoMarketingListExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['id' => 1, 'isAdmin' => true]);
        $this->company = Company::factory()->create([
            'id'         => 1,
            'status'     => 1,
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        $this->user->companies()->attach($this->company->id, ['position' => 'test']);

        // API key falsa para evitar el guard de BrevoMarketingService
        config(['brevo.api_key' => 'test-api-key-fake']);
    }

    // -------------------------------------------------------------------------
    // ensureRemoteList: crear lista nueva
    // -------------------------------------------------------------------------

    #[\PHPUnit\Framework\Attributes\Test]
    public function creates_folder_and_list_in_brevo_when_none_exist(): void
    {
        $list = MarketingList::factory()->create(['company_id' => 1]);
        $this->assertNull($list->brevo_list_id);

        Http::fake([
            '*/contacts/folders'      => Http::response(['id' => 55], 201),
            '*/contacts/lists'        => Http::response(['id' => 99], 201),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals(55, $list->brevo_folder_id);
        $this->assertEquals(99, $list->brevo_list_id);
        $this->assertEquals('ok', $list->brevo_sync_status);
        $this->assertNull($list->brevo_sync_error);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function skips_folder_creation_when_folder_already_exists(): void
    {
        $list = MarketingList::factory()->create([
            'company_id'      => 1,
            'brevo_folder_id' => 55,
            'brevo_list_id'   => null,
        ]);

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            '*/contacts/lists' => Http::response(['id' => 99], 201),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals(99, $list->brevo_list_id);
        Http::assertSentCount(2); // GET carpeta existente + POST lista
    }

    // -------------------------------------------------------------------------
    // ensureRemoteList: actualizar lista existente
    // -------------------------------------------------------------------------

    #[\PHPUnit\Framework\Attributes\Test]
    public function updates_list_name_in_brevo_when_already_synced(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
            'name'       => 'Lista Actualizada',
        ]);

        $remoteName = "Lista Actualizada [ERP#1-{$list->id}]";

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            '*/contacts/lists/99' => Http::sequence()
                ->push(['name' => 'Nombre antiguo'], 200)
                ->push([], 200),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals('ok', $list->brevo_sync_status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/contacts/lists/99')
                && $request->method() === 'PUT';
        });
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function recreates_list_when_brevo_returns_404_on_update(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
        ]);

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            // PUT 404: lista ya no existe en Brevo
            '*/contacts/lists/99'  => Http::response(['message' => 'List not found'], 404),
            // Recrea la lista
            '*/contacts/lists'     => Http::response(['id' => 200], 201),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals(200, $list->brevo_list_id);
        $this->assertEquals('ok', $list->brevo_sync_status);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function marks_error_status_when_update_fails_with_unexpected_code(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
        ]);

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            '*/contacts/lists/99' => Http::sequence()
                ->push(['name' => 'Nombre antiguo'], 200)
                ->push(['message' => 'Internal error'], 500),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals('error', $list->brevo_sync_status);
        $this->assertNotNull($list->brevo_sync_error);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function skips_put_when_remote_list_name_already_matches(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
            'name'       => 'Mi Lista',
        ]);

        $remoteName = "Mi Lista [ERP#1-{$list->id}]";

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            '*/contacts/lists/99' => Http::response(['name' => $remoteName], 200),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals('ok', $list->brevo_sync_status);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/contacts/lists/99')
                && $request->method() === 'PUT';
        });
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function tolerates_rename_no_op_error_from_brevo(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
        ]);

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            '*/contacts/lists/99' => Http::sequence()
                ->push(['name' => 'Otro nombre'], 200)
                ->push(['message' => 'Pass new list name to rename'], 400),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals('ok', $list->brevo_sync_status);
        $this->assertNull($list->brevo_sync_error);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function links_to_existing_list_when_creation_rejected_as_duplicate(): void
    {
        $list = MarketingList::factory()->create([
            'company_id'      => 1,
            'name'            => 'Mi Lista',
            'brevo_folder_id' => 55,
            'brevo_list_id'   => null,
        ]);

        $remoteName = "Mi Lista [ERP#1-{$list->id}]";

        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55, 'name' => 'ERP folder'], 200),
            // POST /contacts/lists rechazado (nombre duplicado)
            '*/contacts/lists' => Http::response(['message' => 'List already exists'], 400),
            // Búsqueda de la lista existente por nombre (GET con query params)
            '*/contacts/folders/55/lists*' => Http::response([
                'lists' => [['id' => 77, 'name' => $remoteName]],
            ], 200),
            '*/contacts/lists/77' => Http::sequence()
                ->push(['name' => $remoteName], 200),
        ]);

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals(77, $list->brevo_list_id);
        $this->assertEquals('ok', $list->brevo_sync_status);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function recreates_folder_when_brevo_returns_404_on_folder_validation(): void
    {
        $list = MarketingList::factory()->create([
            'company_id'      => 1,
            'brevo_folder_id' => 33,
            'brevo_list_id'   => null,
        ]);

        Http::fake(function ($request) {
            $url = $request->url();
            $path = parse_url($url, PHP_URL_PATH) ?? '';

            if ($request->method() === 'GET' && str_contains($path, '/contacts/folders/33')) {
                return Http::response(['code' => 'document_not_found', 'message' => 'Folder ID does not exist'], 404);
            }

            if ($request->method() === 'POST' && preg_match('#/contacts/folders$#', $path)) {
                return Http::response(['id' => 88], 201);
            }

            if ($request->method() === 'POST' && str_contains($path, '/contacts/lists')) {
                return Http::response(['id' => 99], 201);
            }

            return Http::response([], 404);
        });

        $service = new BrevoMarketingService();
        $service->ensureRemoteList($list);

        $list->refresh();

        $this->assertEquals(88, $list->brevo_folder_id);
        $this->assertEquals(99, $list->brevo_list_id);
        $this->assertEquals('ok', $list->brevo_sync_status);
    }

    // -------------------------------------------------------------------------
    // syncListMembers: altas y bajas
    // -------------------------------------------------------------------------

    private function listWithActiveMember(): MarketingList
    {
        $list = MarketingList::factory()->syncedWithBrevo()->create(['company_id' => $this->company->id]);
        $this->user->forceFill(['status' => 1, 'accept_emails' => true, 'email' => 'member@example.test'])->save();
        MarketingListUser::create([
            'marketing_list_id' => $list->id, 'user_id' => $this->user->id, 'status' => 1,
            'created_by' => $this->user->id, 'updated_by' => $this->user->id,
        ]);

        return $list;
    }

    public static function readFailures(): array
    {
        return [['http'], ['connection'], ['invalid'], ['missing'], ['malformed'], ['second-page']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('readFailures')]
    public function test_failed_read_stops_all_member_writes(string $failure): void
    {
        $list = $this->listWithActiveMember();
        $previous = $list->refresh()->brevo_synced_at;
        $methods = [];
        Http::fake(function ($request) use ($failure, &$methods) {
            $methods[] = $request->method();
            if ($request->method() !== 'GET') {
                return Http::response([], 200);
            }
            if ($failure === 'second-page' && count($methods) === 1) {
                return Http::response(['contacts' => array_fill(0, 500, ['email' => 'old@example.test'])]);
            }

            return match ($failure) {
                'connection' => throw new \Illuminate\Http\Client\ConnectionException('offline'),
                'invalid' => Http::response('{'),
                'missing' => Http::response(['count' => 1]),
                'malformed' => Http::response(['contacts' => [false]]),
                default => Http::response(['message' => 'unavailable'], 503),
            };
        });

        (new BrevoMarketingService())->syncListMembers($list);

        $this->assertSame($failure === 'second-page' ? ['GET', 'GET'] : ['GET'], $methods);
        $this->assertSame('error', $list->refresh()->brevo_sync_status);
        $this->assertSame('fetch', json_decode($list->brevo_sync_error, true)[0]['stage']);
        $this->assertTrue($previous->equalTo($list->brevo_synced_at));
        $this->assertDatabaseHas('marketing_list_users', [
            'marketing_list_id' => $list->id, 'user_id' => $this->user->id, 'status' => 1,
        ]);
    }

    public function test_withdrawal_prevents_readding_an_absent_member(): void
    {
        $list = $this->listWithActiveMember();
        $this->user->forceFill(['accept_emails' => false])->save();
        $this->assertFalse($this->user->canReceiveMarketingEmails());
        Http::fake([
            '*/contacts/lists/99/contacts*' => Http::response(['items' => []]),
            '*/contacts' => Http::response(['id' => 1], 201),
        ]);

        (new BrevoMarketingService())->syncListMembers($list);

        $this->assertSame('ok', $list->refresh()->brevo_sync_status);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'GET');
        $this->assertDatabaseHas('marketing_list_users', [
            'marketing_list_id' => $list->id, 'user_id' => $this->user->id, 'status' => 1,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function syncs_members_to_brevo_list(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
        ]);

        $member = User::factory()->create(['email' => 'test@example.com', 'status' => 1, 'accept_emails' => true]);
        MarketingListUser::create([
            'marketing_list_id' => $list->id,
            'user_id'           => $member->id,
            'status'            => 1,
            'created_by'        => 1,
            'updated_by'        => 1,
        ]);

        Http::fake([
            // Lista actual en Brevo: vacía
            '*/contacts/lists/99/contacts*' => Http::response(['contacts' => []], 200),
            // Upsert del miembro
            '*/contacts' => Http::response(['id' => 1], 201),
        ]);

        $service = new BrevoMarketingService();
        $service->syncListMembers($list);

        $list->refresh();

        $this->assertEquals('ok', $list->brevo_sync_status);
        $this->assertNotNull($list->brevo_synced_at);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/contacts')
                && $request->method() === 'POST'
                && str_contains($request->body(), 'test@example.com');
        });
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function removes_contacts_from_brevo_that_are_not_in_crm(): void
    {
        $list = MarketingList::factory()->syncedWithBrevo(99, 55)->create([
            'company_id' => 1,
        ]);

        Http::fake([
            // Remove (más específico, debe ir antes del wildcard)
            '*/contacts/lists/99/contacts/remove' => Http::response([], 200),
            // Brevo tiene un contacto que ya no está en CRM (GET con query params)
            '*/contacts/lists/99/contacts*' => Http::response([
                'contacts' => [['email' => 'old@example.com']],
            ], 200),
        ]);

        $service = new BrevoMarketingService();
        $service->syncListMembers($list);

        $list->refresh();

        $this->assertEquals('ok', $list->brevo_sync_status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/contacts/remove')
                && str_contains($request->body(), 'old@example.com');
        });
    }

    // -------------------------------------------------------------------------
    // Controlador: dispatch del job
    // -------------------------------------------------------------------------

    #[\PHPUnit\Framework\Attributes\Test]
    public function export_route_dispatches_sync_job(): void
    {
        Queue::fake();

        $list = MarketingList::factory()->create(['company_id' => 1]);

        $this->actingAs($this->user)
            ->withSession(['currentCompany' => 1])
            ->post(route('marketing-lists.export-brevo', $list->id))
            ->assertRedirect()
            ->assertSessionHas('msg', __('lista_export_brevo_en_proceso'));

        Queue::assertPushed(SyncMarketingListToBrevo::class, function ($job) use ($list) {
            return $job->listId === $list->id;
        });

        $list->refresh();
        $this->assertEquals('pending', $list->brevo_sync_status);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function export_route_returns_403_for_wrong_company(): void
    {
        Queue::fake();
        $otherCompany = Company::factory()->create(['created_by' => 1, 'updated_by' => 1]);
        $list = MarketingList::factory()->create(['company_id' => $otherCompany->id]);

        $this->actingAs($this->user)
            ->withSession(['currentCompany' => 1])
            ->post(route('marketing-lists.export-brevo', $list->id))
            ->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_withdrawal_only_removes_the_contact_from_the_remote_list(): void
    {
        $list = $this->listWithActiveMember();
        Http::fake(function ($request) {
            if ($request->method() === 'GET') {
                $this->user->forceFill(['accept_emails' => false])->save();

                return Http::response(['contacts' => [['email' => 'MEMBER@example.test']]]);
            }

            return Http::response([], 204);
        });

        (new BrevoMarketingService())->syncListMembers($list);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/contacts/lists/99/contacts/remove')
            && $request['emails'] === ['member@example.test']);
        $this->assertSame('ok', $list->refresh()->brevo_sync_status);
        $this->assertDatabaseHas('marketing_list_users', [
            'marketing_list_id' => $list->id, 'user_id' => $this->user->id, 'status' => 1,
        ]);
        $this->assertFalse($this->user->refresh()->canReceiveMarketingEmails());
    }

    public function test_missing_remote_id_stops_the_job_before_member_sync(): void
    {
        $list = $this->listWithActiveMember();
        $list->forceFill(['brevo_list_id' => null, 'brevo_sync_status' => 'pending'])->save();
        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55]),
            '*/contacts/lists' => Http::response([], 201),
            '*' => Http::response([], 400),
        ]);

        (new SyncMarketingListToBrevo($list->id))->handle(app(BrevoMarketingService::class));
        Http::assertSentCount(2);
        $this->assertSame('error', $list->refresh()->brevo_sync_status);
        $this->assertNull($list->brevo_list_id);
    }

    public function test_unreadable_remote_list_never_triggers_a_rename_or_member_changes(): void
    {
        $list = $this->listWithActiveMember();
        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55]),
            '*/contacts/lists/99' => Http::response([], 503),
            '*' => Http::response([], 400),
        ]);

        (new SyncMarketingListToBrevo($list->id))->handle(app(BrevoMarketingService::class));
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
        $this->assertSame('error', $list->refresh()->brevo_sync_status);
    }

    public function test_failed_preparation_cannot_be_overwritten_by_member_sync(): void
    {
        $list = $this->listWithActiveMember();
        $previous = $list->brevo_synced_at;
        $list->forceFill(['brevo_sync_status' => 'pending'])->save();
        Http::fake([
            '*/contacts/folders/55' => Http::response(['id' => 55]),
            '*/contacts/lists/99' => Http::sequence()->push(['name' => 'Old'])->push(['message' => 'offline'], 503),
            '*' => Http::response(['contacts' => []]),
        ]);

        (new SyncMarketingListToBrevo($list->id))->handle(app(BrevoMarketingService::class));

        $this->assertSame('error', $list->refresh()->brevo_sync_status);
        $this->assertNotEmpty($list->brevo_sync_error);
        $this->assertTrue($previous->equalTo($list->brevo_synced_at));
        Http::assertSentCount(3);
    }

    public function test_manual_export_has_one_reserved_delivery_and_can_be_repeated_after_error(): void
    {
        $list = $this->listWithActiveMember();
        $url = route('marketing-lists.export-brevo', $list);
        $this->actingAs($this->user)->withSession(['currentCompany' => 1]);
        $states = [];
        Http::fake(function ($request) use ($list, &$states) {
            $states[] = $list->fresh()->brevo_sync_status;
            return match (count($states)) {
                1 => Http::response([], 503),
                2 => Http::response(['id' => 55]),
                3 => Http::response(['name' => "{$list->name} [ERP#1-{$list->id}]"]),
                4 => Http::response(['contacts' => []]),
                5 => Http::response([], 201),
                default => Http::response([], 400),
            };
        });
        $queue = Queue::connection('brevo');
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame(1, $queue->size('brevo'));
        $delivery = $queue->pop('brevo');
        $this->assertSame(1, $delivery->maxTries());
        $this->assertGreaterThan(3600, config('queue.connections.brevo.retry_after'));
        $this->travel(3601)->seconds();
        $this->assertNull($queue->pop('brevo'));
        $this->travelBack();
        $delivery->fire();
        $this->assertSame('error', $list->refresh()->brevo_sync_status);
        $this->assertSame(0, $queue->size('brevo'));
        Http::assertSentCount(1);

        $this->post($url)->assertRedirect();
        $this->assertSame('pending', $list->refresh()->brevo_sync_status);
        $this->assertSame(1, $queue->size('brevo'));
        $queue->pop('brevo')->fire();
        $this->assertSame(array_fill(0, 5, 'pending'), $states);
        $this->assertSame('ok', $list->refresh()->brevo_sync_status);
        $this->assertNull($list->brevo_sync_error);
        $this->assertSame(0, $queue->size('brevo'));
    }

    public function test_dispatch_failure_does_not_leave_an_orphaned_pending_status(): void
    {
        $list = $this->listWithActiveMember();
        $before = $list->brevo_sync_status;
        \Illuminate\Support\Facades\Bus::shouldReceive('dispatch')->once()->andThrow(new \RuntimeException('offline'));
        $this->actingAs($this->user)->withSession(['currentCompany' => 1])
            ->post(route('marketing-lists.export-brevo', $list))
            ->assertRedirect()->assertSessionHas('alert');
        $this->assertSame($before, $list->refresh()->brevo_sync_status);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_job_reconciles_members_after_partial_failure_and_replay(): void
    {
        $list = $this->listWithActiveMember();
        $remote = ['obsolete@example.test' => true];
        $updates = $removals = 0;
        $calls = [];
        Http::preventStrayRequests();
        Http::fake(function ($request) use ($list, &$remote, &$updates, &$removals, &$calls) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $calls[] = $request->method();
            if ($request->method() === 'GET' && str_ends_with($path, "/folders/{$list->brevo_folder_id}")) {
                return Http::response(['id' => $list->brevo_folder_id]);
            }
            if ($request->method() === 'GET' && str_ends_with($path, "/lists/{$list->brevo_list_id}")) {
                return Http::response(['name' => "{$list->name} [ERP#{$list->company_id}-{$list->id}]"]);
            }
            if ($request->method() === 'GET' && str_ends_with($path, "/lists/{$list->brevo_list_id}/contacts")) {
                return Http::response(['contacts' => array_map(fn ($email) => ['email' => $email], array_keys($remote))]);
            }
            if ($request->method() === 'POST' && str_ends_with($path, '/contacts')
                && $request['updateEnabled'] === true && $request['listIds'] == [$list->brevo_list_id]
                && $request['email'] === $this->user->email) {
                $updates++;
                $remote[$request['email']] = true;
                return Http::response([], 201);
            }
            if ($request->method() === 'POST' && str_ends_with($path, "/lists/{$list->brevo_list_id}/contacts/remove")
                && $request['emails'] === ['obsolete@example.test']) {
                if (++$removals === 1) {
                    return Http::response(['message' => 'offline'], 503);
                }
                unset($remote['obsolete@example.test']);
                return Http::response([], 204);
            }
            $calls[] = 'unexpected';
            return Http::response([], 400);
        });

        $job = new SyncMarketingListToBrevo($list->id, $this->user->id);
        $service = app(BrevoMarketingService::class);
        $job->handle($service);
        $this->assertSame('partial', $list->refresh()->brevo_sync_status);
        $this->assertCount(2, $remote);
        $this->assertNotEmpty($list->brevo_sync_error);
        foreach ([2, 3] as $attempt) {
            $job->handle($service);
            $this->assertSame('ok', $list->refresh()->brevo_sync_status);
            $this->assertNull($list->brevo_sync_error);
            $this->assertSame([$this->user->email], array_keys($remote));
            $this->assertSame([$attempt, 2], [$updates, $removals]);
        }
        $this->assertSame(['GET' => 9, 'POST' => 5], array_count_values($calls));
        $this->assertSame(1, MarketingListUser::where('marketing_list_id', $list->id)->count());
    }

    public function test_terminal_failure_only_marks_pending_sync_and_preserves_a_later_success(): void
    {
        Http::fake();
        $list = $this->listWithActiveMember();
        $job = new SyncMarketingListToBrevo($list->id);
        $list->forceFill(['brevo_sync_status' => 'pending'])->save();
        $job->failed(new \RuntimeException('timeout'));
        $this->assertSame('error', $list->refresh()->brevo_sync_status);
        $this->assertSame('timeout', $list->brevo_sync_error);
        $list->forceFill(['brevo_sync_status' => 'ok', 'brevo_sync_error' => null])->save();
        $job->failed(new \RuntimeException('late'));
        $this->assertSame('ok', $list->refresh()->brevo_sync_status);
        $this->assertNull($list->brevo_sync_error);
        Http::assertNothingSent();
    }

}
