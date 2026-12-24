<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo usuarios con isAdmin pueden acceder al panel /admin.
 * Si no: cierra sesión y vuelve al login con aviso.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $admin = $user && $user->isAdmin;
        if ($admin) {
            $companyId = (int) $request->session()->get('currentCompany');
            if (!$companyId) {
                return $next($request);
            }

            // Comprobar la vinculación actual, incluso al refrescar la sesión.
            $ids = $user->companies()->pluck('companies.id')->map(fn ($id) => (int) $id);
            if ($ids->containsStrict($companyId)) {
                $companies = collect($request->session()->get('companies', []));
                $request->session()->put('companies', $companies->whereIn('id', $ids->all())->values()->all());

                return $next($request);
            }
        }

        app(\App\Support\CompanyContext::class)->set(null);

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($admin) {
            return redirect()->route('login')->with('status', __('empresa_usuario_no_autorizado'));
        }

        return redirect()
            ->route('login')
            ->with('alert', __('usuario_sin_acceso_admin'));
    }
}
