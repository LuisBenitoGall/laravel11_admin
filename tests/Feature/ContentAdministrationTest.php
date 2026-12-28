<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Content;
use Illuminate\Support\Facades\File;
use App\Models\CompanyModule;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContentAdministrationTest extends TestCase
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
        Storage::fake('catalog');
        Storage::disk('catalog')->makeDirectory('json');
        $this->app->useStoragePath(Storage::disk('catalog')->path(''));
        $this->actor = User::factory()->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'status' => 1, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
        $this->actor->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        $module = Module::firstOrCreate(['slug' => 'settings'], [
            'name' => 'settings', 'label' => 'settings', 'color' => '#3788d8', 'icon' => 'box',
            'level' => '2', 'translations' => ['es' => 'Cuenta'], 'status' => 1,
        ]);
        foreach ([$this->active, $this->other] as $company) {
            CompanyModule::create(['company_id' => $company->id, 'module_id' => $module->id]);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companies' => [$this->active, $this->other], 'companyModules' => ['settings'], 'locale' => 'es',
        ]);
    }

    private function grant(string ...$names): void
    {
        foreach ($names as $name) {
            $this->actor->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function item(string $code = 'guia', array $attributes = []): Content
    {
        return Content::create($attributes + [
            'name' => ucfirst($code), 'code' => $code, 'slug' => $code, 'type' => 1,
            'status' => true, 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id,
        ]);
    }

    private function path(): string
    {
        return storage_path('json/contents.json');
    }

    public function test_permissions_and_settings_are_required_for_panel_changes(): void
    {
        $item = $this->item();
        foreach (['index', 'filtered-data', 'create'] as $action) {
            $this->getJson(route('contents.'.$action))->assertForbidden();
        }
        $this->postJson(route('contents.store'), ['name' => 'Otro', 'type' => 2])->assertForbidden();
        $this->getJson(route('contents.edit', $item))->assertForbidden();
        $this->putJson(route('contents.update', $item), ['name' => 'Otro'])->assertForbidden();
        $this->deleteJson(route('contents.destroy', $item))->assertForbidden();
        $this->postJson(route('contents.status'), ['id' => $item->id])->assertForbidden();
        $this->grant('contents.index', 'contents.create');
        $this->withSession(['companyModules' => []]);
        foreach (['index', 'filtered-data'] as $action) {
            $this->get(route('contents.'.$action))->assertRedirect(route('dashboard.index'));
        }
        $this->post(route('contents.store'), ['name' => 'Otro', 'type' => 2])->assertRedirect(route('dashboard.index'));
        $this->assertDatabaseCount('contents', 1);
        $this->assertSame('Guia', $item->refresh()->name);
        $this->assertTrue($item->status);
        $this->assertFileDoesNotExist($this->path());
    }

    public function test_creation_and_filtered_export_use_the_current_global_catalog(): void
    {
        $this->grant('contents.index', 'contents.create', 'contents.edit');
        $this->get(route('contents.create'))->assertOk();
        $this->item('otra');
        $this->post(route('contents.store'), ['name' => 'Guía útil', 'status' => true, 'type' => 2])->assertRedirect();
        $item = Content::whereCode('guia-util')->firstOrFail();
        $this->assertSame('guia-util', $item->slug);
        $this->assertEquals($this->actor->id, $item->created_by);
        $filters = ['name' => 'útil', 'code' => 'guia', 'date_from' => today()->toDateString(), 'date_to' => today()->toDateString()];
        $this->get(route('contents.index', $filters))->assertOk()->assertInertia(fn ($page) => $page
            ->has('contents.data', 1)->where('contents.data.0.id', $item->id));
        $url = route('contents.filtered-data', $filters);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'contents')->assertJsonPath('contents.0.status', true);
        $this->postJson(route('contents.status'), ['id' => $item->id])->assertOk()->assertJsonPath('new_status', false);
        $this->getJson($url)->assertOk()->assertJsonPath('contents.0.status', false);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson($url)->assertOk()->assertJsonPath('contents.0.status', false);
        $this->assertSame(['otra'], array_column(json_decode(file_get_contents($this->path()), true), 'code'));
    }

    public function test_native_translations_dates_and_full_replacement(): void
    {
        $this->grant('contents.edit', 'contents.update');
        $item = $this->item();
        $url = route('contents.update', $item);
        $this->put($url, [
            'name' => 'Nueva guía', 'status' => 'true', 'title_es' => 'Título', 'title_en' => 'Title',
            'excerpt_es' => 'Resumen', 'tags_es' => '["azul"]', 'content_es' => '<p>Texto</p>',
            'published_at' => '2099-01-02T00:00:00.000Z', 'published_end' => '2099-01-03T00:00:00.000Z',
        ])->assertRedirect(route('contents.edit', $item));
        $this->assertSame('nueva-guia', $item->refresh()->code);
        $this->assertSame('2099-01-02', $item->published_at->toDateString());
        $this->assertSame('Title', $item->title['en']);
        $this->assertSame('2099-01-03', $item->published_end->toDateString());
        $this->assertEquals($this->actor->id, $item->updated_by);
        $this->assertSame('Título', json_decode(file_get_contents($this->path()), true)[0]['title']['es']);
        $this->get(route('contents.edit', $item))->assertOk()->assertInertia(fn ($page) => $page
            ->where('titles.es', 'Título')->where('contents.es', '<p>Texto</p>')
            ->where('tags.es', '["azul"]')->where('excerpts.es', 'Resumen'));
        $this->getJson('/api/admin/content/nueva-guia')->assertOk()->assertExactJson(['title' => 'Título', 'excerpt' => 'Resumen']);
        $this->put($url, ['name' => 'Nueva guía', 'title_ca' => 'Títol'])->assertRedirect();
        $this->assertFalse($item->refresh()->status);
        $this->assertNull($item->title['es']);
        $this->assertSame('Títol', $item->title['ca']);
        $this->assertNull($item->published_at);
        $this->getJson('/api/admin/content/nueva-guia')->assertNotFound();
    }

    public function test_legacy_fields_read_without_rewriting_until_edited(): void
    {
        $this->grant('contents.edit', 'contents.update');
        $legacy = serialize(['es' => 'Anterior']);
        $item = $this->item('guia', array_fill_keys(['title', 'tags', 'excerpt', 'content'], $legacy));
        $this->get(route('contents.edit', $item))->assertOk()->assertInertia(fn ($page) => $page
            ->where('titles.es', 'Anterior')->where('tags.es', 'Anterior')
            ->where('excerpts.es', 'Anterior')->where('contents.es', 'Anterior'));
        $this->assertSame($legacy, $item->refresh()->title);
        file_put_contents($this->path(), json_encode([$item]));
        $this->withSession(['locale' => 'ca', 'companyModules' => []])->getJson('/api/admin/content/guia')
            ->assertOk()->assertExactJson(['title' => 'Anterior', 'excerpt' => 'Anterior']);
        $this->withSession(['companyModules' => ['settings'], 'locale' => 'es']);
        $this->put(route('contents.update', $item), ['name' => 'Guia', 'status' => true, 'title_es' => 'Nuevo'])->assertRedirect();
        $this->assertSame('Nuevo', $item->refresh()->title['es']);
        $this->getJson('/api/admin/content/guia')->assertOk()->assertJsonPath('title', 'Nuevo');
    }

    public function test_help_distinguishes_absence_from_damage(): void
    {
        $url = '/api/admin/content/guia';
        $this->getJson($url)->assertNotFound();
        file_put_contents($this->path(), '{');
        $this->getJson($url)->assertServerError();
        foreach (['[]', '[{"code":"otro"}]', '[{"code":"guia","status":false}]'] as $json) {
            cache()->forget('contents_json');
            file_put_contents($this->path(), $json);
            $this->getJson($url)->assertNotFound();
        }
    }

    public function test_logical_deletion_and_normalized_names_remain_reserved(): void
    {
        $this->grant('contents.create', 'contents.edit', 'contents.update', 'contents.destroy');
        $item = $this->item();
        $other = $this->item('otra');
        $data = ['name' => 'Guía!', 'type' => 1];
        $this->post(route('contents.store'), $data)->assertSessionHasErrors('code');
        $this->delete(route('contents.destroy', $item))->assertRedirect(route('contents.index'));
        $this->assertSoftDeleted($item);
        $this->postJson(route('contents.status'), ['id' => $item->id])->assertNotFound();
        $this->post(route('contents.store'), $data)->assertSessionHasErrors('code');
        $this->put(route('contents.update', $other), $data)->assertSessionHasErrors('code');
        $this->assertSame('otra', $other->refresh()->slug);
        $this->item('reservado', ['slug' => 'independiente'])->delete();
        foreach (['reservado', 'independiente'] as $name) {
            $this->post(route('contents.store'), ['name' => $name, 'type' => 1])->assertSessionHasErrors('code');
        }
        $this->getJson('/api/admin/content/guia')->assertNotFound();
    }

    public function test_types_and_invalid_publication_dates(): void
    {
        $this->grant('contents.create', 'contents.update');
        foreach ([-1, 256, 'abc'] as $type) {
            $this->postJson(route('contents.store'), ['name' => 'Ficha', 'type' => $type])->assertJsonValidationErrors('type');
        }
        foreach ([0, 255] as $type) {
            $this->post(route('contents.store'), ['name' => 'Ficha '.$type, 'type' => $type])->assertRedirect();
            $this->assertDatabaseHas('contents', ['code' => 'ficha-'.$type, 'type' => $type]);
        }
        $item = $this->item();
        $url = route('contents.update', $item);
        $data = ['name' => 'Cambio', 'published_at' => '2025-02-01'];
        $this->putJson($url, $data)->assertJsonValidationErrors('published_end');
        $this->putJson($url, $data + ['published_end' => '2025-01-31'])->assertJsonValidationErrors('published_end');
        $this->putJson($url, ['published_at' => '2025-02-30'] + $data)->assertJsonValidationErrors('published_at');
        $this->assertSame('guia', $item->refresh()->code);
    }

    public function test_failed_publication_preserves_previous_file_and_database(): void
    {
        $this->grant('contents.create', 'contents.update', 'contents.edit', 'contents.destroy');
        $item = $this->item();
        $previous = json_encode([$item]);
        file_put_contents($this->path(), $previous);
        $this->getJson('/api/admin/content/guia')->assertOk();
        File::partialMock()->shouldReceive('move')->times(4)->andReturn(false);
        $this->postJson(route('contents.store'), ['name' => 'Otro', 'type' => 1])->assertServerError();
        $this->putJson(route('contents.update', $item), ['name' => 'Cambio'])->assertServerError();
        $this->postJson(route('contents.status'), ['id' => $item->id])->assertServerError();
        $this->deleteJson(route('contents.destroy', $item))->assertServerError();
        $this->assertDatabaseCount('contents', 1);
        $this->assertSame('guia', $item->refresh()->code);
        $this->assertTrue($item->status);
        $this->assertNotSoftDeleted($item);
        $this->assertSame($previous, file_get_contents($this->path()));
        $this->assertSame([], glob($this->path().'.*.tmp'));
        $this->assertTrue(cache()->has('contents_json'));
    }
}
