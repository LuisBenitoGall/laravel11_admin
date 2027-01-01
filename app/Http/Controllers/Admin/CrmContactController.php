<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Support\ExceptionContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\CrmContactFilterLegend;
use App\Services\CrmContactFilters;
use App\Services\CrmContactQuery;
use App\Services\CrmContactImporter;
use App\Services\CrmContactWorkbook;
use App\Services\CrmContactImportSampleGenerator;
use App\Support\CompanyContext;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use File;

//Concerns:
use App\Concerns\HasContactTypes;
use App\Concerns\HasSalutation;

//Models:
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\CrmContact;
use App\Models\CustomerProvider;
use App\Models\MarketingList;
use App\Models\UserColumnPreference;

//Requests:
use App\Http\Requests\UserFilterRequest;

//Resources:
use App\Http\Resources\UserResource;

//Traits:
use App\Traits\HasUserPermissionsTrait;
use App\Traits\LocaleTrait;
use App\Traits\ModulesTrait;

class CrmContactController extends Controller{
    /**
     * 1. Listado de contactos.
     * 1.1. Contactos para exportación.
     * 1.2. Data Query contactos.
     * 1.3. Definición de filtros avanzados.
     * 1.4. Configuración de filtros avanzados.
     * 1.5. Leyenda de filtros aplicados.
     * 2. Nuevos contactos.
     * 3. Eliminar un contacto CRM.
     * 4. Formulario importación de contactos.
     * 5. Template .xls para importación de contactos.
     * 6. Importar contactos.
     */
    
    use HasUserPermissionsTrait;
    use LocaleTrait;

    private $module = 'crm';
    private $option = 'contactos_crm';
    protected array $permissions = [];

    public function __construct(
        private readonly CrmContactFilters $filters,
        private readonly CrmContactQuery $contactQuery,
    ) {
        if(session('currentCompany')){
            $this->permissions = $this->resolvePermissions([
                'crm-contacts.create',
                'crm-contacts.destroy',
                'crm-contacts.edit',
                'crm-contacts.index',
                'crm-contacts.search',
                'crm-contacts.show',
                'crm-contacts.update',
                'marketing-lists.create'
            ]);   
        } 
    }   

    /**
     * 1. Listado de contactos.
     */
    public function index(Request $request, CrmContactFilterLegend $filterLegend)
    {
        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        
        $leads = $request->segment(2) === 'crm-leads';

        $perPage = $request->input('per_page', config('constants.RECORDS_PER_PAGE_DEFAULT_'));

        $request->merge(['leads' => $leads]);

        $contacts = $this->contactQuery->build($request, $currentCompanyId, $leads)
            ->paginate($perPage)
            ->onEachSide(1);

        $salutations          = HasSalutation::comboOptions();
        $contact_types        = HasContactTypes::typesMap();
        $contact_types_combo  = HasContactTypes::comboOptions();

        //Subtipos de contacto:
        $contact_subtypes = Category::where('company_id', $currentCompanyId)
        ->where('module', 'users')
        ->where('status', 1)
        ->where('depth', '0')
        ->orderBy('name', 'ASC')
        ->get();

        // importante para el front (rutas)
        $slug = $leads ? 'crm-leads' : 'crm-contacts';

        // Modo "builder" para crear miembros de una lista de marketing desde contactos
        $builderListId = (int) $request->input('marketing_list_id', 0);
        $builderMode   = $request->boolean('build_marketing_list') && $builderListId > 0;
        $builderList   = null;

        if ($builderMode) {
            $builderList = MarketingList::query()
                ->where('company_id', $currentCompanyId)
                ->where('id', $builderListId)
                ->first();

            if (!$builderList) {
                $builderMode = false;
            }
        }

        return Inertia::render('Admin/CrmContact/Index', [
            "title"               => __($this->option),
            "subtitle"            => $leads ? __('clientes_potenciales') : __('contactos'),
            "module"              => $this->module,
            "slug"                => $slug,
            "table"               => [
                'id'                    => 'tblContacts',
                'rows'                  => UserResource::collection($contacts, 'crm-contact'),
                'meta'                  => $contacts->toArray()['meta'] ?? null, // o el meta que ya mandas
                'queryParams'           => request()->query() ?: [],
                'permissions'           => $this->permissions,
                'columnPreferences'     => UserColumnPreference::forUserAndTables(
                    Auth::id(),
                    ['tblContacts']
                ),
                'adhocFilters'          => $this->filters->controls($currentCompanyId),
                'activeFiltersLegend'   => $filterLegend->build($request),
            ],
            "permissions"         => $this->permissions,
            "salutations"         => $salutations,
            "contact_types"       => $contact_types,
            "contact_types_combo" => $contact_types_combo,
            "contact_subtypes"    => $contact_subtypes,
            "leads"               => $leads,
            "countries" => Cache::remember('countries_select', now()->addDay(), function () {
                return Country::query()->orderBy('name')->get(['id','name']);
            }),
            "availableLocales"    => LocaleTrait::availableLocales(),
            "builderMode"         => $builderMode,
            "builderList"         => $builderList
        ]);
    }

    /**
     * 1.1. Contactos para exportación.
     */
    public function filteredData(UserFilterRequest $request)
    {
        $company_id = (int) app(CompanyContext::class)->id();

        // /admin/crm-leads → segment(2) = 'crm-leads'
        $leads = $request->segment(2) === 'crm-leads';

        $request->merge([
            'company_id' => $company_id,
            'leads'      => $leads,
        ]);

        $users = $this->contactQuery->build($request, $company_id, $leads)->get();

        return response()->json([
            'rows' => UserResource::collection($users, 'crm-contact'),
        ]);
    }

