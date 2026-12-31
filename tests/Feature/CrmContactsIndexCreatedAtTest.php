<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmContact;
use App\Models\Module;
use App\Models\User;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CrmContactsIndexCreatedAtTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Company $company;

    private User $contactUser;

    protected function setUp(): void
    {
        parent::setUp();

        Module::firstOrCreate(['slug' => 'crm'], [
            'name' => 'crm',
            'label' => 'crm',
            'color' => '#3788d8',
            'icon' => 'users',
            'level' => '2',
            'translations' => ['es' => 'CRM'],
            'status' => 1,
        ]);

        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'crm-contacts.index', 'guard_name' => 'web']);

        $this->actor = User::factory()->create(['isAdmin' => true]);
        $this->actor->assignRole('Super Admin');

        $this->company = Company::factory()->create(['status' => 1]);
        $this->actor->companies()->attach($this->company->id, ['position' => 'test']);

        $this->contactUser = User::factory()->create([
            'name' => 'Contacto',
            'surname' => 'Prueba',
            'email' => 'contacto.creado@example.com',
            'created_at' => Carbon::parse('2026-03-15 10:30:00'),
            'updated_at' => Carbon::parse('2026-03-15 10:30:00'),
        ]);

        CrmContact::create([
            'company_id' => $this->company->id,
            'user_id' => $this->contactUser->id,
            'contact_type' => 'cli',
            'status' => 1,
        ]);

        app(CompanyContext::class)->set($this->company->id);
    }

    private function getIndex(string $locale, array $query = [])
    {
        // SQLite de tests no tiene CONCAT; usar sort por created_at (allowlist de este change)
        $query = array_merge([
            'sort_field' => 'created_at',
            'sort_direction' => 'asc',
        ], $query);

        return $this->actingAs($this->actor)
            ->withSession([
                'currentCompany' => $this->company->id,
                'company_id' => $this->company->id,
                'companyModules' => ['crm'],
                'locale' => $locale,
            ])
            ->get(route('crm-contacts.index', $query));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function index_created_at_uses_d_m_y_for_spanish_locale(): void
    {
        $response = $this->getIndex('es');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/CrmContact/Index')
            ->has('table.rows.data', 1)
            ->where('table.rows.data.0.id', $this->contactUser->id)
            ->where('table.rows.data.0.created_at', '15/03/2026')
            ->where('table.rows.data.0.created_at', fn ($v) => ! preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v))
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function index_created_at_uses_y_m_d_for_english_locale(): void
    {
        $response = $this->getIndex('en');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/CrmContact/Index')
            ->has('table.rows.data', 1)
            ->where('table.rows.data.0.id', $this->contactUser->id)
            ->where('table.rows.data.0.created_at', '2026/03/15')
            ->where('table.rows.data.0.created_at', fn ($v) => ! preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v))
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function date_from_date_to_filters_by_users_created_at(): void
    {
        $outside = User::factory()->create([
            'name' => 'Fuera',
            'surname' => 'Rango',
            'email' => 'fuera.rango@example.com',
            'created_at' => Carbon::parse('2025-01-01 08:00:00'),
            'updated_at' => Carbon::parse('2025-01-01 08:00:00'),
        ]);
        CrmContact::create([
            'company_id' => $this->company->id,
            'user_id' => $outside->id,
            'contact_type' => 'cli',
            'status' => 1,
        ]);

        $response = $this->getIndex('es', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]);

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/CrmContact/Index')
            ->has('table.rows.data', 1)
            ->where('table.rows.data.0.id', $this->contactUser->id)
            ->where('table.queryParams.date_from', '2026-03-01')
            ->where('table.queryParams.date_to', '2026-03-31')
        );
    }

    public function test_advanced_creation_range_uses_user_dates_in_contact_and_lead_lists_and_exports(): void
    {
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->company->id, 'companyModules' => ['crm'], 'locale' => 'es',
        ]);
        $ids = [];
        foreach (['2025-01-09 23:59:59', '2025-01-10 00:00:00', '2025-01-10 23:59:59', '2025-01-11 00:00:00'] as $timestamp) {
            $person = User::factory()->create(['created_at' => $timestamp]);
            $ids[] = $person->id;
            $link = CrmContact::create([
                'company_id' => $this->company->id, 'user_id' => $person->id,
                'contact_type' => 'clp', 'status' => 1,
            ]);
            $link->created_at = str_starts_with($timestamp, '2025-01-10') ? '2024-01-01 12:00:00' : '2025-01-10 12:00:00';
            $link->save();
        }

        foreach (['crm-contacts', 'crm-leads'] as $slug) {
            $fromOnly = [$ids[1], $ids[2], $ids[3]];
            if ($slug === 'crm-contacts') {
                $fromOnly[] = $this->contactUser->id;
            }
            foreach ([
                [['from' => '2025-01-10', 'to' => '2025-01-10'], [$ids[1], $ids[2]]],
                [['from' => '2025-01-10'], $fromOnly],
                [['to' => '2025-01-10'], [$ids[0], $ids[1], $ids[2]]],
            ] as [$range, $expected]) {
                $params = ['sort_field' => 'created_at', 'sort_direction' => 'asc', 'adhoc' => ['created_between' => $range]];
                $view = $this->get(route($slug.'.index', $params))->assertOk();
                $rows = $this->getJson(route($slug.'.filtered-data', $params))->assertOk()->json('rows');
                $this->assertSame($expected, array_column($view->inertiaProps('table.rows.data'), 'id'));
                $this->assertSame($expected, array_column($rows, 'id'));
            }
        }
    }
}
