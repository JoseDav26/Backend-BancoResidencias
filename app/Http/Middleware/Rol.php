<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Rol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();
        if (! $usuario || ! $usuario->activo) {
            return ApiResponse::error('Inicie sesión para continuar', 401);
        }
        if ($usuario->esAdmin() || $usuario->es(...$roles)) {
            return $next($request);
        }

        return ApiResponse::error('Su rol no tiene permiso para esta acción', 403);
    }
}
