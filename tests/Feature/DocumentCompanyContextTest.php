<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DocumentCompanyContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_access_tracks_the_selected_company_for_a_regular_panel_user(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['isAdmin' => true]);
        [$companyA, $companyB] = Company::factory()->count(2)->create([
            'status' => 1,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
        $user->companies()->attach([$companyA->id, $companyB->id], ['position' => 'test']);
        foreach (['documents.view', 'documents.update', 'documents.destroy'] as $name) {
            $user->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }

        $document = Document::create([
            'company_id' => $companyB->id,
            'uploaded_by_user_id' => $user->id,
            'disk' => 'local',
            'path' => "companies/{$companyB->id}/documents/originals/example.pdf",
            'original_name' => 'example.pdf',
            'stored_name' => 'example.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 0,
            'is_image' => false,
            'title' => 'Original',
        ]);

        $this->actingAs($user)->withSession(['currentCompany' => $companyA->id]);
        $show = route('documents.show', $document->uuid);
        $this->getJson($show)->assertForbidden()->assertDontSee('example.pdf');
        $this->patchJson(route('documents.update', $document->uuid), ['title' => 'Changed'])
            ->assertForbidden();
        $this->deleteJson(route('documents.destroy', $document->uuid))->assertForbidden();
        $this->assertNotSoftDeleted($document);
        self::assertSame('Original', $document->refresh()->title);

        $this->withSession(['currentCompany' => $companyB->id])
            ->getJson($show)->assertOk()->assertJsonPath('uuid', $document->uuid);
    }
}