    /**
     * 2. Nuevos contactos.
     * 
     * Obtener nuevos contactos (validated IS NULL) para la empresa en sesión.
     * Devuelve el usuario relacionado y el último mensaje (si lo hay).
     */
    public function newContacts(Request $request)
    {
        $company_id = session('currentCompany');

        $contacts = CrmContact::query()
            ->with(['user', 'messages' => function ($q) {
                $q->orderByDesc('created_at');
            }])
            ->where('company_id', $company_id)
            ->whereNull('validated')
            ->whereIn('contact_type', ['clp', 'otrc', 'newl'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'created_at' => $c->created_at->toDateTimeString(),
                    'contact_type' => $c->contact_type,
                    'user' => $c->user ? [
                        'id' => $c->user->id,
                        'name' => trim(($c->user->name ?? '') . ' ' . ($c->user->surname ?? '')),
                        'email' => $c->user->email,
                    ] : null,
                    'last_message' => $c->messages && $c->messages->count() ? $c->messages->first()->message ?? null : null,
                ];
            });

        return response()->json(['contacts' => $contacts]);
    }

    /**
     * Descarga archivo de prueba para importación (600 registros, misma estructura que la plantilla).
     */
    public function importSample(Request $request, CrmContactImportSampleGenerator $generator)
    {
        return $generator->downloadResponse(600, 'contactos-import-muestra-600.xlsx');
    }

    /**
     * 3. Eliminar / desvincular un contacto CRM.
     */
    public function destroy(Request $request, CrmContact $contact)
    {
        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();

        // Seguridad multiempresa: el contacto debe pertenecer a la empresa activa
        if ($currentCompanyId <= 0 || $contact->company_id !== $currentCompanyId) {
            if ($request->header('X-Inertia')) {
                return redirect()->back()->with('alert', __('empresa_no_activa'));
            }
            return response()->json(['message' => 'Not found'], 404);
        }

        $crmAccountId = $contact->crm_account_id;

        try {
            if ($crmAccountId) {
                // Desvincular: solo romper el lazo con la cuenta, conservar el registro CRM
                $contact->crm_account_id = null;
                $contact->save();
            } else {
                // Sin cuenta asociada: eliminar el registro CRM directamente
                $contact->delete();
            }
        } catch (\Throwable $e) {
            if ($request->header('X-Inertia')) {
                return redirect()->back()->with('alert', __('error_eliminar_contacto'));
            }
            return response()->json(['message' => 'Error deleting'], 500);
        }

        // Peticiones Inertia (como las que vienen de TableUsers) esperan un redirect, no JSON
        if ($request->header('X-Inertia')) {
            if ($crmAccountId) {
                $origin = Str::before(url()->previous(), '?');
                if (in_array($origin, [route('crm-contacts.index'), route('crm-leads.index')], true)) {
                    return redirect()->back()->with('msg', __('contacto_desvinculado_ok'));
                }
                // Volver a la pestaña de usuarios de la cuenta CRM
                return redirect()
                    ->route('crm-accounts.edit', [$crmAccountId, 'users'])
                    ->with('msg', __('contacto_desvinculado_ok'));
            }

            // Fallback genérico: volver atrás
            return redirect()->back()->with('msg', __('contacto_eliminado_ok'));
        }

        // API no-Inertia: respuesta JSON simple
        return response()->json(['message' => 'OK']);
    }

    /**
     * 4. Formulario importación de contactos.
     */
    public function import(Request $request)
    {
        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if ($currentCompanyId <= 0) {
            return redirect()->route('companies.refresh-session')
                ->with('alert', __('empresa_no_activa'));
        }

        $leads = $request->segment(2) === 'crm-leads';
        // importante para el front (rutas)
        $slug = $leads ? 'crm-leads' : 'crm-contacts';

        return Inertia::render('Admin/CrmContact/Import', [
            'title'         => __($this->option),
            'subtitle'      => __('contactos_importar'),
            'module'        => $this->module,
            'slug'          => $slug,
            'permissions'   => $this->permissions,
            'templateUrl'   => route('crm-contacts.import.template'),
            'import_result' => session('import_result'),
        ]);
    }

    /**
     * 5. Template .xls para importación de contactos.
     */
    public function importTemplate(Request $request)
    {
        $path = 'templates/contactos-import.xls';
        if (!Storage::disk('local')->exists($path)) {
            abort(404, __('plantilla_no_encontrada'));
        }
        return Storage::disk('local')->download($path, 'contactos-import.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    /**
     * 6. Importar contactos.
     */
    public function importStore(Request $request, CrmContactImporter $importer)
    {
        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if ($currentCompanyId <= 0) {
            if ($request->header('X-Inertia')) {
                return Inertia::location(route('companies.refresh-session'));
            }
            return redirect()->route('companies.refresh-session')->with('alert', __('empresa_no_activa'));
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:2048'],
        ], [
            'file.required' => __('import_archivo_requerido'),
            'file.mimes'    => __('import_formato_invalido'),
            'file.max'     => __('import_tamano_maximo'),
        ]);

        try {
            $workbook = CrmContactWorkbook::read($validated['file']);
        } catch (\Throwable $e) {
            Log::error('crm-contacts.import.read', ExceptionContext::from($e));

            return redirect()->back()->withErrors(['file' => __('import_error_lectura')]);
        }

        if ($workbook->dataRowCount() === 0) {
            return redirect()->back()->withErrors(['file' => __('import_archivo_vacio')]);
        }

        if ($workbook->dataRowCount() > 1000) {
            return redirect()->back()->withErrors(['file' => __('import_max_filas')]);
        }

        $result = $importer->import($workbook->records(), $currentCompanyId, Auth::id());

        return redirect()->route('crm-contacts.import')->with('import_result', $result);
    }
}
