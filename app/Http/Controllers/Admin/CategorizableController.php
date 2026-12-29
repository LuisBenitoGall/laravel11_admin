<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\CompanyContext;

// Models
use App\Models\Category;
use App\Models\Categorizable;
use App\Models\Company;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\CustomerProvider;
use App\Models\User;
use App\Models\UserCompany;

class CategorizableController extends Controller{
    /**
     * 0. Utilidades
     */
    private function moduleForTargets(string $environment, string $type, array $ids, int $companyId): string
    {
        if ($type === Company::class && $environment === 'sectors') {
            $module = 'companies';
            $targets = Company::query()->where(function ($query) use ($companyId) {
                $query->whereKey($companyId)
                    ->orWhereIn('id', CustomerProvider::select('customer_id')
                        ->where('provider_id', $companyId)->where('status', 1))
                    ->orWhereIn('id', CustomerProvider::select('provider_id')
                        ->where('customer_id', $companyId)->where('status', 1))
                    ->orWhereIn('id', CrmAccount::select('linked_company_id')
                        ->where('company_id', $companyId)->where('status', 1));
            });
        } elseif ($type === User::class && $environment === 'users') {
            $module = 'users';
            $targets = User::query()->where(function ($query) use ($companyId) {
                $query->whereIn('id', UserCompany::select('user_id')->where('company_id', $companyId))
                    ->orWhereIn('id', CrmContact::select('user_id')
                        ->where('company_id', $companyId)->where('status', 1));
            });
        } else {
            abort(403);
        }

        // Los modelos excluyen las bajas lógicas tanto del destino como del vínculo.
        abort_unless($targets->where('status', 1)->whereKey($ids)->count() === count($ids), 403);

        return $module;
    }

    private function idArray(Request $request, string $singleKey, string $pluralKey): array
    {
        // admite un único id o un array de ids
        if ($request->filled($pluralKey) && is_array($request->input($pluralKey))) {
            return array_values(array_unique(array_map('intval', $request->input($pluralKey))));
        }
        if ($request->filled($singleKey)) {
            return [ (int) $request->input($singleKey) ];
        }
        return [];
    }

    private function validateCategoriesScope(array $categoryIds, int $companyId, string $module): array
    {
        if (empty($categoryIds)) {
            return [];
        }

        $ids = Category::query()
            ->where('company_id', $companyId)
            ->where('module', $module)
            ->where('status', 1)
            ->whereIn('id', $categoryIds)
            ->pluck('id')
            ->all();

        return $ids;
    }

    /**
     * LIST: categorías asignadas a una entidad (para precargar chips).
     * GET /categorizables/list?environment=...&type=...&id=...
     */
    public function list(Request $request, CompanyContext $ctx)
    {
        $data = $request->validate([
            'environment' => 'required|string',
            'type'        => 'required|string', // FQCN, ej. App\Models\Company
            'id'          => 'required|integer',
        ]);

        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if($currentCompanyId <= 0){
            $url = route('companies.refresh-session');

            // si quieres ser fino, guarda a dónde quería ir originalmente
            session(['intended_after_company' => request()->fullUrl()]);
            session()->flash('alert', __('empresa_no_activa'));

            if (request()->header('X-Inertia')) {
                return \Inertia\Inertia::location($url);
            }

            return redirect($url);
        }

        $module = $this->moduleForTargets($data['environment'], $data['type'], [$data['id']], $currentCompanyId);

        $links = Categorizable::query()
            ->where('categorizables.company_id', $currentCompanyId)
            ->where('categorizables.categorizable_type', $data['type'])
            ->where('categorizables.categorizable_id', $data['id'])
            ->join('categories', 'categories.id', '=', 'categorizables.category_id')
            ->where('categories.company_id', $currentCompanyId)
            ->where('categories.module', $module)
            ->whereNull('categories.deleted_at');

        $ids = (clone $links)
            ->pluck('categories.id')
            ->map(fn($v) => (int) $v)
            ->values();

        // Items con breadcrumb (por si quieres mostrar algo ya listo)
        $items = $links
            ->orderBy('categories.path')
            ->get(['categories.id', 'categories.name', 'categories.path', 'categories.slug'])
            ->map(function ($r) {
                return [
                    'id'         => (int) $r->id,
                    'name'       => (string) $r->name,
                    'breadcrumb' => str_replace('/', ' / ', (string) $r->path),
                ];
            });

        return response()->json([
            'category_ids' => $ids,   // <- esto es lo que usa CategoryAssigner
            'items'        => $items, // <- opcional, útil para debug o chips
        ]);
    }

