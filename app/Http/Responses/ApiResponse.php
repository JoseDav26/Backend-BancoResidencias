<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class ApiResponse
{
    public static function success(string $message = '', int $statusCode = 200, mixed $data = []): JsonResponse
    {
        return self::respuesta($message, $statusCode, false, $data);
    }

    public static function error(string $message = '', int $statusCode = 500, mixed $data = []): JsonResponse
    {
        return self::respuesta($message, $statusCode, true, $data);
    }

    /**
     * Listado paginado: items transformados con el recurso indicado y datos de paginación.
     */
    public static function paginado(string $message, LengthAwarePaginator $paginador, string $recurso): JsonResponse
    {
        return self::success($message, 200, [
            'items' => $recurso::collection($paginador->items()),
            'pagination' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
            ],
        ]);
    }

    private static function respuesta(string $message, int $statusCode, bool $error, mixed $data): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'statusCode' => $statusCode,
            'error' => $error,
            'data' => $data,
        ], $statusCode, [], JSON_UNESCAPED_UNICODE);
    }
}