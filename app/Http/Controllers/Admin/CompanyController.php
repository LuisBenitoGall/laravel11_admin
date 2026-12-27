<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Support\CompanyContext;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use File;

//Concerns:
use App\Concerns\HasContactTypes;
use App\Concerns\HasSalutation;

//Events:
use App\Events\CompanyChanged;

//Models:
use App\Models\Account;
use App\Models\Categorizable;
use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyEmail;
use App\Models\CompanyModule;
use App\Models\CompanySetting;
use App\Models\CrmAccount;
use App\Models\CustomerProvider;
use App\Models\UserColumnPreference;
use App\Models\UserCompany;
use App\Models\Workplace;

//Requests:
use App\Http\Requests\CompanyFilterRequest;
use App\Http\Requests\CompanyStoreRequest;
use App\Http\Requests\CompanyUpdateRequest;

//Resources:
use App\Http\Resources\CompanyResource;

//Traits
use App\Traits\HasUserPermissionsTrait;
use App\Traits\LocaleTrait;

class CompanyController extends Controller{
    /**
     * 1. Listado de empresas.
     * 1.1. Data para exportación.
     * 1.2. Data Query.
     * 2. Formulario nueva empresa.
     * 3. Guardar nueva empresa.
     * 4. Mostrar empresa.
     * 5. Editar empresa.
     * 6. Actualizar empresa.
     * 7. Eliminar empresa.
     * 7.1. Eliminar logo de empresa.
     * 8. Actualizar estado.
     * 9. Seleccionar empresa para la sesión.
     * 10. Seleccionar empresa para la sesión por Post.
     * 11. Refrescar session.
     * 12. Directorio por sectores.
     */
    
    use HasUserPermissionsTrait;
    use LocaleTrait;

    private $module = 'companies';
    private $option = 'empresas';
    protected array $permissions = [];

    public function __construct(){
        if(session('currentCompany')){
            $this->permissions = $this->resolvePermissions([
                'companies.create',
                'companies.destroy',
                'companies.edit',
                'companies.index',
                'companies.search',
                'companies.show',
                'companies.update',
                'workplaces.index',
            ]);   
        } 
    }   

    /**
     * 1. Listado de empresas.
     */
    public function index(CompanyFilterRequest $request){
        $perPage = $request->input('per_page', config('constants.RECORDS_PER_PAGE_DEFAULT_'));

        $companies = $this->dataQuery($request)->paginate($perPage)->onEachSide(1);

        return Inertia::render('Admin/Company/Index', [
            "title" => __($this->option),
            "subtitle" => __('listado'),
            "module" => $this->module,
            "slug" => 'companies',
            "companies" => CompanyResource::collection($companies),
            "queryParams" => request()->query() ?: null,
            "availableLocales" => LocaleTrait::availableLocales(),
            "permissions" => $this->permissions,
            "columnPreferences" => UserColumnPreference::forUserAndTables(
                auth()->user()->id,
                ['tblCompanies'] 
            )
        ]);
    }

    /**
     * 1.1. Data para exportación.
     */
    public function filteredData(CompanyFilterRequest $request){
        $companies = $this->dataQuery($request)->get();

        return response()->json([
            'companies' => CompanyResource::collection($companies)
        ]);
    }

    /**
     * 1.2. Data Query.
     */
    private function dataQuery(CompanyFilterRequest $request){
        $user = auth()->user();

        $query = Company::select('companies.*')
        ->join('user_companies', 'companies.id', '=', 'user_companies.company_id')
        ->whereNull('user_companies.deleted_at')
        ->where('user_companies.user_id', $user->id);

        // Filtros dinámicos
        $filters = [
            'name' => fn($q, $v) => $q->where('name', 'like', "%$v%"),
            'tradename' => fn($q, $v) => $q->where('tradename', 'like', "%$v%"),
            'nif' => fn($q, $v) => $q->where('nif', 'like', "%$v%"),
            'is_ute' => fn($q, $v) => $q->where('is_ute', $v)
        ];

        foreach($filters as $key => $callback){
            if ($request->filled($key)) {
                $callback($query, $request->input($key));
            }
        }

        // Filtros por rangos de fechas dinámicos
        $dateFilters = [
            'companies.created_at' => ['date_from', 'date_to']
        ];

        foreach ($dateFilters as $column => [$fromKey, $toKey]) {
            $from = $request->input($fromKey);
            $to = $request->input($toKey);

            if ($from && $to) {
                $query->whereBetween($column, ["$from 00:00:00", "$to 23:59:59"]);
            } elseif ($from) {
                $query->where($column, '>=', "$from 00:00:00");
            } elseif ($to) {
                $query->where($column, '<=', "$to 23:59:59");
            }
        }

        // Ordenación
        $sortField = $request->input('sort_field', 'name');
        $sortDirection = $request->input('sort_direction', 'ASC');
        $allowedSortFields = ['name', 'tradename', 'nif'];

        if (!in_array($sortField, $allowedSortFields)) {
            $sortField = 'name';
        }

        return $query->orderBy($sortField, $sortDirection);        
    }

