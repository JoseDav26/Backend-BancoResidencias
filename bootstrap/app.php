<?php

use App\Http\Middleware\Rol;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['rol' => Rol::class]);
        // Detrás de Cloudflare Tunnel: confiar en el protocolo https original.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            if ($e instanceof ValidationException) {
                return ApiResponse::error('Los datos enviados no son válidos', 422, $e->errors());
            }
            if ($e instanceof AuthenticationException) {
                return ApiResponse::error('Inicie sesión para continuar', 401);
            }
            if ($e instanceof AccessDeniedHttpException) {
                return ApiResponse::error('No tiene permiso para esta acción', 403);
            }
            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return ApiResponse::error('Recurso no encontrado', 404);
            }
            if ($e instanceof HttpExceptionInterface) {
                return ApiResponse::error('No se pudo procesar la solicitud', $e->getStatusCode());
            }

            return ApiResponse::error('Ocurrió un error interno en el servidor', 500);
        });
    })->create();
