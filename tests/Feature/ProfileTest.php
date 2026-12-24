<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['isAdmin' => true]);
        $this->user->givePermissionTo(Permission::findOrCreate('users.edit', 'web'));
        $company = Company::factory()->create(['created_by' => $this->user->id, 'status' => 1]);
        $this->user->companies()->attach($company->id, ['position' => 'test']);
        $this->actingAs($this->user)->withSession(['currentCompany' => $company->id]);
    }

    public function test_profile_redirects_to_the_current_user_editor(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('users.edit', [$this->user->id, true]));
    }

    public function test_legacy_profile_mutations_are_unavailable(): void
    {
        self::assertFalse(Route::has('profile.update'));
        self::assertFalse(Route::has('profile.destroy'));
        $this->patch('/profile', ['name' => 'Changed'])->assertNotFound();
        $this->delete('/profile')->assertNotFound();
        $this->patch(route('profile.edit'), ['name' => 'Changed'])->assertStatus(405);
        $this->delete(route('profile.edit'))->assertStatus(405);
        $this->assertAuthenticatedAs($this->user);
        self::assertSame($this->user->name, $this->user->fresh()->name);
    }
}
