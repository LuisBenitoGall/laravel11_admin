<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocumentVariants;
use App\Models\Company;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentGalleryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $companyA;
    private Company $companyB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedDocumentPermissionsAndRole();
        $this->user = User::factory()->create(['isAdmin' => true]);
        $this->user->assignRole('Super Admin');
        [$this->companyA, $this->companyB] = Company::factory()->count(2)->create([
            'status' => 1,
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);
        $this->user->companies()->attach([$this->companyA->id, $this->companyB->id], ['position' => 'test']);
    }

    private function seedDocumentPermissionsAndRole(): void
    {
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        foreach (['documents.viewAny', 'documents.view', 'documents.create', 'documents.update', 'documents.destroy'] as $name) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $role->givePermissionTo(\Spatie\Permission\Models\Permission::all());
    }

    private function createDocument(array $overrides = []): Document
    {
        return Document::create(array_merge([
            'company_id' => $this->companyA->id,
            'uploaded_by_user_id' => $this->user->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'disk' => 'local',
            'path' => 'companies/1/documents/originals/test.pdf',
            'original_name' => 'test.pdf',
            'stored_name' => 'test.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 0,
            'is_image' => false,
        ], $overrides));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function list_returns_only_current_company_documents(): void
    {
        $this->createDocument([
            'company_id' => $this->companyA->id,
            'uuid' => 'uuid-a-1',
            'original_name' => 'doc-a.pdf',
            'path' => 'companies/1/documents/originals/uuid-a-1.pdf',
        ]);
        $this->createDocument([
            'company_id' => $this->companyB->id,
            'uuid' => 'uuid-b-1',
            'original_name' => 'doc-b.pdf',
            'path' => 'companies/' . $this->companyB->id . '/documents/originals/uuid-b-1.pdf',
        ]);

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->get(route('documents.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/DocumentGallery/Index')
            ->has('documents.data', 1)
            ->where('documents.data.0.original_name', 'doc-a.pdf')
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cross_company_uuid_returns_403_for_show(): void
    {
        $docB = $this->createDocument([
            'company_id' => $this->companyB->id,
            'uuid' => 'uuid-b-show',
            'path' => 'companies/' . $this->companyB->id . '/documents/originals/uuid-b-show.pdf',
        ]);

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->getJson(route('documents.show', $docB->uuid));

        $response->assertStatus(403);
        $response->assertDontSee('uuid-b-show');
        foreach (['download', 'preview', 'thumb'] as $action) {
            $this->getJson(route("documents.$action", $docB->uuid))->assertForbidden();
        }
        $this->patchJson(route('documents.image-tools', $docB->uuid), [
            'resize' => ['max_width' => 100, 'max_height' => 100],
        ])->assertForbidden();
        $this->withSession(['currentCompany' => $this->companyB->id])
            ->getJson(route('documents.show', $docB->uuid))
            ->assertOk()->assertJsonPath('uuid', $docB->uuid);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cross_company_uuid_returns_403_for_update(): void
    {
        $docB = $this->createDocument([
            'company_id' => $this->companyB->id,
            'uuid' => 'uuid-b-update',
            'path' => 'companies/' . $this->companyB->id . '/documents/originals/uuid-b-update.pdf',
        ]);

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->patchJson(route('documents.update', $docB->uuid), [
                'title' => 'Updated',
                'alt_text' => null,
                'description' => null,
            ]);

        $response->assertStatus(403);
        $this->assertSame($docB->title, $docB->fresh()->title);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cross_company_uuid_returns_403_for_destroy(): void
    {
        $docB = $this->createDocument([
            'company_id' => $this->companyB->id,
            'uuid' => 'uuid-b-destroy',
            'path' => 'companies/' . $this->companyB->id . '/documents/originals/uuid-b-destroy.pdf',
        ]);

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->deleteJson(route('documents.destroy', $docB->uuid));

        $response->assertStatus(403);
        $this->assertNotSoftDeleted($docB);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function upload_valid_image_creates_document_with_company_id(): void
    {
        $file = UploadedFile::fake()->image('test.jpg', 100, 100)->size(100);

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->post(route('documents.store'), [
                'files' => [$file],
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['created' => [['id', 'uuid', 'original_name', 'mime_type', 'is_image']]]);
        $this->assertDatabaseHas('documents', [
            'company_id' => $this->companyA->id,
            'is_image' => true,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function invalid_file_type_rejected(): void
    {
        $file = UploadedFile::fake()->create('bad.exe', 100, 'application/octet-stream');

        $response = $this->actingAs($this->user)
            ->withSession(['currentCompany' => $this->companyA->id])
            ->post(route('documents.store'), [
                'files' => [$file],
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function process_document_variants_creates_variants_for_image(): void
    {
        $doc = $this->createDocument([
            'company_id' => $this->companyA->id,
            'uuid' => 'uuid-img-1',
            'is_image' => true,
            'extension' => 'jpg',
            'path' => 'companies/' . $this->companyA->id . '/documents/originals/uuid-img-1.jpg',
        ]);
        $fullPath = Storage::disk('local')->path($doc->path);
        $dir = dirname($fullPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $img = imagecreatetruecolor(10, 10);
        imagejpeg($img, $fullPath, 90);
        imagedestroy($img);

        $job = new ProcessDocumentVariants($doc->id);
        $job->handle(app(\App\Services\DocumentService::class));

        $this->assertDatabaseHas('document_variants', [
            'document_id' => $doc->id,
            'variant' => 'thumb_sm',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function process_document_variants_does_nothing_for_non_image(): void
    {
        $doc = $this->createDocument([
            'company_id' => $this->companyA->id,
            'uuid' => 'uuid-pdf-1',
            'is_image' => false,
            'extension' => 'pdf',
            'path' => 'companies/' . $this->companyA->id . '/documents/originals/uuid-pdf-1.pdf',
        ]);

        $job = new ProcessDocumentVariants($doc->id);
        $job->handle(app(\App\Services\DocumentService::class));

        $this->assertDatabaseMissing('document_variants', [
            'document_id' => $doc->id,
        ]);
    }

    private function openGallery(): void
    {
        $this->actingAs($this->user)->withSession(['currentCompany' => $this->companyA->id]);
    }

    public function test_search_type_order_and_pagination_stay_within_the_company(): void
    {
        $this->openGallery();
        $this->createDocument(['original_name' => 'z.pdf', 'title' => 'Informe']);
        $this->createDocument(['original_name' => 'a.pdf', 'description' => 'Informe']);
        $this->createDocument(['original_name' => 'b.pdf', 'title' => 'Otro']);
        $this->createDocument(['original_name' => 'Informe.jpg', 'mime_type' => 'image/jpeg', 'is_image' => true]);
        $this->createDocument(['company_id' => $this->companyB->id, 'description' => 'Informe']);

        foreach ([1 => 'a.pdf', 2 => 'z.pdf'] as $page => $file) {
            $this->get(route('documents.index', [
                'type' => 'pdf', 'search' => 'Informe', 'sort' => 'original_name',
                'dir' => 'asc', 'per_page' => 1, 'page' => $page,
            ]))->assertOk()->assertInertia(fn ($view) => $view
                ->where('documents.total', 2)->has('documents.data', 1)
                ->where('documents.data.0.original_name', $file));
        }
    }

    public function test_membership_alone_grants_no_document_permissions(): void
    {
        $user = User::factory()->create(['isAdmin' => true]);
        $user->companies()->attach($this->companyA->id, ['position' => 'test']);
        $this->actingAs($user)->withSession(['currentCompany' => $this->companyA->id]);
        $doc = $this->createDocument();
        $this->getJson(route('documents.index'))->assertForbidden();
        $this->postJson(route('documents.store'))->assertForbidden();
        foreach (['show', 'download', 'preview', 'thumb'] as $action) {
            $this->getJson(route("documents.$action", $doc))->assertForbidden();
        }
        $this->patchJson(route('documents.update', $doc), ['title' => 'Nuevo'])->assertForbidden();
        $this->patchJson(route('documents.image-tools', $doc))->assertForbidden();
        $this->deleteJson(route('documents.destroy', $doc))->assertForbidden();
        $this->assertNotSoftDeleted($doc);
        $this->assertNull($doc->refresh()->title);
    }

    public function test_pdf_metadata_inline_download_and_soft_delete(): void
    {
        $this->openGallery();
        $doc = $this->createDocument();
        $bytes = "%PDF-1.4\n%%EOF";
        Storage::disk('local')->put($doc->path, $bytes);
        $url = route('documents.update', $doc);
        $this->patchJson($url, ['title' => str_repeat('a', 513)])->assertUnprocessable();
        $meta = ['title' => 'Resumen', 'alt_text' => 'Texto', 'description' => 'Prueba'];
        $this->patchJson($url, $meta + ['company_id' => $this->companyB->id, 'path' => 'otro'])
            ->assertOk()->assertJson(['document' => $meta]);
        $this->assertDatabaseHas('documents', $meta + ['id' => $doc->id, 'company_id' => $this->companyA->id, 'path' => $doc->path]);
        $this->get(route('documents.preview', $doc))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=test.pdf')->assertStreamedContent($bytes);
        $download = route('documents.download', $doc);
        $this->get($download)->assertDownload('Resumen.pdf')->assertStreamedContent($bytes);
        $this->deleteJson(route('documents.destroy', $doc))->assertOk();
        $this->assertSoftDeleted($doc);
        $this->get($download)->assertNotFound();
        $this->get(route('documents.preview', $doc))->assertNotFound();
    }

    public function test_missing_files_and_office_preview(): void
    {
        $this->openGallery();
        $doc = $this->createDocument();
        foreach (['download', 'preview', 'thumb'] as $action) {
            $this->get(route("documents.$action", $doc))->assertNotFound();
        }
        $office = $this->createDocument(['mime_type' => 'application/vnd.ms-excel', 'extension' => 'xls']);
        $this->get(route('documents.preview', $office))->assertRedirect(route('documents.download', $office));
    }

    public function test_mixed_upload_uses_session_company_and_queues_only_images(): void
    {
        $this->openGallery();
        Queue::fake();
        $files = [UploadedFile::fake()->image('foto.jpg', 64, 32),
            UploadedFile::fake()->createWithContent('resumen.pdf', "%PDF-1.4\n%%EOF")];
        $this->post(route('documents.store'), ['files' => $files, 'company_id' => $this->companyB->id])
            ->assertCreated()->assertJsonCount(2, 'created');
        $this->assertDatabaseCount('documents', 2);
        foreach (Document::all() as $doc) {
            $this->assertEquals($this->companyA->id, $doc->company_id);
            $this->assertStringStartsWith("companies/{$this->companyA->id}/", $doc->path);
            Storage::disk('local')->assertExists($doc->path);
        }
        Queue::assertPushed(ProcessDocumentVariants::class, 1);
    }

    public function test_rejected_batches_leave_no_files_or_records(): void
    {
        $this->openGallery();
        Queue::fake();
        config(['document_gallery.max_batch' => 1, 'document_gallery.max_file_size' => 1024]);
        $file = UploadedFile::fake()->image('foto.jpg', 10, 10);
        $url = route('documents.store');
        $this->postJson($url, ['files' => [$file, $file]])->assertJsonValidationErrors('files');
        $this->postJson($url, ['files' => [$file->size(2)]])->assertJsonValidationErrors('files.0');
        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_image_edit_refreshes_original_and_thumbnail(): void
    {
        $this->openGallery();
        $doc = $this->createDocument([
            'path' => "companies/{$this->companyA->id}/documents/originals/foto.jpg",
            'original_name' => 'foto.jpg', 'stored_name' => 'foto.jpg', 'extension' => 'jpg',
            'mime_type' => 'image/jpeg', 'is_image' => true, 'width' => 120, 'height' => 80,
        ]);
        $disk = Storage::disk('local');
        $original = UploadedFile::fake()->image('foto.jpg', 120, 80)->get();
        $disk->put($doc->path, $original);
        $this->get(route('documents.thumb', $doc))->assertStreamedContent($original);
        $url = route('documents.image-tools', $doc);
        $this->patchJson($url, ['resize' => ['max_width' => 0]])->assertUnprocessable();
        $this->assertSame($original, $disk->get($doc->path));
        $this->patchJson($url, ['resize' => ['max_width' => 60, 'max_height' => 40]])->assertOk();
        $this->assertSame([60, 40], array_slice(getimagesize($disk->path($doc->path)), 0, 2));
        $thumb = $doc->documentVariants()->where('variant', 'thumb_sm')->firstOrFail();
        $disk->assertExists($thumb->path);
        $this->get(route('documents.thumb', $doc))->assertStreamedContent($disk->get($thumb->path));
        $doc->refresh();
        $this->assertEquals([60, 40, $disk->size($doc->path)], [$doc->width, $doc->height, $doc->size_bytes]);

        $this->patchJson($url, ['crop' => [
            'unit' => 'percent', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 50,
        ]])->assertOk();
        $doc->refresh();
        $this->assertSame([30, 20], array_slice(getimagesize($disk->path($doc->path)), 0, 2));
        $this->assertSame([30, 20, $disk->size($doc->path)], [$doc->width, $doc->height, $doc->size_bytes]);
    }

    public function test_variant_job_recovers_after_interruption_without_duplicate_files(): void
    {
        $doc = $this->createDocument([
            'is_image' => true, 'extension' => 'jpg', 'mime_type' => 'image/jpeg',
            'path' => "companies/{$this->companyA->id}/documents/originals/retry.jpg",
        ]);
        $disk = Storage::disk('local');
        $job = new ProcessDocumentVariants($doc->id);
        $service = app(\App\Services\DocumentService::class);
        $job->handle($service);
        $this->assertDatabaseCount('document_variants', 0);
        $disk->put($doc->path, 'invalid');
        $job->handle($service);
        $this->assertDatabaseCount('document_variants', 0);

        $image = imagecreatetruecolor(800, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 210, 40, 20));
        imagejpeg($image, $disk->path($doc->path), 90);
        $original = $disk->get($doc->path);
        $queue = new \Illuminate\Queue\DatabaseQueue($this->app['db']->connection(), 'jobs', 'variants-test');
        $queue->setContainer($this->app);
        $queue->setConnectionName('database');
        $queue->push($job);
        $first = $queue->pop();
        $this->assertSame(1, $first->attempts());
        $broken = \Mockery::mock(\App\Services\DocumentService::class);
        $broken->shouldReceive('resolveVariantPath')->once()->andReturnUsing([$service, 'resolveVariantPath']);
        $broken->shouldReceive('resolveVariantPath')->once()->andThrow(new \RuntimeException('interrupted'));
        $this->app->instance(\App\Services\DocumentService::class, $broken);
        try {
            $first->fire();
            $this->fail('Se esperaba una interrupción de la segunda variante');
        } catch (\RuntimeException $error) {
            $this->assertSame('interrupted', $error->getMessage());
            $first->release(0);
        } finally {
            $this->app->instance(\App\Services\DocumentService::class, $service);
        }

        $this->assertDatabaseCount('document_variants', 1);
        $second = $queue->pop();
        $this->assertSame(2, $second->attempts());
        $second->fire();
        $this->assertSame(0, $queue->size());
        $job->handle($service);
        $this->assertSame($original, $disk->get($doc->path));
        $this->assertCount(4, $disk->allFiles());
        $this->assertDatabaseCount('document_variants', 3);
        foreach (['thumb_sm' => 200, 'thumb_md' => 480, 'preview' => 800] as $variant => $width) {
            $row = \App\Models\DocumentVariant::where('document_id', $doc->id)->where('variant', $variant)->sole();
            $this->assertEquals($doc->company_id, $row->company_id);
            $this->assertSame($service->resolveVariantPath($doc->company_id, $doc->uuid, $variant, 'jpg'), $row->path);
            $copy = imagecreatefromstring($disk->get($row->path));
            $this->assertSame([$width, intdiv($width, 2)], [imagesx($copy), imagesy($copy)]);
            $this->assertGreaterThan(190, imagecolorat($copy, 0, 0) >> 16);
        }
    }

}