    /**
     * 2. Formulario nueva empresa.
     */
    public function create(){
        return Inertia::render('Admin/Company/Create', [
            "title" => __($this->option),
            "subtitle" => __('empresa_nueva'),
            'module' => $this->module,
            "slug" => 'companies',
            "availableLocales" => LocaleTrait::availableLocales(),
            "permissions" => $this->permissions
        ]);    
    }

    /**
     * 3. Guardar nueva empresa.
     */
    public function store(CompanyStoreRequest $request){
        $logo = null;
        try {
            $company = DB::transaction(function () use ($request, &$logo) {
                $plan = Account::where('status', 1)
                    ->when($request->filled('account_id'),
                        fn ($query) => $query->whereKey($request->integer('account_id')),
                        fn ($query) => $query->where('slug', 'free'))
                    ->lockForUpdate()->first();
                if (!$plan) {
                    throw ValidationException::withMessages(['account_id' => __('cuenta_no_valida')]);
                }

                // La sesión y el fichero no forman parte de la transacción SQL.
                $input = new Request($request->only(['name', 'tradename', 'nif', 'is_ute', 'account_id']));
                $company = Company::saveCompany($input, true, $plan);
                if ($request->boolean('auto_link')) {
                    UserCompany::firstOrCreate(['user_id' => $request->user()->id, 'company_id' => $company->id]);
                }
                if ($request->hasFile('logo')) {
                    $logo = $request->file('logo')->store('companies', 'public');
                    if (!$logo) {
                        throw ValidationException::withMessages(['logo' => __('imagen_no_encontrada')]);
                    }
                    $company->logo = basename($logo);
                    $company->save();
                }

                return $company;
            });
        } catch (\Throwable $e) {
            if ($logo) {
                Storage::disk('public')->delete($logo);
            }
            throw $e;
        }

        if ($request->boolean('auto_link')) {
            $request->session()->push('companies', $company);
        }

        return redirect()->route('companies.edit', $company->id)
            ->with('msg', __('empresa_creada_msg'));
    }

