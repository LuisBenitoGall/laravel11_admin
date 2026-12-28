<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EnsureCurrentCompany
{
    public function handle(Request $request, Closure $next)
    {
        $currentCompanyId = (int) session('currentCompany', 0);

        if ($currentCompanyId > 0) {
            $route = $request->route();
            if ($route && $route->hasParameter('company_id')) {
                abort_unless((int) $route->parameter('company_id') === $currentCompanyId, 403);
            }
            foreach ($route?->parameters() ?? [] as $resource) {
                // Este controlador distingue la redirección Inertia de la respuesta JSON 404.
                if ($resource instanceof \App\Models\CrmContact && $route->named('crm-contacts.destroy')) {
                    continue;
                }
                if ($resource instanceof \Spatie\Permission\Models\Role && $route->named('roles.*')
                    && ($resource->company_id === null || $resource->universal || $resource->name === config('constants.SUPER_ADMIN_'))) {
                    abort_unless($request->user()->hasRole(config('constants.SUPER_ADMIN_')), 403);
                }
                if (\App\Support\CompanyResource::outside($resource, $currentCompanyId)) {
                    abort($resource instanceof \App\Models\Product ? 404 : 403);
                }
            }

            return $next($request);
        }

        // Guardamos dónde iba el usuario (para volver luego)
        session(['intended_after_company' => $request->fullUrl()]);

        // Mensaje amable (usa tu i18n)
        session()->flash('alert', __('empresa_no_activa'));

        // “Zona de confort”: una pantalla propia y amigable
        $url = route('companies.refresh-session');

        // Inertia necesita location, si no se queda en limbo
        if ($request->header('X-Inertia')) {
            return Inertia::location($url);
        }

        return redirect($url);
    }
}