    /**
     * ASSIGN: asigna una o varias categorías a una o varias entidades.
     * Body mínimo: environment, categorizable_type, categorizable_id, category_ids[]
     * Opcional: categorizable_ids[]
     */
    public function assign(Request $request)
    {
        // Normaliza alias antes de validar
        $request->merge([
            'categorizable_type' => $request->input('categorizable_type', $request->input('type')),
            'categorizable_id'   => $request->input('categorizable_id',   $request->input('id')),
        ]);

        $data = $request->validate([
            'environment'         => 'required|string',
            'categorizable_type'  => 'required|string',
            'categorizable_id'    => 'nullable|integer',
            'categorizable_ids'   => 'nullable|array',
            'categorizable_ids.*' => 'integer',
            'category_id'         => 'nullable|integer',
            'category_ids'        => 'nullable|array',
            'category_ids.*'      => 'integer',
        ]);

        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if($currentCompanyId <= 0){
            $url = route('companies.refresh-session');

            // si quieres ser fino, guarda a dónde quería ir originalmente
            session(['intended_after_company' => request()->fullUrl()]);
            session()->flash('alert', __('empresa_no_activa'));

            if (request()->header('X-Inertia')) {
                return \Inertia\Inertia::location($url);
            }

            return redirect($url);
        }

        $targetIds   = $this->idArray($request, 'categorizable_id', 'categorizable_ids');
        $categoryIds = $this->idArray($request, 'category_id', 'category_ids');

        if (empty($targetIds) || empty($categoryIds)) {
            return response()->json(['message' => 'Parámetros insuficientes'], 422);
        }

        $module = $this->moduleForTargets($data['environment'], $data['categorizable_type'], $targetIds, $currentCompanyId);
        $validCategoryIds = $this->validateCategoriesScope($categoryIds, $currentCompanyId, $module);
        if (empty($validCategoryIds)) {
            return response()->json(['message' => 'Categorías no válidas en este ámbito'], 422);
        }

        DB::transaction(function () use ($currentCompanyId, $data, $targetIds, $validCategoryIds) {
            foreach ($targetIds as $rid) {
                foreach ($validCategoryIds as $cid) {
                    Categorizable::firstOrCreate([
                        'company_id'         => $currentCompanyId,
                        'category_id'        => $cid,
                        'categorizable_type' => $data['categorizable_type'],
                        'categorizable_id'   => $rid,
                    ]);
                }
            }
        });

        return response()->noContent();
    }

