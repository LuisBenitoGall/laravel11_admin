<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class UnimplementedIndex
{
    // Retirar por ruta cuando su listado esté implementado y probado.
    public function handle(Request $request, Closure $next): Response
    {
        $data = ['message' => __('index_not_implemented')];
        $response = $request->expectsJson() && !$request->header('X-Inertia')
            ? response()->json($data)
            : Inertia::render('Errors/NotImplemented', $data)->toResponse($request);

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response->setStatusCode(Response::HTTP_NOT_IMPLEMENTED);
    }
}
