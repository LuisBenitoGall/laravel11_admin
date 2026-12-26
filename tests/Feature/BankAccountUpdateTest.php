<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BankAccountUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_selection_is_explicit_and_local_to_the_active_company(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create(['isAdmin' => true]);
        [$active, $other] = Company::factory()->count(2)->create(['created_by' => $user->id, 'status' => 1]);
        $user->companies()->attach([$active->id, $other->id], ['position' => 'test']);
        Role::findOrCreate('Super Admin', 'web');
        $user->givePermissionTo(Permission::findOrCreate('bank-accounts.update', 'web'));
        Module::firstOrCreate(['slug' => 'accounting'], [
            'name' => 'accounting', 'label' => 'accounting', 'color' => '#3788d8', 'icon' => 'box',
            'level' => '2', 'translations' => ['es' => 'Contabilidad'], 'status' => 1,
        ]);
        $this->actingAs($user)->withSession(['currentCompany' => $active->id, 'companyModules' => ['accounting']]);
        $bank = Bank::create(['name' => 'Banco prueba', 'slug' => 'banco-prueba', 'status' => 1]);
        $data = ['bank_id' => $bank->id, 'country_code' => 'ES', 'entity' => '0000',
            'office' => '0000', 'dc' => '00', 'digits' => '0000000001', 'status' => 1];
        $foreign = BankAccount::saveAccount($data + ['featured' => true], $other->id);
        $data['digits'] = '0000000002';
        $local = BankAccount::saveAccount($data, $active->id);
        $url = route('bank-accounts.update', $local);
        $edit = route('bank-accounts.edit', $local);

        $this->put($url, $data + ['featured' => true])->assertSessionHasNoErrors()->assertRedirect($edit);
        $this->assertTrue($local->refresh()->featured);
        $this->assertTrue($foreign->refresh()->featured);

        $data['digits'] = '0000000003';
        $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect($edit);
        $this->assertTrue($local->refresh()->featured);
        $this->assertSame($data['digits'], $local->digits);

        $data['digits'] = '0000000004';
        $this->put($url, $data + ['featured' => false])->assertSessionHasNoErrors()->assertRedirect($edit);
        $this->assertFalse($local->refresh()->featured);
        $this->assertSame($data['digits'], $local->digits);
        $this->assertTrue($foreign->refresh()->featured);
    }
}