    /**
     * 4. Mostrar empresa.
     */
    public function show(Request $request, Company $company){
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));

        $company->load(['createdBy', 'updatedBy']);

        //Formateo de datos:
        $company->formatted_created_at = Carbon::parse($company->created_at)->format($locale[4].' H:i:s');
        $company->formatted_updated_at = Carbon::parse($company->updated_at)->format($locale[4].' H:i:s');

        $company->created_by_name = optional($company->createdBy)->full_name ?? false;
        $company->updated_by_name = optional($company->updatedBy)->full_name ?? false;

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $company
            ]);
        }

        return Inertia::render('Admin/Company/Show', [
            "title" => __($this->option),
            "subtitle" => __('empresa_ver'),
            "module" => $this->module,
            "slug" => 'companies',
            "availableLocales" => LocaleTrait::availableLocales(),
            "company" => $company
        ]);
    }

    /**
     * 5. Editar empresa.
     */
    public function edit(Company $company, $tab = false){
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));

        $company->load(['createdBy', 'updatedBy']);

        //Formateo de datos:
        $company->formatted_created_at = Carbon::parse($company->created_at)->format($locale[4].' H:i:s');
        $company->formatted_updated_at = Carbon::parse($company->updated_at)->format($locale[4].' H:i:s');

        $company->created_by_name = optional($company->createdBy)->full_name ?? false;
        $company->updated_by_name = optional($company->updatedBy)->full_name ?? false;

        $users = [];

        //Tratamientos:
        $salutations = HasSalutation::comboOptions();

        //Tipos de contacto:
        $contact_types = HasContactTypes::comboOptions();

        return Inertia::render('Admin/Company/Edit', [
            "title" => __($this->option),
            "subtitle" => __('empresa_editar'),
            "module" => $this->module,
            "slug" => 'companies',
            "availableLocales" => LocaleTrait::availableLocales(),
            "company" => $company,
            "crm_account" => false,
            "users" => $users,
            "salutations" => $salutations,
            "contact_types" => $contact_types,
            "countries" => false,
            "tab" => $tab,
            "msg" => session('msg'),
            "alert" => session('alert'),
            "permissions" => $this->permissions
        ]);
    }

    /**
     * 6. Actualizar empresa.
     */
    public function update(CompanyUpdateRequest $request, Company $company){
        $data = $request->validated();
        $activeId = (int) app(CompanyContext::class)->id();
        $side = $request->input('side');
        $accountId = $data['crm_account_id'] ?? null;

        return DB::transaction(function () use ($request, $company, $data, $activeId, $side, $accountId) {
            $account = null;
            if ($accountId !== null) {
                $account = CrmAccount::where('company_id', $activeId)
                    ->where('linked_company_id', $company->id)
                    // La ficha maestra es el origen de estos datos, como en la edición anterior.
                    ->select('id', 'tradename', 'main_email', 'cost_center_id', 'business_type')
                    ->lockForUpdate()->find($accountId);
                abort_unless($account, 403);
            }

            if (in_array($side, ['customers', 'providers'], true)) {
                $relation = CustomerProvider::where('customer_id', $side === 'customers' ? $company->id : $activeId)
                    ->where('provider_id', $side === 'providers' ? $company->id : $activeId)
                    ->lockForUpdate()->first();
                abort_unless($relation, 403);
            } elseif (!$account) {
                abort_unless($company->id === $activeId, 403);
            }

            // La edición compartida no cambia el NIF ni el logo.
            $company->name = $data['name'];
            $company->slug = Str::slug($data['name']);
            $company->tradename = $data['tradename'] ?? null;
            $company->save();

            if ($account) {
                $account->name = $company->name;
                $account->tradename = $company->tradename;
                $account->main_email = $request->email;
                $account->cost_center_id = $data['cost_center_id'] ?? null;
                $account->business_type = $request->business_type;
                $account->save();
            }

            if ($side === 'customers') {
                return redirect()->route('customers.edit', $company->id)->with('msg', __('cliente_actualizado_msg'));
            }
            if ($side === 'providers') {
                return redirect()->route('providers.edit', $company->id)->with('msg', __('proveedor_actualizado_msg'));
            }

            return redirect()->route($account ? 'crm-accounts.edit' : 'companies.edit', $account?->id ?? $company->id)
                ->with('msg', __('empresa_actualizada_msg'));
        });
    }


    /**
     * 7. Eliminar empresa.
     */
    public function destroy(Company $company){
        abort_unless($company->id === (int) app(CompanyContext::class)->id(), 403);
        
        //Eliminar logo:
        if ($company->logo && Storage::disk('public')->exists('companies/' . $company->logo)) {
            Storage::disk('public')->delete('companies/' . $company->logo);
        }

        $company->delete();

        //Eliminamos empresa de la sesión:
        $companies = session('companies', []);
        Session::forget('companies');

        //Generamos nueva sesión de empresas:
        foreach($companies as $c){
            if($c->id != $company->id){
                \Session::push('companies', $c);
            }
        }

        return redirect()->route('companies.index')->with('msg', __('empresa_eliminada'));
    }

    /**
     * 7.1. Eliminar logo de empresa.
     */
    public function deleteLogo(Company $company){
        abort_unless($company->id === (int) app(CompanyContext::class)->id(), 403);
        if ($company->logo && Storage::disk('public')->exists('companies/' . $company->logo)){
            Storage::disk('public')->delete('companies/' . $company->logo);
        }

        $company->logo = null;
        $company->save();

        return redirect()->back()->with('msg', __('logo_eliminado'));
    }

    /**
     * 8. Actualizar estado.
     */
    public function status(Request $request){
        $company = Company::whereKey((int) app(CompanyContext::class)->id())
            ->whereKey($request->integer('id'))->first();

        if(!$company){
            return response()->json(['error' => __('empresa_no_encontrada')], 404);
        }

        $company->status = !$company->status;
        $company->save();

        return response()->json([
            'success' => true,
            'message' => __('estado_actualizado_ok'),
            'new_status' => $company->status
        ]);
    }

    /**
     * 9. Seleccionar empresa para la sesión.
     *
     * @param \App\Models\Company $company
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function selectCompany(Request $request, Company $company, CompanyContext $ctx){
        // 1) Seguridad: que el usuario pertenezca a la empresa
        $isLinked = $request->user()->companies()->whereKey($company->id)->exists();

        if (! $isLinked) {
            abort(403, __('empresa_usuario_no_autorizado'));
        }

        // 2) Fija empresa en sesión (persistencia) y en contexto (memoria)
        $request->session()->put('currentCompany', $company->id);
        $ctx->set($company->id);

        // 3) Carga módulos y settings en sesión (si así lo usas)
        $modules = \App\Models\CompanyModule::getCompanyModules($company->id);
        $request->session()->put('companyModules', $modules);

        $settings = \App\Models\CompanySetting::companySettings($company->id);
        $request->session()->put('companySettings', $settings);

        // 4) Notifica cambio de empresa
        event(new CompanyChanged($request->user(), $company->id));

        // 5) Redirección segura al origen, con fallback
        return redirect()->back(fallback: route('dashboard.index'))
            ->with('msg', __('Empresa cambiada'));
    }

    /**
     * 10. Seleccionar empresa para la sesión por Post.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function selectCompanyPost(Request $request, CompanyContext $ctx){
        // 1) Validación sencilla (usa FormRequest si quieres más control)
        $validated = $request->validate([
            'selectedCompany' => ['required', 'integer', 'exists:companies,id'],
        ]);

        $companyId = (int) $validated['selectedCompany'];

        // 2) Autorización: que el usuario pertenezca a la empresa
        $linked = $request->user()->companies()->whereKey($companyId)->exists();

        if (! $linked) {
            abort(403, __('empresa_usuario_no_autorizado'));
        }

        // 3) Refresca el ID de sesión para evitar fijación en cambios de contexto sensibles
        //    (opcional, pero recomendable si la visibilidad cambia mucho entre empresas)
        $request->session()->regenerate();

        // 4) Fija empresa en sesión (persistencia) y contexto (memoria del request)
        $request->session()->put('currentCompany', $companyId);
        $ctx->set($companyId);

        // 5) Carga módulos y settings específicos de la empresa
        $modules  = CompanyModule::getCompanyModules($companyId);
        $settings = CompanySetting::companySettings($companyId);

        $request->session()->put('companyModules', $modules);
        $request->session()->put('companySettings', $settings);

        // 6) Notifica cambio (listeners ya podrán leer CompanyContext)
        event(new CompanyChanged($request->user(), $companyId));

        // 7) Redirección segura al origen con fallback
        return redirect()->back(fallback: route('dashboard.index'))
            ->with('msg', __('Empresa cambiada'));
    }

    /**
     * 11. Refrescar session.
     */
    public function refreshSession_DEPRECATED(){
        $companyId = session('currentCompany');

        if (! $companyId) {
            $companies = UserCompany::userCompanies();

            // 0 empresas → error duro: no se puede trabajar
            if ($companies->count() === 0) {
                return response()->json([
                    'status'  => 'error',
                    'code'    => 'no_companies',
                    'message' => __('no_tienes_empresas_asignadas'),
                ], 409);
            }

            // 1 empresa → la fijamos y seguimos
            if ($companies->count() === 1) {
                $companyId = $companies->first()->id;
                session(['currentCompany' => $companyId]);

                $this->setCompanyModules($companyId);

                return response()->json([
                    'status'     => 'ok',
                    'company_id' => $companyId,
                ]);
            }

            // >1 empresas → que el front abra selector
            return response()->json([
                'status'    => 'select',
                'companies' => $companies->map(fn($c) => [
                    'id'   => $c->id,
                    'name'=> $c->name,
                ]),
            ]);
        }

        // ya hay empresa en sesión, solo refrescamos módulos
        $this->setCompanyModules($companyId);

        return response()->json([
            'status'     => 'ok',
            'company_id' => $companyId,
        ]);
    }

    public function refreshSession(Request $request, CompanyContext $ctx){
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $companyId = session('currentCompany');

        if (! $companyId) {
            // Empresas vinculadas al usuario
            $companies = UserCompany::userCompanies(); // asumo que ya filtra por user_id

            // 0 empresas → no puede trabajar con el ERP
            if ($companies->count() === 0) {
                return redirect()
                    ->route('error.no-company')      // o donde quieras
                    ->with('alert', __('no_tienes_empresas_asignadas'));
            }

            if ($companies->count() > 1) {
                return redirect()->route('companies.select-form');
            }

            $companyId = $companies->first()->id;
            $request->session()->put('currentCompany', $companyId);
        }

        // Recargar todos los datos de la empresa, también tras una selección inicial.
        $ctx->set($companyId);
        $this->setCompanyModules($companyId);

        $request->session()->put('companySettings', CompanySetting::companySettings($companyId));
        return $this->redirectAfterCompany();
    }

    /**
     * Decide a dónde mandar al usuario una vez que ya hay empresa activa.
     * Usa la URL "intended" si la habías guardado; si no, al dashboard o donde preferir.
     */
    protected function redirectAfterCompany(){
        $intended = session('intended_after_company');

        if ($intended) {
            session()->forget('intended_after_company');
            return redirect()->to($intended);
        }

        return redirect()->route('dashboard.index');
    }

    /**
     * 12. Directorio por sectores.
     */
    public function sectors(){
        return Inertia::render('Admin/Company/Sectors', [
            "title" => __($this->option),
            "subtitle" => __('sectores_directorio'),
            "module" => $this->module,
            "slug" => 'sectors',
            "queryParams" => request()->query() ?: null,
            "availableLocales" => LocaleTrait::availableLocales(),
            "permissions" => $this->permissions
        ]);    
    }

    /**
     * 12.1. Búsqueda de empresas por sectores.
     */
    public function sectorsSearch(Request $request, CompanyContext $ctx)
    {
        $request->validate([
            'category_id' => ['required','integer','min:1'],
            'q'           => ['nullable','string','max:150'],
            // por si más tarde quieres cambiar el scope
            'environment' => ['nullable','in:sectors'],
        ]);

        $companyId = (int) $ctx->id();
        $category  = Category::where('company_id', $companyId)
            ->where('module', 'companies')   // environment sectors -> module companies
            ->orderBy('name', 'ASC')
            ->findOrFail($request->integer('category_id'));

        // IDs de la categoría seleccionada + descendientes (path prefix)
        $prefix = $category->path;
        $descendantIds = Category::where('company_id', $companyId)
            ->where('module', 'companies')
            ->where(function($q) use ($prefix) {
                $q->where('path', $prefix)->orWhere('path', 'like', $prefix.'/%');
            })
            ->orderBy('name', 'ASC')
            ->pluck('id')
            ->all();

        // Filtro libre (nombre/NIF) opcional
        $q = trim((string) $request->get('q', ''));

        // 1) EMPRESAS
        // join categorizables -> companies
        $companyRows = Company::query()
            ->select('companies.id','companies.name','companies.nif')
            ->join('categorizables', function($j) {
                $j->on('categorizables.categorizable_id','=','companies.id')
                  ->where('categorizables.categorizable_type', Company::class);
            })
            ->where('categorizables.company_id', $companyId)
            ->whereIn('categorizables.category_id', $descendantIds)
            ->when($q !== '', function($qq) use ($q) {
                $qq->where(function($w) use ($q) {
                    $w->where('companies.name','like', "%{$q}%")
                      ->orWhere('companies.nif','like', "%{$q}%");
                });
            })
            ->distinct()
            ->orderBy('companies.name')
            ->get()
            ->map(function($c){
                return [
                    'id'   => (int) $c->id,
                    'type' => 'company',
                    'name' => (string) $c->name,
                    'nif'  => (string) ($c->nif ?? ''),
                    'url'  => route('companies.edit', $c->id), // ajusta si tu ruta es distinta
                ];
            })
            ->all();

        // 2) CUENTAS CRM
        $crmRows = CRMAccount::query()
            ->select('crm_accounts.id','crm_accounts.name','companies.nif') // ajusta campo NIF si difiere
            ->join('categorizables', function($j) {
                $j->on('categorizables.categorizable_id','=','crm_accounts.id')
                  ->where('categorizables.categorizable_type', CRMAccount::class);
            })
            ->leftJoin('companies', 'crm_accounts.company_id', '=', 'companies.id')
            ->where('crm_accounts.company_id', $companyId)
            ->where('categorizables.company_id', $companyId)
            ->whereIn('categorizables.category_id', $descendantIds)
            ->when($q !== '', function($qq) use ($q) {
                $qq->where(function($w) use ($q) {
                    $w->where('crm_accounts.name','like', "%{$q}%")
                      ->orWhere('companies.nif','like', "%{$q}%");
                });
            })
            ->distinct()
            ->orderBy('crm_accounts.name')
            ->get()
            ->map(function($a){
                return [
                    'id'   => (int) $a->id,
                    'type' => 'crm',
                    'name' => (string) $a->name,
                    'nif'  => (string) ($a->nif ?? ''),
                    'url'  => route('crm-accounts.edit', $a->id), // ajusta la ruta si difiere
                ];
            })
            ->all();

        return response()->json([
            'category'  => [
                'id'    => (int) $category->id,
                'name'  => (string) $category->name,
                'path'  => (string) $category->path,
            ],
            'companies' => $companyRows,
            'crm'       => $crmRows,
            'total'     => count($companyRows) + count($crmRows),
        ]);
    }

    // public function resolvePermissions(array $required): array {
    //     $permissions = [];
    //     foreach ($required as $perm) {
    //         $permissions[$perm] = auth()->user()->can($perm)? true:false;
    //     }

    //     dd($permissions);
    // }
}
