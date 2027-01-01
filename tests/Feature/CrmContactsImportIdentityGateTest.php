<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\Phone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CrmContactsImportIdentityGateTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm',
            'label' => 'crm',
            'color' => '#3788d8',
            'icon' => 'users',
            'level' => '2',
            'translations' => serialize(['es' => 'CRM']),
            'status' => 1,
            'active' => true,
        ]);
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        $this->actor = User::factory()->create(['isAdmin' => true]);
        $this->actor->assignRole('Super Admin');
        $this->company = Company::factory()->create(['status' => 1]);
        $this->actor->companies()->attach($this->company->id, ['position' => 'test']);
    }

    /**
     * @param  array<int, array<string, string>>  $dataRows
     */
    private function makeImportXlsx(array $dataRows): UploadedFile
    {
        $headers = [
            'name', 'surname', 'user_email', 'user_nif', 'user_phone1', 'user_phone2',
            'position', 'department', 'observations', 'company', 'company_nif',
            'company_city', 'company_postal_code', 'company_street', 'company_phone',
            'company_email', 'account', 'contact_type', 'contact_subtype',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($headers as $col => $header) {
            $sheet->setCellValue([$col + 1, 1], $header);
        }

        $rowNum = 2;
        foreach ($dataRows as $row) {
            foreach ($headers as $col => $header) {
                $sheet->setCellValue([$col + 1, $rowNum], $row[$header] ?? '');
            }
            $rowNum++;
        }

        $path = tempnam(sys_get_temp_dir(), 'crm_id_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'contactos-import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function postImport(UploadedFile $file)
    {
        return $this->actingAs($this->actor)
            ->withSession(['currentCompany' => $this->company->id])
            ->post(route('crm-contacts.import.store'), ['file' => $file]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function empty_name_with_user_email_creates_anonymous_user(): void
    {
        $usersBefore = User::count();

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => 'anon.email@example.com',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(0, $result['total_failed'] ?? null);
        $this->assertSame(1, $result['total_processed'] ?? null);
        $this->assertSame($usersBefore + 1, User::count());

        $user = User::where('email', 'anon.email@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Anónimo', $user->name);
        $this->assertTrue(
            CrmContact::where('company_id', $this->company->id)->where('user_id', $user->id)->exists()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function empty_name_with_valid_person_phone_creates_anonymous_and_syncs_phone(): void
    {
        $usersBefore = User::count();

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => '',
            'user_phone1' => '600112233',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(0, $result['total_failed'] ?? null);
        $this->assertSame(1, $result['total_processed'] ?? null);
        $this->assertSame($usersBefore + 1, User::count());

        $user = User::where('name', 'Anónimo')->whereNull('email')->latest('id')->first();
        $this->assertNotNull($user);
        $this->assertTrue(
            Phone::where('phoneable_type', User::class)
                ->where('phoneable_id', $user->id)
                ->where('e164', '+34600112233')
                ->exists()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function empty_name_matching_existing_user_by_email_does_not_overwrite_name(): void
    {
        $existing = User::factory()->create([
            'name' => 'Nombre Existente',
            'email' => 'existing@example.com',
        ]);

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => 'existing@example.com',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(0, $result['total_failed'] ?? null);

        $existing->refresh();
        $this->assertSame('Nombre Existente', $existing->name);
        $this->assertTrue(
            CrmContact::where('company_id', $this->company->id)->where('user_id', $existing->id)->exists()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function empty_name_email_and_unparseable_phone_fails_without_insert(): void
    {
        $usersBefore = User::count();
        $contactsBefore = CrmContact::count();

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => '',
            'user_phone1' => 'not-a-phone',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(1, $result['total_failed'] ?? null);
        $this->assertSame(0, $result['total_processed'] ?? null);
        $this->assertSame($usersBefore, User::count());
        $this->assertSame($contactsBefore, CrmContact::count());
        $this->assertStringContainsString(
            __('import_sin_identidad'),
            $result['failed_rows'][0]['reason'] ?? ''
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_email_or_phone_alone_does_not_open_gate(): void
    {
        $usersBefore = User::count();

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => '',
            'company' => 'Solo Empresa SL',
            'company_email' => 'info@empresa.test',
            'company_phone' => '911223344',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(1, $result['total_failed'] ?? null);
        $this->assertSame($usersBefore, User::count());
        $this->assertStringContainsString(
            __('import_sin_identidad'),
            $result['failed_rows'][0]['reason'] ?? ''
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function user_nif_alone_does_not_open_gate(): void
    {
        $usersBefore = User::count();

        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => '',
            'user_nif' => '12345678Z',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(1, $result['total_failed'] ?? null);
        $this->assertSame($usersBefore, User::count());
        $this->assertStringContainsString(
            __('import_sin_identidad'),
            $result['failed_rows'][0]['reason'] ?? ''
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function three_empty_identity_fields_fail_with_new_reason_not_old_copy(): void
    {
        $response = $this->postImport($this->makeImportXlsx([[
            'name' => '',
            'user_email' => '',
            'user_phone1' => '',
            'user_phone2' => '',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $reason = $result['failed_rows'][0]['reason'] ?? '';
        $this->assertSame(__('import_sin_identidad'), $reason);
        $this->assertNotSame(__('import_sin_nombre'), $reason);
        $this->assertStringNotContainsString('Fila sin nombre.', $reason);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function informed_name_is_not_forced_to_anonymous(): void
    {
        $response = $this->postImport($this->makeImportXlsx([[
            'name' => 'Carla',
            'surname' => 'Ruiz',
            'user_email' => 'carla.ruiz@example.com',
        ]]));

        $response->assertRedirect(route('crm-contacts.import'));
        $result = session('import_result');
        $this->assertSame(0, $result['total_failed'] ?? null);

        $user = User::where('email', 'carla.ruiz@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Carla', $user->name);
        $this->assertNotSame('Anónimo', $user->name);
    }

    public function test_unreadable_workbook_hides_exception_details(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        $before = CrmContact::count();
        foreach (['es', 'en'] as $locale) {
            $this->withSession(['locale' => $locale]);
            $file = UploadedFile::fake()->create('invalid.xlsx', 1, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->postImport($file)->assertRedirect()
                ->assertSessionHasErrors(['file' => __('import_error_lectura', [], $locale)]);
            $this->assertNotSame('import_error_lectura', __('import_error_lectura', [], $locale));
        }
        $this->assertSame($before, CrmContact::count());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->twice()
            ->with('crm-contacts.import.read', \Mockery::on(fn ($context) =>
                array_keys($context) === ['exception', 'file', 'line'] && !str_contains(json_encode($context), 'invalid.xlsx')
            ));
    }

    public function test_failed_import_row_hides_exception_details_and_continues(): void
    {
        $fail = true;
        CrmContact::creating(static function () use (&$fail) {
            if ($fail) {
                $fail = false;
                throw new \RuntimeException('synthetic-row-detail');
            }
        });
        \Illuminate\Support\Facades\Log::spy();
        $this->withSession(['locale' => 'en']);
        $this->postImport($this->makeImportXlsx([
            ['name' => 'Primera', 'user_email' => 'first@example.test', 'company' => 'Rollback CRM', 'user_phone1' => '600112233'],
            ['name' => 'Segunda', 'user_email' => 'second@example.test'],
        ]))->assertRedirect(route('crm-contacts.import'));

        $result = session('import_result');
        $this->assertSame(1, $result['total_processed']);
        $this->assertSame(1, $result['total_failed']);
        $row = $result['failed_rows'][0];
        $this->assertSame(2, $row['row']);
        $this->assertSame('Primera', $row['data']['name']);
        $this->assertSame(__('import_error_fila', [], 'en'), $row['reason']);
        $this->assertStringNotContainsString('synthetic-row-detail', json_encode($result));
        $this->assertDatabaseMissing('users', ['email' => 'first@example.test']);
        $this->assertDatabaseMissing('crm_accounts', ['name' => 'Rollback CRM']);
        $this->assertDatabaseMissing('phones', ['e164' => '+34600112233']);
        $this->assertDatabaseHas('users', ['email' => 'second@example.test']);
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->once()
            ->with('crm-contacts.import.row', \Mockery::on(fn ($context) =>
                $context['row'] === 2 && $context['exception'] === \RuntimeException::class
                && !str_contains(json_encode($context), 'synthetic-row-detail')
                && !str_contains(json_encode($context), 'first@example.test')
            ));
    }

    public function test_header_only_and_oversized_sheets_are_rejected_before_writing(): void
    {
        $this->postImport($this->makeImportXlsx([]))
            ->assertSessionHasErrors(['file' => __('import_archivo_vacio')]);
        $rows = array_fill(0, 1001, ['name' => 'Exceso', 'user_email' => 'limit@example.test']);
        $this->postImport($this->makeImportXlsx($rows))
            ->assertSessionHasErrors(['file' => __('import_max_filas')]);
        $this->assertDatabaseMissing('users', ['email' => 'limit@example.test']);
    }

    public function test_repeated_user_keeps_original_account_and_updates_only_local_contact(): void
    {
        $user = User::factory()->create(['email' => 'shared@example.test']);
        $foreign = CrmContact::factory()->create(['user_id' => $user->id, 'position' => 'Externo']);
        $this->postImport($this->makeImportXlsx([
            ['user_email' => $user->email, 'company' => 'Inicial', 'position' => 'Uno'],
            ['user_email' => $user->email, 'company' => 'Segunda', 'position' => 'Dos'],
        ]))->assertSessionHas('import_result.total_processed', 2);
        $contact = CrmContact::where('company_id', $this->company->id)->where('user_id', $user->id)->sole();
        $this->assertSame('Dos', $contact->position);
        $this->assertDatabaseHas('crm_accounts', [
            'id' => $contact->crm_account_id, 'company_id' => $this->company->id, 'name' => 'Inicial',
        ]);
        $this->assertSame('Externo', $foreign->refresh()->position);
    }

    public function test_import_requires_create_permission_before_writing(): void
    {
        $this->actor->removeRole('Super Admin');
        $this->withSession(['companyModules' => ['crm']]);
        $this->postImport($this->makeImportXlsx([['user_email' => 'denied@example.test']]))->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'denied@example.test']);
    }

    public function test_xls_uses_active_sheet_and_trimmed_headers_in_any_order(): void
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray([['name'], ['Ignorar']]);
        $book->createSheet()->fromArray([
            [' user_email ', 'position', 'name'],
            ['sheet@example.test', 'Ventas', 'Hoja'],
        ]);
        $book->setActiveSheetIndex(1);
        $path = tempnam(sys_get_temp_dir(), 'crm_xls_');
        try {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xls($book))->save($path);
            $file = new UploadedFile($path, 'contactos.xls', 'application/vnd.ms-excel', null, true);
            $this->postImport($file)->assertSessionHas('import_result.total_processed', 1);
            $user = User::where('email', 'sheet@example.test')->sole();
            $this->assertSame('Hoja', $user->name);
            $this->assertDatabaseHas('crm_contacts', [
                'user_id' => $user->id, 'company_id' => $this->company->id, 'position' => 'Ventas',
            ]);
            $this->assertDatabaseMissing('users', ['name' => 'Ignorar']);
        } finally {
            unlink($path);
        }
    }
}
