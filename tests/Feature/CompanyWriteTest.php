<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BusinessArea;
use App\Models\Company;
use App\Models\CompanyNote;
use App\Models\Module;
use App\Models\User;
use App\Models\Workplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyWriteTest extends TestCase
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
        Queue::fake();
        Storage::fake('public');
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'created_by' => $this->actor->id, 'status' => 1,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        $modules = ['companies', 'accounting'];
        foreach ($modules as $slug) {
            Module::firstOrCreate(['slug' => $slug], [
                'name' => $slug, 'label' => $slug, 'color' => '#3788d8', 'icon' => 'box',
                'level' => '2', 'translations' => ['es' => $slug], 'status' => 1,
            ]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => $modules, 'locale' => 'en',
        ]);
    }

    public static function resources(): array
    {
        return [
            'area' => ['business-areas', BusinessArea::class],
            'workplace' => ['workplaces', Workplace::class],
            'bank' => ['bank-accounts', BankAccount::class],
        ];
    }

    private function permissions(string $prefix, bool $grant): void
    {
        $actions = ['create', 'edit', 'update', 'destroy'];
        if ($prefix === 'business-areas') {
            $actions[] = 'status';
        }
        foreach ($actions as $action) {
            $permission = Permission::findOrCreate("$prefix.$action", 'web');
            if ($grant) {
                $this->actor->givePermissionTo($permission);
            }
        }
    }

    private function payload(string $model): array
    {
        if ($model === BankAccount::class) {
            $bank = Bank::create(['name' => 'Banco prueba', 'slug' => 'banco-prueba', 'status' => 1]);

            return ['bank_id' => $bank->id, 'country_code' => 'ES', 'entity' => '0000',
                'office' => '0000', 'dc' => '00', 'digits' => '0000000001', 'status' => 1];
        }

        return ['name' => 'Inicial', 'status' => 1];
    }

    #[DataProvider('resources')]
    public function test_authorized_lifecycle(string $prefix, string $model): void
    {
        $this->permissions($prefix, true);
        $data = $this->payload($model);
        $response = $this->post(route("$prefix.store"), $data + ['company_id' => $this->other->id]);
        $response->assertSessionHasNoErrors()->assertRedirect();
        $row = $model::where('company_id', $this->active->id)->sole();
        $edit = route("$prefix.edit", $row);
        $response->assertRedirect($edit);
        $this->assertSame(0, $model::where('company_id', $this->other->id)->count());
        $this->get($edit)->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/'.class_basename($model).'/Edit'));

        $url = route("$prefix.update", $row);
        $before = $row->getAttributes();
        $this->putJson($url, [])->assertUnprocessable()
            ->assertJsonValidationErrors($model === BankAccount::class ? 'bank_id' : 'name');
        $this->assertSame($before, $row->refresh()->getAttributes());

        $field = $model === BankAccount::class ? 'digits' : 'name';
        $data[$field] = $field === 'digits' ? '0000000002' : 'Modificado';
        $this->put($url, $data + ['company_id' => $this->other->id])
            ->assertSessionHasNoErrors()->assertRedirect($edit);
        $this->assertSame($data[$field], $row->refresh()->getAttribute($field));
        $this->assertEquals($this->active->id, $row->company_id);
        $this->assertTrue((bool) $row->status);
        $this->postJson(route("$prefix.status"), ['id' => $row->id])->assertOk();
        $this->assertFalse((bool) $row->refresh()->status);

        if ($model === Workplace::class) {
            Storage::disk('public')->put('workplaces/test.png', 'synthetic');
            $row->logo = 'test.png';
            $row->save();
            $this->delete(route('workplaces.logo.delete', $row))->assertRedirect($edit);
            Storage::disk('public')->assertMissing('workplaces/test.png');
            $this->assertNull($row->refresh()->logo);
        }
        $this->delete(route("$prefix.destroy", $row))->assertRedirect(route("$prefix.index"));
        $this->assertSoftDeleted($row);
    }

    #[DataProvider('resources')]
    public function test_without_permission_and_outside_active_company(string $prefix, string $model): void
    {
        $this->permissions($prefix, false);
        $data = $this->payload($model);
        $this->postJson(route("$prefix.store"), $data)->assertForbidden();
        $this->assertSame(0, $model::count());
        foreach ([$this->active, $this->other] as $company) {
            $foreign = $company->is($this->other);
            if ($foreign) {
                $this->actor->assignRole('Super Admin');
            }
            if ($model === BankAccount::class) {
                $row = BankAccount::saveAccount($data, $company->id);
                $data['digits'] = '0000000002';
            } else {
                $row = new $model();
                $row->company_id = $company->id;
                $row->name = 'Original';
                $row->slug = 'original-'.$company->id;
                $row->status = true;
                if ($model === Workplace::class) {
                    $row->logo = 'test.png';
                    Storage::disk('public')->put('workplaces/test.png', 'synthetic');
                }
                $row->save();
            }
            $before = $row->refresh()->getAttributes();
            $this->getJson(route("$prefix.edit", $row))->assertForbidden();
            $this->putJson(route("$prefix.update", $row), $data)->assertForbidden();
            $this->postJson(route("$prefix.status"), ['id' => $row->id])->assertStatus($foreign ? 404 : 403);
            if ($model === Workplace::class) {
                $this->deleteJson(route('workplaces.logo.delete', $row))->assertForbidden();
            }
            $this->deleteJson(route("$prefix.destroy", $row))->assertForbidden();
            $this->assertSame($before, $row->refresh()->getAttributes());
            if ($model === Workplace::class) {
                Storage::disk('public')->assertExists('workplaces/test.png');
            }
        }
    }

    private function noteData(): array
    {
        return ['subject_company_id' => $this->other->id, 'title' => 'Seguimiento',
            'body' => 'Texto de prueba', 'relevance' => 2, 'remind_at' => now()->addDays(2)->toDateString()];
    }

    public function test_company_notes_filter_and_paginate_only_visible_rows_of_the_selected_subject(): void
    {
        $url = route('company-notes.show', $this->other);
        $this->getJson($url)->assertForbidden();
        $this->actor->givePermissionTo(Permission::findOrCreate('companies.show', 'web'));

        $create = function (int $day, array $fields = []): CompanyNote {
            return CompanyNote::forceCreate($fields + [
                'company_id' => $this->active->id,
                'owner_id' => $this->actor->id,
                'created_at' => sprintf('2026-03-%02d 10:00:00', $day),
            ] + $this->noteData());
        };
        $pinned = $create(1, ['is_pinned' => true, 'title' => 'Clave inicial']);
        $older = $create(2, ['body' => 'Detalle clave']);
        $newer = $create(3, ['tags' => ['clave']]);
        $create(4, ['is_archived' => true]);
        $create(5, ['subject_company_id' => $this->active->id]);
        $create(6, ['company_id' => $this->other->id]);
        $create(7)->delete();
        $other = $create(8);

        $this->getJson($url)->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.id', $pinned->id)->assertJsonPath('data.1.id', $other->id);
        $query = $url.'?per_page=2&q=%20clave%20';
        $this->getJson($query)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.last_page', 2)->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $pinned->id)->assertJsonPath('data.1.id', $newer->id);
        $this->getJson($query.'&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)->assertJsonPath('data.0.id', $older->id);
        $this->getJson($url.'?q=ausente')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_editor_can_manage_a_note_about_another_company(): void
    {
        $this->actor->givePermissionTo(Permission::findOrCreate('companies.edit', 'web'));
        $this->post(route('company-notes.store'), $this->noteData() + ['company_id' => $this->other->id])
            ->assertSessionHasNoErrors()->assertRedirect(route('companies.edit', [$this->other->id, 'notes']));
        $note = CompanyNote::where('company_id', $this->active->id)->sole();
        $this->assertEquals($this->actor->id, $note->owner_id);
        $this->assertEquals($this->other->id, $note->subject_company_id);
        $list = route('company-notes.show', $this->other);
        $reminders = route('company-notes.owner-reminders');
        $this->getJson($list)->assertOk()->assertJsonPath('data.0.id', $note->id);
        $this->putJson(route('company-notes.update', $note), ['title' => 'Cambio', 'body' => 'Otro'])
            ->assertOk();
        $this->assertSame('Cambio', $note->refresh()->title);
        $this->assertSame('Otro', $note->body);
        $this->putJson(route('company-notes.update-relevance', $note), ['relevance' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors('relevance');
        $this->assertEquals(2, $note->refresh()->relevance);
        $this->putJson(route('company-notes.update-relevance', $note), ['relevance' => 4])->assertOk();
        $this->assertEquals(4, $note->refresh()->relevance);
        $date = now()->addDays(5)->toDateString();
        $this->putJson(route('company-notes.update-reminder', $note), ['remind_at' => $date])->assertOk();
        $this->assertSame($date, $note->refresh()->remind_at->toDateString());
        $this->getJson($reminders)->assertOk()->assertJsonPath('data.0.id', $note->id);
        $pin = route('company-notes.toggle-pin', $note);
        $this->putJson($pin)->assertOk();
        $this->assertTrue($note->refresh()->is_pinned);
        $archive = route('company-notes.toggle-archive', $note);
        $this->putJson($archive, ['archive' => true])->assertOk();
        $this->assertTrue($note->refresh()->is_archived);
        $this->assertFalse($note->is_pinned);
        $this->putJson($pin)->assertUnprocessable();
        $this->assertFalse($note->refresh()->is_pinned);
        $this->getJson($list)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($reminders)->assertOk()->assertJsonCount(0, 'data');
        $this->putJson($archive, ['archive' => false])->assertOk();
        $this->assertFalse($note->refresh()->is_archived);
        $this->deleteJson(route('company-notes.destroy', $note))->assertOk()->assertJsonPath('success', true);
        $this->assertSoftDeleted($note);
    }

    public function test_read_only_and_foreign_notes_cannot_be_modified(): void
    {
        $this->actor->givePermissionTo(Permission::findOrCreate('companies.show', 'web'));
        Permission::findOrCreate('companies.edit', 'web');
        $this->postJson(route('company-notes.store'), $this->noteData())->assertRedirect(route('error.403'));
        $this->assertSame(0, CompanyNote::count());
        foreach ([$this->active, $this->other] as $company) {
            $note = CompanyNote::create($this->noteData() + [
                'company_id' => $company->id, 'owner_id' => $this->actor->id,
            ]);
            $before = $note->refresh()->getAttributes();
            if ($company->is($this->other)) {
                $this->actor->assignRole('Super Admin');
            }
            $localId ??= $note->id;
            $this->getJson(route('company-notes.show', $this->other))->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $localId);
            foreach ([
                'update' => ['title' => 'Cambio', 'body' => 'Cambio'],
                'update-relevance' => ['relevance' => 5],
                'update-reminder' => ['remind_at' => null],
                'toggle-pin' => [],
                'toggle-archive' => ['archive' => true],
            ] as $action => $data) {
                $this->putJson(route('company-notes.'.$action, $note), $data)->assertForbidden();
            }
            $this->deleteJson(route('company-notes.destroy', $note))->assertForbidden();
            $this->assertSame($before, $note->refresh()->getAttributes());
        }
    }
}