    /**
     * UNASSIGN: elimina la relación para esas categorías.
     * Body: environment, categorizable_type, categorizable_id|categorizable_ids[], category_ids[]
     */
    public function unassign(Request $request)
    {
        $request->merge([
            'categorizable_type' => $request->input('categorizable_type', $request->input('type')),
            'categorizable_id'   => $request->input('categorizable_id',   $request->input('id')),
        ]);

        $data = $request->validate([
            'environment'         => 'required|string',
            'categorizable_type'  => 'required|string',
            'categorizable_id'    => 'nullable|integer',
            'categorizable_ids'   => 'nullable|array',
            'categorizable_ids.*' => 'integer',
            'category_id'         => 'nullable|integer',
            'category_ids'        => 'nullable|array',
            'category_ids.*'      => 'integer',
        ]);

        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if($currentCompanyId <= 0){
            $url = route('companies.refresh-session');

            // si quieres ser fino, guarda a dónde quería ir originalmente
            session(['intended_after_company' => request()->fullUrl()]);
            session()->flash('alert', __('empresa_no_activa'));

            if (request()->header('X-Inertia')) {
                return \Inertia\Inertia::location($url);
            }

            return redirect($url);
        }

        $targetIds   = $this->idArray($request, 'categorizable_id', 'categorizable_ids');
        $categoryIds = $this->idArray($request, 'category_id', 'category_ids');

        if (empty($targetIds) || empty($categoryIds)) {
            return response()->json(['message' => 'Parámetros insuficientes'], 422);
        }

        $module = $this->moduleForTargets($data['environment'], $data['categorizable_type'], $targetIds, $currentCompanyId);
        $validCategoryIds = $this->validateCategoriesScope($categoryIds, $currentCompanyId, $module);
        if (empty($validCategoryIds)) {
            return response()->noContent();
        }

        Categorizable::where('company_id', $currentCompanyId)
            ->where('categorizable_type', $data['categorizable_type'])
            ->whereIn('categorizable_id', $targetIds)
            ->whereIn('category_id', $validCategoryIds)
            ->delete();

        return response()->noContent();
    }

    /**
     * REPLACE: borra todas las relaciones existentes y pone exactamente las dadas.
     * Body: environment, categorizable_type, categorizable_id|categorizable_ids[], category_ids[] (puede ir vacío)
     */
    public function replace(Request $request, CompanyContext $ctx)
    {
        $request->merge([
            'categorizable_type' => $request->input('categorizable_type', $request->input('type')),
            'categorizable_id'   => $request->input('categorizable_id',   $request->input('id')),
        ]);

        $data = $request->validate([
            'environment'         => 'required|string',
            'categorizable_type'  => 'required|string',
            'categorizable_id'    => 'nullable|integer',
            'categorizable_ids'   => 'nullable|array',
            'categorizable_ids.*' => 'integer',
            'category_ids'        => 'nullable|array',
            'category_ids.*'      => 'integer',
        ]);

        $ctx = app(CompanyContext::class);
        $currentCompanyId = (int) $ctx->id();
        if($currentCompanyId <= 0){
            $url = route('companies.refresh-session');

            // si quieres ser fino, guarda a dónde quería ir originalmente
            session(['intended_after_company' => request()->fullUrl()]);
            session()->flash('alert', __('empresa_no_activa'));

            if (request()->header('X-Inertia')) {
                return \Inertia\Inertia::location($url);
            }

            return redirect($url);
        }

        $targetIds   = $this->idArray($request, 'categorizable_id', 'categorizable_ids');
        $categoryIds = $this->idArray($request, 'category_id', 'category_ids');

        if (empty($targetIds)) {
            return response()->json(['message' => 'Parámetros insuficientes'], 422);
        }

        $module = $this->moduleForTargets($data['environment'], $data['categorizable_type'], $targetIds, $currentCompanyId);
        $validCategoryIds = $this->validateCategoriesScope($categoryIds, $currentCompanyId, $module);

        DB::transaction(function () use ($currentCompanyId, $data, $targetIds, $validCategoryIds) {
            Categorizable::where('company_id', $currentCompanyId)
                ->where('categorizable_type', $data['categorizable_type'])
                ->whereIn('categorizable_id', $targetIds)
                ->delete();

            foreach ($targetIds as $rid) {
                foreach ($validCategoryIds as $cid) {
                    Categorizable::create([
                        'company_id'         => $currentCompanyId,
                        'category_id'        => $cid,
                        'categorizable_type' => $data['categorizable_type'],
                        'categorizable_id'   => $rid,
                    ]);
                }
            }
        });

        return response()->noContent();
    }
}
